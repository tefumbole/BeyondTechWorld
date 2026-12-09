<?php

namespace App\Support;

use App\Services\Messaging\NotificationRouter;

class PaymentNotice
{
    public static function send($customer, $document, $method, $amount)
    {
        try {
            if (! $customer || ! $document) {
                return;
            }
            $phone = trim((string) (isset($customer->phone_number) ? $customer->phone_number : ''));
            if ($phone === '' && isset($customer->phone)) {
                $phone = trim((string) $customer->phone);
            }
            if ($phone === '') {
                return;
            }
            $name = trim((string) (isset($customer->name) ? $customer->name : ''));
            if (method_exists(BlockedParty::class, 'refusesMoney') && BlockedParty::refusesMoney([$phone, $name])) {
                return;
            }
            $method = trim((string) $method);
            if ($method === '') {
                $method = 'payment';
            }
            $paid = number_format((float) $amount, 0, '.', ' ');
            $reference = trim((string) (isset($document->reference_no) ? $document->reference_no : ''));
            $due = (float) (isset($document->grand_total) ? $document->grand_total : 0) - (float) (isset($document->paid_amount) ? $document->paid_amount : 0);
            $body = 'Dear '.($name !== '' ? $name : 'client').",\n\n";
            $body .= 'We received *'.$paid.' XAF* by '.$method;
            if ($reference !== '') {
                $body .= ' for '.$reference;
            }
            $body .= ".\n";
            if ($due > 0.5) {
                $body .= 'Amount still due: *'.number_format($due, 0, '.', ' ')." XAF*.\n";
            } else {
                $body .= "This bill is paid.\n";
            }
            if (strcasecmp($method, 'Deposit') === 0) {
                $left = (float) (isset($customer->deposit) ? $customer->deposit : 0) - (float) (isset($customer->expense) ? $customer->expense : 0);
                $body .= 'Deposit balance left: *'.number_format(max(0, $left), 0, '.', ' ')." XAF*.\n";
            }
            app(NotificationRouter::class)->sendWhatsAppText($phone, $body);
        } catch (\Throwable $e) {
            \Log::warning('Payment WhatsApp failed: '.$e->getMessage());
        }
    }
}
