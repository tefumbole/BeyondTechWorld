<?php

namespace App\Console\Commands;

use App\InternshipEnrolment;
use App\Support\StudentPasswordReset;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class InternshipSendResetLinks extends Command
{
    protected $signature = 'internship:send-reset-links';

    protected $description = 'WhatsApp a password reset link to a new intern who has not finished setting a password';

    public function handle()
    {
        $enrolments = InternshipEnrolment::with('student')
            ->whereIn('status', ['pending', 'active', 'paused'])
            ->orderByDesc('id')
            ->get();

        $targets = [];
        $newest = null;
        foreach ($enrolments as $enrolment) {
            $student = $enrolment->student;
            if (! $student) {
                continue;
            }
            if ($newest === null) {
                $newest = $student;
            }
            $mustSet = Schema::hasColumn('users', 'must_set_password') && $student->must_set_password;
            if ($mustSet) {
                $targets[(int) $student->id] = $student;
            }
        }

        if (! $targets && $newest) {
            $created = $newest->created_at ? Carbon::parse($newest->created_at) : null;
            if ($created && $created->greaterThan(now()->subDays(30))) {
                $targets[(int) $newest->id] = $newest;
            }
        }

        if (! $targets) {
            $this->info('No intern is waiting on a password.');

            return 0;
        }

        $sent = 0;
        foreach ($targets as $student) {
            $phone = trim((string) $student->phone);
            if ($phone === '') {
                $this->warn($student->name.' has no phone.');
                continue;
            }
            $accounts = [[
                'type' => 'web',
                'id' => (int) $student->id,
                'username' => $student->username ?: ($student->email ?: $student->name),
            ]];
            $token = StudentPasswordReset::remember($accounts, $phone, $student->name);
            $result = StudentPasswordReset::send($phone, $student->name, $token);
            if (empty($result['success'])) {
                $this->warn($student->name.' was not sent a link.');
                continue;
            }
            $this->info('Reset link sent to '.$student->name.'.');
            $sent++;
            usleep(5500000);
        }

        $this->info("Sent {$sent} reset link(s).");

        return 0;
    }
}
