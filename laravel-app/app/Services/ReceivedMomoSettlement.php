<?php

namespace App\Services;

use App\DocumentPaymentLink;
use App\Http\Controllers\DocumentPayController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicDonateController;
use App\Http\Controllers\SaleController;
use App\PublicDonation;
use App\Sale;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ReceivedMomoSettlement
{
    public function settle($force = false)
    {
        if (! $force && ! Cache::add('btw.momo.settle', 1, now()->addSeconds(12))) {
            return;
        }
        app(\App\Services\Cloud\CloudTenantContext::class)->withoutIsolation(function () {
            $this->settlePayLinks();
            $this->settlePosSales();
            $this->settleDonations();
            try {
                app(PaymentController::class)->settleConfirmedMoneySoon();
            } catch (\Throwable $e) {
                Log::warning('Deposit settlement failed: '.$e->getMessage());
            }
        });
    }

    public function settleSale(Sale $sale)
    {
        if (! $sale) {
            return;
        }
        app(\App\Services\Cloud\CloudTenantContext::class)->withoutIsolation(function () use ($sale) {
            $this->settleSaleNow($sale);
        });
    }

    protected function settleSaleNow(Sale $sale)
    {
        if (! $sale) {
            return;
        }
        if (Schema::hasTable('document_payment_links')) {
            $pay = app(DocumentPayController::class);
            foreach ($this->linksForSale($sale->id) as $link) {
                try {
                    $pay->refresh($link);
                } catch (\Throwable $e) {
                    Log::warning('Pay-link settlement failed', ['id' => $link->id, 'error' => $e->getMessage()]);
                }
            }
        }
        try {
            app(SaleController::class)->settlePendingPosMomo($sale);
        } catch (\Throwable $e) {
            Log::warning('POS Mobile Money settlement failed', ['sale' => $sale->id, 'error' => $e->getMessage()]);
        }
    }

    protected function settlePayLinks()
    {
        if (! Schema::hasTable('document_payment_links')) {
            return;
        }
        $query = DocumentPaymentLink::query()
            ->whereIn('status', ['pending', 'waiting'])
            ->where('updated_at', '>=', now()->subDays(14))
            ->orderByDesc('id')
            ->limit(30);
        $pay = app(DocumentPayController::class);
        foreach ($query->get() as $link) {
            $cached = Cache::get('docpay:'.$link->id);
            $hasLines = is_array($cached) && ! empty($cached['lines']);
            if (! $link->campay_reference && ! $hasLines) {
                continue;
            }
            if (! Cache::add('docpay-refresh:'.$link->id, 1, now()->addSeconds(20))) {
                continue;
            }
            try {
                $pay->refresh($link);
            } catch (\Throwable $e) {
                Log::warning('Pay-link settlement failed', ['id' => $link->id, 'error' => $e->getMessage()]);
            }
        }
    }

    protected function settlePosSales()
    {
        $sales = Sale::query()
            ->where('payment_status', '!=', 4)
            ->where('updated_at', '>=', now()->subHours(12))
            ->orderByDesc('id')
            ->limit(40)
            ->get();
        $controller = app(SaleController::class);
        foreach ($sales as $sale) {
            try {
                $controller->settlePendingPosMomo($sale);
            } catch (\Throwable $e) {
                Log::warning('POS Mobile Money settlement failed', ['sale' => $sale->id, 'error' => $e->getMessage()]);
            }
        }
    }

    protected function settleDonations()
    {
        if (! Schema::hasTable('public_donations')) {
            return;
        }
        $donate = app(PublicDonateController::class);
        $rows = PublicDonation::whereIn('status', ['pending', 'waiting'])
            ->whereNotNull('campay_reference')
            ->where('updated_at', '>=', now()->subDays(3))
            ->orderByDesc('id')
            ->limit(12)
            ->get();
        foreach ($rows as $donation) {
            try {
                $donate->refresh($donation);
            } catch (\Throwable $e) {
                Log::warning('Donation settlement failed', ['id' => $donation->id, 'error' => $e->getMessage()]);
            }
        }
    }

    protected function linksForSale($saleId)
    {
        $saleId = (int) $saleId;
        $query = DocumentPaymentLink::query()
            ->whereIn('status', ['pending', 'waiting'])
            ->where(function ($inner) use ($saleId) {
                $inner->where('document_id', $saleId);
                if (Schema::hasColumn('document_payment_links', 'cover_ids')) {
                    $inner->orWhere('cover_ids', (string) $saleId)
                        ->orWhere('cover_ids', 'like', $saleId.',%')
                        ->orWhere('cover_ids', 'like', '%,'.$saleId)
                        ->orWhere('cover_ids', 'like', '%,'.$saleId.',%');
                }
            });

        return $query->orderByDesc('id')->limit(8)->get();
    }
}
