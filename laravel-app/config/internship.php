<?php

return [
    /*
    | A submission left ungraded for 24 hours is marked 85% and the next task
    | is sent. review_sla_working_days is only the supervisor reminder window.
    */
    'review_sla_hours' => 24,
    'review_sla_working_days' => (int) env('INTERNSHIP_REVIEW_SLA_DAYS', 2),

    /*
    | Working days a submission may wait before the supervisor gets a nudge.
    | Must be lower than the SLA to be useful; 0 disables the nudge.
    */
    'review_reminder_working_days' => (int) env('INTERNSHIP_REVIEW_REMINDER_DAYS', 1),

    /*
    | Score recorded when nobody grades the submission within 24 hours.
    */
    'auto_accept_score' => env('INTERNSHIP_AUTO_ACCEPT_SCORE') !== null
        ? (int) env('INTERNSHIP_AUTO_ACCEPT_SCORE')
        : 85,
];
