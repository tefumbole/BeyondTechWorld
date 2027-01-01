<?php

namespace Tests\Feature;

use App\Services\AnnouncementCampaignQueue;
use App\Services\ContactNameBook;
use App\Support\CameroonPhone;
use App\WaAnnouncement;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnnouncementCampaignQueueTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('wa_announcements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference')->nullable();
            $table->string('subject');
            $table->longText('body')->nullable();
            $table->string('status', 30)->default('draft');
            $table->string('whatsapp_status', 30)->default('draft');
            $table->boolean('send_whatsapp')->default(true);
            $table->boolean('is_scheduled')->default(false);
            $table->longText('recipients_json')->nullable();
            $table->longText('cc_json')->nullable();
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('mai_session_id')->nullable();
            $table->string('campaign_status', 24)->nullable();
            $table->text('exclude_json')->nullable();
            $table->string('campaign_note', 255)->nullable();
            $table->boolean('simulate')->default(false);
            $table->timestamps();
        });
        Schema::create('account_contact_names', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('cloud_tenant_id')->default(0);
            $table->unsignedInteger('mai_session_id')->default(0);
            $table->string('phone', 32);
            $table->string('manual_name', 191)->nullable();
            $table->boolean('name_locked')->default(false);
            $table->string('campay_name', 191)->nullable();
            $table->string('saved_name', 191)->nullable();
            $table->string('wa_name', 191)->nullable();
            $table->boolean('excluded')->default(false);
            $table->boolean('removed')->default(false);
            $table->string('source', 40)->nullable();
            $table->timestamps();
        });
        Schema::create('wa_announcement_deliveries', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('announcement_id', 64);
            $table->string('phone', 32);
            $table->string('jid', 191)->nullable();
            $table->string('name', 191)->nullable();
            $table->string('kind', 16)->default('to');
            $table->string('status', 20)->default('queued');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('error', 255)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_missing_cameroon_six_is_restored_before_identity_use()
    {
        $this->assertSame('237675321739', CameroonPhone::digits('+237 75321739'));
    }

    public function test_manual_name_stays_ahead_of_later_sync()
    {
        $book = app(ContactNameBook::class);
        $book->saveManual('23775321739', 'Pastor John', 0);
        $book->rememberSynced('237675321739', 'Phone Name', 'WhatsApp Name', 0, 'WhatsApp');

        $this->assertSame('Pastor John', $book->displayName('237675321739', 0));
        $this->assertSame('Pastor John', $book->lockedName('+237 75321739', 0));
    }

    public function test_simulated_campaign_dedupes_excludes_and_completes_without_sending()
    {
        $book = app(ContactNameBook::class);
        $book->setExcluded('237670000002', true, 0);

        $row = new WaAnnouncement();
        $row->id = (string) Str::uuid();
        $row->subject = 'Simulated campaign';
        $row->body = 'Simulation';
        $row->status = 'sending';
        $row->whatsapp_status = 'sending';
        $row->send_whatsapp = true;
        $row->simulate = true;
        $row->reference = 'SIM/TEST';
        $row->exclude_json = json_encode(['237670000003']);
        $people = [
            ['kind' => 'contact', 'name' => 'One', 'phone' => '237670000001'],
            ['kind' => 'contact', 'name' => 'One again', 'phone' => '237670000001'],
            ['kind' => 'contact', 'name' => 'Two', 'phone' => '237670000002'],
            ['kind' => 'contact', 'name' => 'Three', 'phone' => '237670000003'],
            ['kind' => 'contact', 'name' => 'Four', 'phone' => '237670000004'],
        ];
        $row->recipients_json = json_encode($people);
        $row->save();

        $queue = app(AnnouncementCampaignQueue::class);
        $queue->enqueue($row, $people);
        $queue->pause($row->id);
        $this->assertSame(0, $queue->drainOne($row->fresh(), 10));
        $queue->resume($row->id);
        $queue->drainOne($row->fresh(), 10);
        $progress = $queue->progress($row->id);

        $this->assertSame(4, $progress['selected']);
        $this->assertSame(2, $progress['eligible']);
        $this->assertSame(2, $progress['sent']);
        $this->assertSame(0, $progress['failed']);
        $this->assertSame(2, $progress['excluded']);
        $this->assertSame(100, $progress['percent']);
        $this->assertSame('completed', $row->fresh()->campaign_status);
    }

    public function test_large_campaign_stops_after_fifty_and_waits_before_the_next_part()
    {
        $row = new WaAnnouncement();
        $row->id = (string) Str::uuid();
        $row->subject = 'Split campaign';
        $row->body = 'Simulation';
        $row->status = 'sending';
        $row->whatsapp_status = 'sending';
        $row->send_whatsapp = true;
        $row->simulate = true;
        $row->reference = 'SIM/SPLIT';
        $people = [];
        for ($i = 1; $i <= 60; $i++) {
            $people[] = [
                'kind' => 'contact',
                'name' => 'Person '.$i,
                'phone' => '23767001'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ];
        }
        $row->recipients_json = json_encode($people);
        $row->save();

        $queue = app(AnnouncementCampaignQueue::class);
        $queue->enqueue($row, $people);
        $this->assertSame(50, $queue->drainOne($row->fresh(), 80));
        $progress = $queue->progress($row->id);
        $this->assertSame(50, $progress['sent']);
        $this->assertSame(10, $progress['queued']);
        $this->assertSame(2, $progress['parts']);
        $this->assertGreaterThan(0, $queue->restSecondsLeft($row->fresh()));
        $this->assertSame(0, $queue->drainOne($row->fresh(), 80));

        $queue->clearRest($row);
        $this->assertSame(10, $queue->drainOne($row->fresh(), 80));
        $this->assertSame(60, $queue->progress($row->id)['sent']);
        $this->assertSame('completed', $row->fresh()->campaign_status);
    }
}
