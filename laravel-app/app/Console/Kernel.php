<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        Commands\ReminderCron::class,
        Commands\SendScheduledAnnouncements::class,
        Commands\RentalReturnReminderCron::class,
        Commands\SendBookingReminders::class,
        Commands\ResendBookingSignedPackage::class,
        Commands\SendBookingInvoiceWhatsApp::class,
        Commands\ThankFuneralContributors::class,
        Commands\SendContractSignatureReminders::class,
        Commands\ProcessContractReminders::class,
        Commands\ProcessContractExpiryAlerts::class,
        Commands\InternshipReconcileReleases::class,
        Commands\InternshipImportCurriculum::class,
        Commands\InternshipTimesheetReminders::class,
        Commands\InternshipReviewSla::class,
        Commands\InternshipSendResetLinks::class,
        Commands\InternshipNotifyIntern::class,
        Commands\InternshipNotifySubmission::class,
        Commands\WealthSyncIncome::class,
        Commands\SendOnlineInvitationReminders::class,
        Commands\FixFuneralEulogies::class,
        Commands\ProvisionSystemTestAccount::class,
        Commands\TravelCompany::class,
        Commands\PayScheduledEventCrew::class,
        Commands\SendUnsignedAntivirusRequests::class,
        Commands\SendRecentApprovedAntivirusCopies::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('payments:settle')->everyMinute()->withoutOverlapping(2);
        $schedule->command('reminder:cron')->everyMinute();
        $schedule->command('announcements:send-scheduled')->everyMinute();
        $schedule->command('letters:send-scheduled')->everyMinute();
        $schedule->command('rental:return-reminders')->everyFiveMinutes();
        $schedule->command('bookings:send-reminders')->everyMinute();
        $schedule->command('events:publish-scheduled')->everyMinute();
        $schedule->command('events:pay-scheduled')->everyMinute()->withoutOverlapping(10);
        $schedule->command('events:process-reminders')->everyMinute()->withoutOverlapping(10);
        $schedule->command('tasks:process')->everyMinute()->withoutOverlapping(10);
        $schedule->command('announcements:process')->everyMinute()->withoutOverlapping(60);
        $schedule->command('announcements:drain')->everyMinute()->withoutOverlapping(10);
        // Signer and antivirus reminders are sent only when someone presses the button.
        $schedule->command('contracts:expiry-alerts')->dailyAt('08:00');
        // Stagger internship WhatsApp so the three hourly jobs do not start together.
        $schedule->command('internship:reconcile-releases')->everyFiveMinutes()->withoutOverlapping(8);
        $schedule->command('internship:review-sla')->hourlyAt(20)->withoutOverlapping();
        // Timesheet reminders are off for every intern.
        $schedule->command('online-invitations:send-reminders')->everyMinute();
        $schedule->command('wealth:sync-income')->hourlyAt(40)->withoutOverlapping();
        $schedule->command('cloud:process-subscriptions')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('assistant:forget-expired-briefs')->hourlyAt(50)->withoutOverlapping();
        $schedule->command('whatsapp:prune-webhooks')->dailyAt('03:20')->withoutOverlapping();
        $schedule->command('whatsapp:recount-unread')->everyFiveMinutes()->withoutOverlapping(4);
        $schedule->command('whatsapp:prune-group-messages')->dailyAt('03:40')->withoutOverlapping();
        $schedule->command('property:generate-rent')->dailyAt('00:25')->withoutOverlapping();
        if (config('services.property.reminders_enabled')) {
            $schedule->command('property:rent-reminders')->dailyAt('08:10')->withoutOverlapping();
        }
        if (config('services.calendar.reminders_enabled')) {
            $schedule->command('whatsapp:appointment-reminders')->hourlyAt(15)->withoutOverlapping();
        }
        $schedule->command('hotspot:enforce')->everyMinute()->withoutOverlapping();
        if (config('cloud.mai_customer.enabled')) {
            $schedule->command('mai:ingest-events')->everyMinute()->withoutOverlapping();
        }
        if (config('security_alerts.enabled')) {
            $schedule->command('security:pulse')->everyFiveMinutes()->withoutOverlapping();
        }
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
