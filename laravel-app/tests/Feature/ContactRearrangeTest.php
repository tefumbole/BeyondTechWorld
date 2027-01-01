<?php

namespace Tests\Feature;

use App\Services\ContactNameBook;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContactRearrangeTest extends TestCase
{
    protected $cachePath;
    protected $cacheBackup;

    protected function setUp(): void
    {
        parent::setUp();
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
        Schema::create('whatsapp_contacts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('normalized_phone', 32)->nullable();
            $table->string('wa_name', 191)->nullable();
            $table->timestamps();
        });
        $this->cachePath = storage_path('app/campay-holder-cache.json');
        $this->cacheBackup = is_file($this->cachePath) ? file_get_contents($this->cachePath) : null;
        if (! is_dir(dirname($this->cachePath))) {
            mkdir(dirname($this->cachePath), 0775, true);
        }
        file_put_contents($this->cachePath, json_encode([
            'hits' => [
                '237670000099' => ['name' => 'Campay Only'],
                '237670000001' => ['name' => 'Campay Holder'],
            ],
        ]));
    }

    protected function tearDown(): void
    {
        if ($this->cacheBackup === null) {
            if (is_file($this->cachePath)) {
                unlink($this->cachePath);
            }
        } else {
            file_put_contents($this->cachePath, $this->cacheBackup);
        }
        parent::tearDown();
    }

    public function test_directory_keeps_whatsapp_contacts_and_uses_whatsapp_name_when_campay_is_missing()
    {
        DB::table('whatsapp_contacts')->insert([
            ['normalized_phone' => '237670000001', 'wa_name' => 'WhatsApp One', 'created_at' => now(), 'updated_at' => now()],
            ['normalized_phone' => '237670000002', 'wa_name' => 'Saved On WhatsApp', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $book = app(ContactNameBook::class);
        $directory = $book->directory('', 0, 1, 80);
        $phones = array_column($directory['rows'], 'phone');

        $this->assertContains('237670000001', $phones);
        $this->assertContains('237670000002', $phones);
        $this->assertNotContains('237670000099', $phones);

        $byPhone = [];
        foreach ($directory['rows'] as $row) {
            $byPhone[$row['phone']] = $row;
        }
        $this->assertSame('Campay Holder', $byPhone['237670000001']['name']);
        $this->assertSame('Saved On WhatsApp', $byPhone['237670000002']['name']);
        $this->assertSame('', $byPhone['237670000002']['campay_name']);
    }

    public function test_save_all_keeps_only_edited_names_and_delete_hides_selected_contacts()
    {
        DB::table('whatsapp_contacts')->insert([
            ['normalized_phone' => '237670000001', 'wa_name' => 'WhatsApp One', 'created_at' => now(), 'updated_at' => now()],
            ['normalized_phone' => '237670000002', 'wa_name' => 'Saved On WhatsApp', 'created_at' => now(), 'updated_at' => now()],
            ['normalized_phone' => '237670000003', 'wa_name' => 'Keep Me', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $book = app(ContactNameBook::class);
        $saved = $book->saveMany([
            '237670000001' => 'Campay Holder',
            '237670000002' => 'Edited Two',
            '237670000003' => 'Keep Me',
        ], 0);

        $this->assertSame(1, $saved);
        $this->assertSame('Edited Two', $book->displayName('237670000002', 0));
        $this->assertSame('Campay Holder', $book->displayName('237670000001', 0));
        $this->assertSame('', $book->lockedName('237670000001', 0));

        $this->assertSame(2, $book->removeMany(['237670000002', '237670000003'], 0));
        $phones = array_column($book->directory('', 0, 1, 80)['rows'], 'phone');
        $this->assertContains('237670000001', $phones);
        $this->assertNotContains('237670000002', $phones);
        $this->assertNotContains('237670000003', $phones);
    }

    public function test_group_view_lists_only_that_whatsapp_group()
    {
        DB::table('whatsapp_contacts')->insert([
            ['normalized_phone' => '237670000001', 'wa_name' => 'WhatsApp One', 'created_at' => now(), 'updated_at' => now()],
            ['normalized_phone' => '237670000002', 'wa_name' => 'Saved On WhatsApp', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $groups = \Mockery::mock(\App\Services\WhatsApp\GroupContactExportService::class);
        $groups->shouldReceive('notifiableMembers')->with('120363000000000000@g.us')->andReturn([
            ['phone' => '237670000002', 'name' => 'Saved On WhatsApp'],
        ]);
        $this->app->instance(\App\Services\WhatsApp\GroupContactExportService::class, $groups);

        $directory = app(ContactNameBook::class)->directory('', 0, 1, 80, '120363000000000000@g.us');
        $phones = array_column($directory['rows'], 'phone');

        $this->assertSame(['237670000002'], $phones);
        $this->assertSame(1, $directory['pages']);
    }

    public function test_repeated_groups_with_the_same_name_and_members_are_listed_once()
    {
        $groups = \Mockery::mock(\App\Services\WhatsApp\GroupContactExportService::class);
        $groups->shouldReceive('notifiableMembers')->with('120363000000000001@g.us')->andReturn([
            ['phone' => '237670000002', 'name' => 'Saved On WhatsApp'],
        ]);
        $groups->shouldReceive('notifiableMembers')->with('120363000000000002@g.us')->andReturn([
            ['phone' => '237670000002', 'name' => 'Saved On WhatsApp'],
        ]);
        $groups->shouldReceive('notifiableMembers')->with('120363000000000003@g.us')->andReturn([
            ['phone' => '237670000009', 'name' => 'Other'],
        ]);
        $this->app->instance(\App\Services\WhatsApp\GroupContactExportService::class, $groups);

        $unique = app(ContactNameBook::class)->uniqueListedGroups([
            ['jid' => '120363000000000001@g.us', 'name' => 'NBC Boys Brigade'],
            ['jid' => '120363000000000002@g.us', 'name' => 'NBC Boys Brigade'],
            ['jid' => '120363000000000003@g.us', 'name' => 'NBC Boys Brigade'],
        ], 0);

        $this->assertSame(['120363000000000001@g.us', '120363000000000003@g.us'], array_column($unique, 'jid'));
    }

    public function test_placeholder_groups_with_the_same_name_keep_the_larger_copy()
    {
        $groups = \Mockery::mock(\App\Services\WhatsApp\GroupContactExportService::class);
        $groups->shouldReceive('notifiableMembers')->with('120363000000000011@g.us')->andReturn([
            ['phone' => '237670000002', 'name' => 'One'],
            ['phone' => '237670000003', 'name' => 'Two'],
            ['phone' => '237670000004', 'name' => 'Three'],
            ['phone' => '237670000005', 'name' => 'Four'],
        ]);
        $groups->shouldReceive('notifiableMembers')->with('120363000000000012@g.us')->andReturn([
            ['phone' => '237670000006', 'name' => 'Five'],
        ]);
        $this->app->instance(\App\Services\WhatsApp\GroupContactExportService::class, $groups);

        $unique = app(ContactNameBook::class)->uniqueListedGroups([
            ['jid' => '120363000000000011@g.us', 'name' => '.'],
            ['jid' => '120363000000000012@g.us', 'name' => '.'],
        ], 0);

        $this->assertSame(['120363000000000011@g.us'], array_column($unique, 'jid'));
    }

    public function test_named_and_unnamed_views_split_contacts()
    {
        DB::table('whatsapp_contacts')->insert([
            ['normalized_phone' => '237670000002', 'wa_name' => 'Saved On WhatsApp', 'created_at' => now(), 'updated_at' => now()],
            ['normalized_phone' => '237670000004', 'wa_name' => '', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $book = app(ContactNameBook::class);
        $named = array_column($book->directory('', 0, 1, 80, '', 'named')['rows'], 'phone');
        $unnamed = array_column($book->directory('', 0, 1, 80, '', 'unnamed')['rows'], 'phone');

        $this->assertContains('237670000002', $named);
        $this->assertNotContains('237670000004', $named);
        $this->assertContains('237670000004', $unnamed);
        $this->assertNotContains('237670000002', $unnamed);

        $ordered = array_column($book->directory('', 0, 1, 80)['rows'], 'phone');
        $this->assertSame('237670000002', $ordered[0]);
        $this->assertSame('237670000004', $ordered[1]);

        $found = array_column($book->directory('saved on', 0, 1, 80)['rows'], 'phone');
        $this->assertSame(['237670000002'], $found);
        $byNumber = array_column($book->directory('000004', 0, 1, 80)['rows'], 'phone');
        $this->assertSame(['237670000004'], $byNumber);
    }

    public function test_send_list_keeps_selected_contacts_for_this_account()
    {
        Schema::create('account_send_lists', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('cloud_tenant_id')->default(0);
            $table->unsignedInteger('mai_session_id')->default(0);
            $table->string('name', 191);
            $table->timestamps();
        });
        Schema::create('account_send_list_members', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('send_list_id');
            $table->string('phone', 32);
            $table->timestamps();
        });

        $lists = app(\App\Services\ContactSendList::class);
        $id = $lists->create('Friday list', 0);
        $this->assertSame(2, $lists->addMembers($id, ['237670000002', '237670000004'], 0));
        $groups = $lists->asGroups(0);

        $this->assertSame('Send list: Friday list', $groups[0]['name']);
        $this->assertSame('list:'.$id.'@send.list', $groups[0]['jid']);
        $this->assertCount(2, $lists->members($id, 0));
        $this->assertTrue($lists->isSendListJid($groups[0]['jid']));
    }

    public function test_manual_name_wins_for_sibling_phone_forms_and_later_sync()
    {
        DB::table('whatsapp_contacts')->insert([
            ['normalized_phone' => '23777586818', 'wa_name' => 'Rev Njini Edward', 'created_at' => now(), 'updated_at' => now()],
            ['normalized_phone' => '237677586818', 'wa_name' => 'Rev Njini Edward', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $book = app(ContactNameBook::class);
        $book->saveManual('237677586818', 'Rev. Dr. Njini Edward', 0);
        $book->rememberSynced('23777586818', 'Phone Name', 'WhatsApp Name', 0, 'WhatsApp');

        $this->assertSame('Rev. Dr. Njini Edward', $book->lockedName('23777586818', 0));
        $this->assertSame('Rev. Dr. Njini Edward', $book->displayName('23777586818', 0));
        $this->assertSame('Rev. Dr. Njini Edward', DB::table('whatsapp_contacts')->where('normalized_phone', '23777586818')->value('wa_name'));
        $this->assertSame('Rev. Dr. Njini Edward', DB::table('whatsapp_contacts')->where('normalized_phone', '237677586818')->value('wa_name'));
        $this->assertContains('237677586818', $book->phonesMatching('Njini Edward', 0));

        $contact = new \App\WhatsApp\WhatsAppContact();
        $contact->normalized_phone = '23777586818';
        $contact->wa_name = 'Rev Njini Edward';
        $this->assertSame('Rev. Dr. Njini Edward', $contact->displayName());
    }

    public function test_locked_name_is_found_when_tenant_context_is_missing()
    {
        $tenant = new class {
            public function getKey()
            {
                return 1;
            }
        };
        app(\App\Services\Cloud\CloudTenantContext::class)->set($tenant);
        app(ContactNameBook::class)->saveManual('237670000088', 'Pastor John', 0);
        app(\App\Services\Cloud\CloudTenantContext::class)->clear();

        $this->assertSame('Pastor John', app(ContactNameBook::class)->lockedName('237670000088', 0));
        $this->assertSame('Pastor John', app(ContactNameBook::class)->displayName('237670000088', 0));
    }

    public function test_customer_session_lock_does_not_rename_the_business_line()
    {
        $book = app(ContactNameBook::class);
        $book->saveManual('237670000077', 'Customer Name', 5);

        $this->assertSame('Customer Name', $book->lockedName('237670000077', 5));
        $this->assertSame('', $book->lockedName('237670000077', 0));
    }

    public function test_manual_name_beats_a_longer_conversation_label()
    {
        app(ContactNameBook::class)->saveManual('237670000066', 'Njini', 5);
        $contact = new \App\WhatsApp\WhatsAppContact();
        $contact->normalized_phone = '237670000066';
        $contact->wa_name = 'Rev Njini Edward';
        $conversation = new \App\WhatsApp\WhatsAppConversation();
        $conversation->mai_session_id = 5;
        $conversation->peer_label = 'Rev Njini Edward';

        $this->assertSame('Njini', app(\App\Services\Mai\PersonalHub::class)->label($contact, $conversation));
        $this->assertSame('Njini', app(\App\Services\Mai\MaiIdentity::class)->display($conversation, $contact));
    }
}
