<?php

namespace App\Console\Commands;

use App\Security\SecurityAlertDispatcher;
use Illuminate\Console\Command;

class SecurityAlertPulse extends Command
{
    protected $signature = 'security:pulse';

    protected $description = 'Record that the security alert pipeline is running';

    public function handle()
    {
        if (! config('security_alerts.enabled')) {
            $this->info('Security alerts are off.');

            return 0;
        }
        app(SecurityAlertDispatcher::class)->pulse();
        $this->info('Security alert pulse recorded.');

        return 0;
    }
}
