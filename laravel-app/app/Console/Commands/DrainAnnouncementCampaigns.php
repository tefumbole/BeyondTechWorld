<?php

namespace App\Console\Commands;

use App\Services\AnnouncementCampaignQueue;
use Illuminate\Console\Command;

class DrainAnnouncementCampaigns extends Command
{
    protected $signature = 'announcements:drain {--limit=6}';

    protected $description = 'Send the next paced slice of queued announcement campaigns';

    public function handle(AnnouncementCampaignQueue $queue)
    {
        $sent = $queue->drain((int) $this->option('limit'));
        $this->info('Campaign deliveries processed: '.$sent);

        return 0;
    }
}
