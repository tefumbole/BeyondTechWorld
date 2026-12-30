<?php

namespace App\Console\Commands;

use App\Services\ReceivedMomoSettlement;
use Illuminate\Console\Command;

class SettleReceivedPayments extends Command
{
    protected $signature = 'payments:settle';

    protected $description = 'Apply confirmed Mobile Money collections to sales, deposits, and pay links, then send receipts';

    public function handle(ReceivedMomoSettlement $settlement)
    {
        $settlement->settle(true);
        $this->info('Confirmed Mobile Money collections were checked.');
    }
}
