<?php

namespace App\Console\Commands;

use App\Services\AnnouncementCampaignQueue;
use App\WaAnnouncement;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SimulateAnnouncementCampaign extends Command
{
    protected $signature = 'announcements:simulate {--count=20}';

    protected $description = 'Queue a simulated announcement campaign that does not send WhatsApp messages';

    public function handle(AnnouncementCampaignQueue $queue)
    {
        $count = max(1, min(4000, (int) $this->option('count')));
        $row = new WaAnnouncement();
        $row->id = (string) Str::uuid();
        $row->subject = 'Simulated campaign';
        $row->body = 'Simulation';
        $row->status = 'sending';
        $row->whatsapp_status = 'sending';
        $row->send_whatsapp = true;
        $row->simulate = true;
        $row->reference = 'SIM/'.date('His');
        $people = [];
        for ($i = 1; $i <= $count; $i++) {
            $people[] = [
                'kind' => 'contact',
                'name' => 'Test '.$i,
                'phone' => '23767000'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ];
        }
        $row->recipients_json = json_encode($people);
        $row->save();
        $queue->enqueue($row, $people);
        $guard = 0;
        do {
            $queue->clearRest($row);
            $queue->drainOne($row->fresh(), AnnouncementCampaignQueue::PART);
            $progress = $queue->progress($row->id);
            $guard++;
        } while ($progress['queued'] > 0 && $guard < 200);
        $progress = $queue->progress($row->id);
        $this->info('Simulated '.$count.' recipients. Sent '.$progress['sent'].', failed '.$progress['failed'].'.');

        return $progress['sent'] === $count ? 0 : 1;
    }
}
