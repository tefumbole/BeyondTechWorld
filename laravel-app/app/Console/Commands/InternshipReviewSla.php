<?php

namespace App\Console\Commands;

use App\Services\Internship\InternshipProgramService;
use Illuminate\Console\Command;

class InternshipReviewSla extends Command
{
    protected $signature = 'internship:review-sla {--remind-only} {--resend-open : Send the current task again to every student still working on it}';

    protected $description = 'Grade submissions left for 24 hours at 85% and send the next task';

    public function handle(InternshipProgramService $service)
    {
        $reminders = $service->remindPendingReviews();
        $this->info("Sent {$reminders} review reminder(s).");

        if ($this->option('remind-only')) {
            return 0;
        }

        $result = $service->catchUpPlacements((bool) $this->option('resend-open'));
        $this->info('Graded '.$result['graded'].' submission(s) at 85% after 24 hours.');
        $this->info('Released '.$result['released'].' next task(s).');
        $this->info('Sent '.$result['resent'].' current task(s) again.');

        return 0;
    }
}
