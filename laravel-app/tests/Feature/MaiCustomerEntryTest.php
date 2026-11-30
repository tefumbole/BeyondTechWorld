<?php

namespace Tests\Feature;

use App\Mai\MaiSession;
use App\WhatsApp\WhatsAppContact;
use App\WhatsApp\WhatsAppConversation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MaiCustomerEntryTest extends TestCase
{
    protected $calls = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['cloud.mai_customer.enabled' => true, 'cloud.mai_customer.api_sending' => false]);
        $this->withoutMiddleware([
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\ThrottleRequests::class,
            \App\Http\Middleware\LogActivity::class,
            \App\Http\Middleware\ResolveCloudTenant::class,
        ]);
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('username')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('phone')->nullable();
            $table->integer('role_id')->default(5);
            $table->boolean('is_active')->default(1);
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('whatsapp_contacts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('normalized_phone', 32)->unique();
            $table->string('display_phone', 48)->nullable();
            $table->string('wa_name', 191)->nullable();
            $table->timestamps();
        });
        Schema::create('whatsapp_conversations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('contact_id')->index();
            $table->unsignedInteger('mai_session_id')->nullable()->index();
            $table->string('mode', 16)->default('HUMAN');
            $table->string('status', 16)->default('OPEN');
            $table->string('channel', 32)->nullable();
            $table->string('peer_label', 191)->nullable();
            $table->unsignedInteger('unread_count')->default(0);
            $table->text('last_message')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
        });
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('conversation_id')->index();
            $table->unsignedBigInteger('contact_id')->index();
            $table->string('direction', 16);
            $table->string('type', 24)->default('TEXT');
            $table->text('body')->nullable();
            $table->string('status', 16)->default('SENT');
            $table->timestamps();
        });
        Schema::create('general_settings', function (Blueprint $table) {
            $table->increments('id');
            $table->string('site_title')->nullable();
            $table->string('site_logo')->nullable();
            $table->string('currency')->nullable();
            $table->string('currency_position')->nullable();
            $table->string('staff_access')->nullable();
            $table->string('date_format')->nullable();
            $table->timestamps();
        });
        \DB::table('general_settings')->insert(['id' => 1, 'site_title' => 'Beyond']);
        Schema::create('whatsapp_settings', function (Blueprint $table) {
            $table->increments('id');
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
        $this->artisan('migrate', ['--path' => 'database/migrations/2026_11_26_233000_create_mai_customer_sessions.php', '--force' => true]);
        $this->script(['status' => 'NOT_CONNECTED']);
    }

    public function test_a_connected_customer_opens_the_shared_inbox_from_every_entry()
    {
        $user = $this->person('Ada', '237670000501');
        $this->script(['status' => 'CONNECTED', 'phone' => '237670000501']);
        $this->actingAs($user);

        $this->get('/whatsapp-mai')->assertRedirect('/whatsapp-mai/inbox');
        $this->get('/whatsapp-mai/open')->assertRedirect('/whatsapp-mai/inbox');
        $this->get('/whatsapp-mai/home')->assertRedirect('/whatsapp-mai/inbox');
        $posts = $this->posted();
        $this->assertSame([], $posts);

        $inbox = $this->get('/whatsapp-mai/inbox');
        $inbox->assertOk();
        $inbox->assertSee('Announcements');
        $inbox->assertSee('Ask Mai');
        $inbox->assertSee('BCL V.'.\App\Support\AppVersion::label());
        $inbox->assertSee('mai-boot');
        $inbox->assertSee('mai-icon-192.png');
        $inbox->assertSee('Calls');
        $inbox->assertSee('MAI');
        $inbox->assertSee('Communities');
        $dock = $inbox->getContent();
        $this->assertLessThan(strpos($dock, 'Communities'), strpos($dock, 'Announcements'));
        $this->get('/whatsapp-mai/inbox?pane=calls')->assertOk()->assertSee('Recent')->assertSee('No recent calls')->assertDontSee('Calls are not available');
        $this->get('/whatsapp-mai/inbox?pane=updates')->assertOk()->assertSee('My status')->assertSee('Status');
        $this->get('/whatsapp-mai/inbox?pane=you')->assertOk()->assertSee('Subscriptions')->assertSee('Announcements')->assertSee('Schedule')->assertSee('MAI')->assertSee('Appearance');
        $this->get('/whatsapp-mai/inbox?pane=appearance')->assertOk()->assertSee('Chat theme')->assertSee('Featured')->assertSee('Nature')->assertSee('Live');
        $this->assertStringContainsString('<h1>Ada</h1>', $inbox->getContent());
        $inbox->assertSee('Dashboard');
        $inbox->assertSee('Translation');
        $inbox->assertSee('AI Brief');
        $inbox->assertSee('Settings');
        $inbox->assertSee('Sign out');
        $inbox->assertSee('Sign out and delete');
        $inbox->assertSee(route('whatsapp.mai.session.delete'), false);
        $inbox->assertSee('data-mai-install');
        $inbox->assertSee('compose-line');
        $inbox->assertSee('compose-tools');
        $html = $inbox->getContent();
        $line = strpos($html, 'compose-line');
        $tools = strpos($html, 'compose-tools');
        $body = strpos($html, 'id="chatBody"');
        $file = strpos($html, 'id="chatFile"');
        $this->assertNotFalse($line);
        $this->assertNotFalse($tools);
        $this->assertLessThan($tools, $line);
        $this->assertLessThan($file, $body);
        $inbox->assertSee('/whatsapp-mai/dashboard');
        $inbox->assertSee('/whatsapp-mai/inbox?pane=speech');
        $inbox->assertSee('/whatsapp-mai/inbox?pane=briefing');
        $inbox->assertSee('/whatsapp-mai/inbox?pane=announcements');
        $inbox->assertSee('/whatsapp-mai/inbox?pane=schedules');
        $inbox->assertDontSee('/admin/whatsapp"');
        $inbox->assertDontSee('Clients dashboard');
        $this->assertFalse((bool) config('cloud.mai_customer.api_sending'));
        $this->get('/whatsapp-mai/inbox?pane=speech')->assertOk()->assertSee('Translation');
        $this->get('/whatsapp-mai/inbox?pane=briefing')->assertOk()->assertSee('AI Brief');
        $letter = $this->get('/whatsapp-mai/inbox?pane=announcements');
        $letter->assertOk()->assertSee('Announcements')->assertSee('Subject')->assertSee('Write the letter')->assertSee('Send Now');
        $letter->assertDontSee('Schedule a message');
        $letter->assertDontSee('Schedule Post');
        $this->get('/whatsapp-mai/inbox?pane=updates')->assertOk()->assertSee('My status');
        $this->get('/whatsapp-mai/dashboard')->assertOk()->assertSee('Your dashboard')->assertSee('Ada')->assertDontSee('Operator dashboard');
    }

    public function test_refresh_resumes_one_pairing_attempt_and_linking_does_not_ask_for_an_otp()
    {
        $user = $this->person('Bea', '237670000502');
        $this->script(['status' => 'AWAITING_QR', 'qr' => 'data:image/png;base64,abc', 'pairing_code' => 'WXYZ-1234']);
        $this->actingAs($user);

        $this->get('/whatsapp-mai/open')->assertRedirect('/whatsapp-mai/link');
        $this->get('/whatsapp-mai/link')->assertOk()->assertSee('Signup')->assertSee('Get the code')->assertDontSee('Link by code')->assertDontSee('Scan QR')->assertDontSee('Open Whats MAI')->assertDontSee('link/otp');
        $this->post('/whatsapp-mai/link/otp')->assertRedirect('/whatsapp-mai/link');
        $this->post('/whatsapp-mai/link/otp/verify', ['code' => '123456'])->assertRedirect('/whatsapp-mai/link');
        $this->assertNotContains('POST /sessions/p237670000502/pair', $this->posted());
        $this->assertNotContains('POST /sessions', $this->posted());

        $paired = $this->postJson('/whatsapp-mai/link/pair', ['phone' => '670000502', 'dial' => '237']);
        $paired->assertOk()->assertJsonPath('pairing_code', 'WXYZ-1234');
        $pairCalls = 0;
        foreach ($this->posted() as $call) {
            if (strpos($call, '/pair') !== false) {
                $pairCalls++;
            }
        }
        $this->assertSame(1, $pairCalls);
        $this->get('/whatsapp-mai/link')->assertOk();
        $again = 0;
        foreach ($this->posted() as $call) {
            if (strpos($call, '/pair') !== false) {
                $again++;
            }
        }
        $this->assertSame(1, $again);
    }

    public function test_a_reconnecting_customer_keeps_the_inbox_and_a_stranger_chat_stays_closed()
    {
        $owner = $this->person('Cara', '237670000503');
        $other = $this->person('Dara', '237670000504');
        $session = new MaiSession();
        $session->public_id = 'c503';
        $session->user_id = $owner->id;
        $session->provider = 'mai';
        $session->worker_session_id = 'p237670000503';
        $session->phone_number = '237670000503';
        $session->expected_phone = '237670000503';
        $session->status = 'CONNECTED';
        $session->save();
        $foreign = new MaiSession();
        $foreign->public_id = 'c504';
        $foreign->user_id = $other->id;
        $foreign->provider = 'mai';
        $foreign->worker_session_id = 'p237670000504';
        $foreign->phone_number = '237670000504';
        $foreign->status = 'CONNECTED';
        $foreign->save();
        $contact = new WhatsAppContact();
        $contact->normalized_phone = '237699000777';
        $contact->display_phone = '+237699000777';
        $contact->wa_name = 'Secret';
        $contact->save();
        $chat = new WhatsAppConversation();
        $chat->contact_id = $contact->id;
        $chat->mai_session_id = $foreign->id;
        $chat->mode = 'HUMAN';
        $chat->status = 'OPEN';
        $chat->peer_label = 'Secret';
        $chat->save();
        $this->script(['status' => 'CONNECTING', 'phone' => '237670000503']);
        $this->actingAs($owner);

        $this->get('/whatsapp-mai')->assertRedirect('/whatsapp-mai/inbox');
        $page = $this->get('/whatsapp-mai/inbox');
        $page->assertOk()->assertSee('WhatsApp is reconnecting');
        $this->get('/whatsapp-mai/inbox?open=1&chat='.$chat->id)->assertJson(['ok' => false]);
        $this->assertNotContains('POST /sessions', $this->posted());
    }

    public function test_a_confirmed_link_sends_the_open_link_to_that_phone_and_creates_its_session()
    {
        $user = $this->person('Ema', '237670000505');
        $this->script(['status' => 'CONNECTED', 'phone' => '237670000505']);
        $this->actingAs($user);

        $this->getJson('/whatsapp-mai/link/status')
            ->assertOk()
            ->assertJsonPath('status', 'CONNECTED')
            ->assertJsonPath('redirect', url('/whatsapp-mai/inbox'));
        $sent = (string) session('mai_phone_link_sent');
        $this->assertNotSame('', $sent);
        $this->assertStringContainsString('670000505', $sent);
        $this->assertStringNotContainsString('675321739', $sent);
        $session = MaiSession::where('user_id', $user->id)->first();
        $this->assertNotNull($session);
        $this->assertSame('237670000505', $session->phone_number);
        $this->assertSame('p237670000505', $session->worker_session_id);
    }

    public function test_an_android_phone_opens_the_sent_link_on_the_download_button_and_links_by_code_only()
    {
        $user = $this->person('Faye', '237670000506');
        $this->script(['status' => 'CONNECTED', 'phone' => '237670000506']);
        $url = \URL::temporarySignedRoute('whatsapp.mai.enter', now()->addDay(), ['user' => $user->id]);
        $parts = parse_url($url);
        $android = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36';

        $page = $this->withHeader('User-Agent', $android)->get($parts['path'].'?'.$parts['query']);
        $page->assertOk();
        $html = $page->getContent();
        $download = strpos($html, 'Download for Android');
        $continue = strpos($html, 'Continue to Whats MAI');
        $this->assertNotFalse($download);
        $this->assertNotFalse($continue);
        $this->assertLessThan($continue, $download);
        $this->assertStringContainsString('data-mai-install', $html);
        $this->assertStringContainsString('/whatsapp-mai/manifest.webmanifest', $html);
        $this->assertStringContainsString('beforeinstallprompt', $html);
        $this->assertStringNotContainsString('whats-mai.webmanifest', $html);

        $manifest = $this->get('/whatsapp-mai/manifest.webmanifest');
        $manifest->assertOk();
        $this->assertStringContainsString('application/manifest+json', (string) $manifest->headers->get('content-type'));
        $manifest->assertSee('mai-icon-192.png');
        $manifest->assertSee('mai-icon-512.png');
        $manifest->assertSee('"display":"standalone"', false);
        $manifest->assertSee('"start_url":"/whatsapp-mai/open"', false);
        $manifest->assertSee('"scope":"/whatsapp-mai/"', false);
        $this->assertSame([192, 192], $this->pngSize(public_path('branding/mai-icon-192.png')));
        $this->assertSame([512, 512], $this->pngSize(public_path('branding/mai-icon-512.png')));
        $worker = $this->get('/whatsapp-mai/sw.js');
        $worker->assertOk();
        $this->assertStringNotContainsString('respondWith', $worker->getContent());
        $this->assertStringContainsString('caches.delete', $worker->getContent());
        $installJs = file_get_contents(public_path('js/mai-install.js'));
        $this->assertStringContainsString('beforeinstallprompt', $installJs);
        $this->assertStringContainsString('.prompt()', $installJs);
        $this->assertStringContainsString("showSheet('dismissed')", $installJs);
        $this->assertStringContainsString('Install app', $installJs);
        $this->assertStringContainsString('Open in Chrome', $installJs);

        $this->script(['status' => 'NOT_CONNECTED']);
        $this->actingAs($user);
        $this->withHeader('User-Agent', $android)->get('/whatsapp-mai/link')
            ->assertOk()
            ->assertSee('Signup')
            ->assertSee('Get the code')
            ->assertDontSee('Scan QR')
            ->assertDontSee('Link by code');
        $iphone = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
        $this->withHeader('User-Agent', $iphone)->get('/whatsapp-mai/link')
            ->assertOk()
            ->assertSee('Signup')
            ->assertDontSee('Scan QR');
    }

    public function test_an_android_inbox_opens_without_waiting_for_a_full_sync()
    {
        $user = $this->person('Gia', '237670000507');
        $this->script(['status' => 'CONNECTED', 'phone' => '237670000507']);
        $this->actingAs($user);
        $android = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36';
        $this->withHeader('User-Agent', $android)->get('/whatsapp-mai/inbox')->assertOk();
        $this->assertNotContains('GET /sessions/p237670000507/chats', $this->calls);
    }

    public function test_a_group_post_and_each_selected_person_use_the_phone_saved_name()
    {
        $user = $this->person('Nia', '237670000921');
        $session = new MaiSession();
        $session->public_id = 'c921';
        $session->user_id = $user->id;
        $session->provider = 'mai';
        $session->worker_session_id = 'p237670000921';
        $session->phone_number = '237670000921';
        $session->expected_phone = '237670000921';
        $session->status = 'CONNECTED';
        $session->save();
        if (! Schema::hasTable('wa_announcements')) {
            Schema::create('wa_announcements', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('reference')->nullable();
                $table->string('subject');
                $table->string('header')->nullable();
                $table->longText('body')->nullable();
                $table->string('footer')->nullable();
                $table->unsignedInteger('category_id')->nullable();
                $table->string('status', 30)->default('draft');
                $table->string('whatsapp_status', 30)->default('draft');
                $table->boolean('send_whatsapp')->default(true);
                $table->boolean('send_sms')->default(false);
                $table->boolean('personalized')->default(false);
                $table->boolean('broadcast')->default(false);
                $table->boolean('is_scheduled')->default(false);
                $table->dateTime('scheduled_for')->nullable();
                $table->longText('schedules_json')->nullable();
                $table->longText('recipients_json')->nullable();
                $table->longText('cc_json')->nullable();
                $table->longText('send_results_json')->nullable();
                $table->unsignedInteger('sent_count')->default(0);
                $table->unsignedInteger('cc_sent_count')->default(0);
                $table->string('attachment_path')->nullable();
                $table->string('attachment_name')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->uuid('cloned_from_id')->nullable();
                $table->unsignedInteger('mai_session_id')->nullable();
                $table->timestamps();
            });
        }
        $sent = [];
        config(['cloud.whatsapp.link_transport' => function ($method, $path, $body = null) use (&$sent) {
            if ($method === 'POST' && substr($path, -5) === '/send') {
                $sent[] = $body;
            }
            if (strpos($path, '/group') !== false) {
                return ['participants' => [
                    ['phone' => '237670000931', 'jid' => '237670000931@s.whatsapp.net', 'saved_name' => 'Ada Phone', 'name' => 'Ada Phone'],
                    ['phone' => '237670000932', 'jid' => '237670000932@s.whatsapp.net', 'saved_name' => 'Bo Phone', 'name' => 'Bo Phone'],
                ]];
            }
            if (strpos($path, '/contacts') !== false) {
                return ['contacts' => [
                    ['phone' => '237670000931', 'saved_name' => 'Ada Phone', 'name' => 'Ada Profile', 'saved' => true],
                    ['phone' => '237670000932', 'saved_name' => 'Bo Phone', 'name' => 'Bo Profile', 'saved' => true],
                ]];
            }

            return ['success' => true, 'id' => 'ann-1'];
        }]);

        $group = new \App\WaAnnouncement();
        $group->subject = 'Group note';
        $group->body = 'See you then';
        $group->status = 'draft';
        $group->send_whatsapp = true;
        $group->mai_session_id = $session->id;
        $group->recipients_json = json_encode([[
            'id' => 'group',
            'kind' => 'group',
            'group_jid' => '120363000@g.us',
            'name' => 'Family',
            'phone' => '',
        ]]);
        $group->save();
        app(\App\Services\AnnouncementNotificationService::class)->dispatchAnnouncement($group->fresh());
        $targets = [];
        foreach ($sent as $body) {
            $targets[] = isset($body['to']) ? (string) $body['to'] : '';
        }
        $this->assertContains('120363000@g.us', $targets);
        $this->assertContains('237670000931', $targets);
        $this->assertContains('237670000932', $targets);
        $joined = json_encode($sent);
        $this->assertStringContainsString('Ada Phone', $joined);
        $this->assertStringContainsString('Bo Phone', $joined);
        $this->assertStringNotContainsString('Ada Profile', $joined);

        $sent = [];
        $people = new \App\WaAnnouncement();
        $people->subject = 'People note';
        $people->body = 'Hello there';
        $people->status = 'draft';
        $people->send_whatsapp = true;
        $people->mai_session_id = $session->id;
        $people->recipients_json = json_encode([
            ['id' => 'wa:237670000931', 'kind' => 'contact', 'name' => 'Ada Profile', 'phone' => '237670000931'],
            ['id' => 'wa:237670000932', 'kind' => 'contact', 'name' => 'Bo Profile', 'phone' => '237670000932'],
        ]);
        $people->save();
        app(\App\Services\AnnouncementNotificationService::class)->dispatchAnnouncement($people->fresh());
        $this->assertCount(2, $sent);
        $again = json_encode($sent);
        $this->assertStringContainsString('Ada Phone', $again);
        $this->assertStringContainsString('Bo Phone', $again);
        $this->assertStringNotContainsString('Ada Profile', $again);
    }

    public function test_the_linking_code_stays_hidden_until_the_account_exists()
    {
        $user = $this->person('Noa', '237670000599');
        $user->phone = null;
        $user->save();
        $this->script(['status' => 'AWAITING_QR', 'pairing_code' => 'ABCD-1234']);
        $this->actingAs($user);

        $this->get('/whatsapp-mai/open')->assertRedirect('/whatsapp-mai/open?signup=1');
        $this->get('/whatsapp-mai/link')->assertRedirect('/whatsapp-mai/open?signup=1');
        $this->postJson('/whatsapp-mai/link/pair', ['phone' => '3410060960', 'dial' => '92'])
            ->assertOk()
            ->assertJsonPath('error', 'Create your account before linking.');
        $this->assertSame([], $this->posted());
        $this->get('/whatsapp-mai/open?signup=1')->assertOk()->assertDontSee('Get the code');
    }

    public function test_a_signed_out_visitor_is_sent_to_mai_sign_in_once()
    {
        $this->get('/whatsapp-mai/inbox')->assertRedirect('/whatsapp-mai/open');
        $this->get('/whatsapp-mai/link')->assertRedirect('/whatsapp-mai/open');
        $open = $this->get('/whatsapp-mai/open');
        $open->assertOk()->assertSee('Verify phone number');
        $open->assertSee('/whatsapp-mai/manifest.webmanifest');
        $open->assertDontSee('whats-mai.webmanifest');
        $this->getJson('/whatsapp-mai/link/status')->assertStatus(401)->assertJsonPath('signin', url('/whatsapp-mai/open'));
    }

    public function test_the_business_line_stays_on_the_staff_inbox()
    {
        $user = $this->person('Desk', '237675321739');
        $this->script(['status' => 'CONNECTED', 'phone' => '237675321739']);
        $this->actingAs($user);
        $this->get('/whatsapp-mai')->assertRedirect('/admin/whatsapp/chats');
        $this->assertSame([], $this->posted());
    }

    public function test_a_phone_code_stays_on_the_same_attempt_until_a_fresh_code_replaces_it()
    {
        $user = $this->person('Hana', '237670000508');
        $this->script(['status' => 'AWAITING_QR', 'pairing_code' => 'WXYZ-1234', 'pairing_age_ms' => 1000]);
        $this->actingAs($user);

        session(['mai_link_phone' => '237670000508']);
        $waiting = $this->get('/whatsapp-mai/link');
        $waiting->assertOk()->assertSee('WXYZ-1234');
        $this->assertStringContainsString('id="pair-status">', $waiting->getContent());
        $this->assertSame([], $this->posted());

        $this->script(['status' => 'AWAITING_QR', 'pairing_code' => 'WXYZ-1234', 'pairing_age_ms' => 91000]);
        $this->actingAs($user);
        session(['mai_link_phone' => '237670000508']);
        $expired = $this->get('/whatsapp-mai/link');
        $expired->assertOk();
        $this->assertStringContainsString('id="pair-status">Code expired.', $expired->getContent());
        $this->assertSame([], $this->posted());

        $this->script(['status' => 'ERROR', 'error' => 'The link failed.']);
        $this->actingAs($user);
        session(['mai_link_phone' => '237670000508']);
        $failed = $this->get('/whatsapp-mai/link');
        $failed->assertOk();
        $this->assertStringContainsString('id="pair-status">The link failed.', $failed->getContent());
        $this->assertSame([], $this->posted());

        $this->script(['status' => 'AWAITING_QR', 'pairing_code' => 'NEW1-2345', 'pairing_age_ms' => 0]);
        $this->actingAs($user);
        $this->postJson('/whatsapp-mai/link/pair', ['phone' => '670000508', 'dial' => '237', 'fresh' => 1])
            ->assertOk()
            ->assertJsonPath('pairing_code', 'NEW1-2345');
        $this->assertContains('POST /sessions/p237670000508/pair fresh', $this->posted());
    }

    public function test_a_code_for_another_account_is_rejected_and_a_qr_uses_the_same_redirect()
    {
        $owner = $this->person('Ivo', '237670000509');
        $other = $this->person('Jae', '237670000510');
        $session = new MaiSession();
        $session->public_id = 'c510';
        $session->user_id = $other->id;
        $session->provider = 'mai';
        $session->worker_session_id = 'p237670000510';
        $session->phone_number = '237670000510';
        $session->status = 'CONNECTED';
        $session->save();
        $this->script(['status' => 'CONNECTED', 'phone' => '237670000510', 'qr' => 'data:image/png;base64,abc']);
        $this->actingAs($owner);

        $this->postJson('/whatsapp-mai/link/pair', ['phone' => '670000510', 'dial' => '237'])
            ->assertOk()
            ->assertJsonPath('status', 'ERROR');
        $this->assertSame([], $this->posted());
        $owner->phone = '237670000510';
        $owner->save();
        $this->postJson('/whatsapp-mai/link/pair', ['phone' => '670000510', 'dial' => '237'])
            ->assertOk()
            ->assertJsonPath('error', 'That WhatsApp is already linked to another MAI account.');
        $this->assertSame([], $this->posted());
        $owner->phone = '237670000509';
        $owner->save();

        $this->script(['status' => 'CONNECTED', 'phone' => '237670000509', 'qr' => 'data:image/png;base64,abc']);
        $this->actingAs($owner);
        $qr = $this->postJson('/whatsapp-mai/link/qr', ['phone' => '670000509', 'dial' => '237']);
        $qr->assertOk()->assertJsonPath('status', 'CONNECTED')->assertJsonPath('redirect', url('/whatsapp-mai/inbox'));
        $posts = $this->posted();
        $this->get('/whatsapp-mai/link')->assertRedirect('/whatsapp-mai/inbox');
        $this->assertSame($posts, $this->posted());
    }

    public function test_a_new_inbox_starts_sync_without_downloading_the_chat_list()
    {
        $this->artisan('migrate', ['--path' => 'database/migrations/2026_11_27_160000_create_mai_peers.php', '--force' => true]);
        $user = $this->person('Ina', '237670000511');
        $this->script(['status' => 'CONNECTED', 'phone' => '237670000511']);
        $this->actingAs($user);
        $android = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36';

        $page = $this->withHeader('User-Agent', $android)->get('/whatsapp-mai/inbox');
        $page->assertOk();
        $page->assertSee('var chatPage = '.json_encode(route('whatsapp.mai.inbox')), false);
        $page->assertSee('Connected · Syncing contacts');
        $page->assertSee('Load old chats');
        $page->assertDontSee('Initial sync complete');
        $this->assertNotContains('GET /sessions/p237670000511/chats', $this->calls);
        $this->assertContains('GET /sessions/p237670000511/events?after=0', $this->calls);

        $session = MaiSession::where('user_id', $user->id)->first();
        $this->assertNotNull($session);
        $this->assertSame(0, (int) $session->history_ready);
        $peer = new \App\Mai\MaiPeer();
        $peer->mai_session_id = $session->id;
        $peer->remote_jid = '237611000222@s.whatsapp.net';
        $peer->phone_digits = '237611000222';
        $peer->saved_name = 'Ada Only';
        $peer->save();
        $this->get('/whatsapp-mai/inbox')->assertSee('Ada Only');

        $this->post('/whatsapp-mai/sync')->assertRedirect('/whatsapp-mai/inbox');
        $removed = $this->post('/whatsapp-mai/session/delete');
        $removed->assertRedirect();
        $this->assertGuest();
        $this->assertSame('UNLINKED', $session->fresh()->status);
        $this->assertContains('DELETE /sessions/p237670000511?forget=1', $this->calls);
        $this->assertContains('POST /sessions/p237670000511/sync', $this->posted());
        $this->assertSame(0, (int) $session->fresh()->history_ready);
    }

    public function test_summarize_answers_and_a_language_can_be_chosen()
    {
        $user = $this->person('Ada', '237670000611');
        $this->script(['status' => 'CONNECTED', 'phone' => '237670000611']);
        $this->actingAs($user);
        $page = $this->get('/whatsapp-mai/inbox');
        $page->assertOk()->assertSee('More languages')->assertSee('Kinyarwanda')->assertSee('saveReplyLanguage');
        $session = MaiSession::where('user_id', $user->id)->first();
        $this->assertNotNull($session);
        $contact = new WhatsAppContact();
        $contact->normalized_phone = '237611000611';
        $contact->display_phone = '+237 611 000 611';
        $contact->wa_name = 'Client';
        $contact->save();
        $chat = new WhatsAppConversation();
        $chat->contact_id = $contact->id;
        $chat->mai_session_id = $session->id;
        $chat->mode = 'HUMAN';
        $chat->status = 'OPEN';
        $chat->save();
        $message = new \App\WhatsApp\WhatsAppMessage();
        $message->conversation_id = $chat->id;
        $message->contact_id = $contact->id;
        $message->direction = 'INCOMING';
        $message->type = 'TEXT';
        $message->body = 'Please send the invoice tomorrow.';
        $message->status = 'SENT';
        $message->save();

        $plain = $this->postJson('/whatsapp-mai/inbox/'.$chat->id.'/ask', [
            'instruction' => 'Summarize this chat in a few sentences.',
        ]);
        $plain->assertOk();
        $this->assertStringContainsString('invoice', (string) $plain->json('answer'));

        $provider = new \App\Services\Assistant\Providers\NullAiProvider();
        $provider->scripted = [['content' => 'They asked for the invoice tomorrow.']];
        $this->app->instance(\App\Contracts\Ai\AiProviderInterface::class, $provider);
        $this->postJson('/whatsapp-mai/inbox/'.$chat->id.'/ask', [
            'instruction' => 'Summarize this chat in a few sentences.',
        ])->assertOk()->assertJsonPath('answer', 'They asked for the invoice tomorrow.');

        $this->postJson('/whatsapp-mai/inbox/'.$chat->id.'/language', [
            'language' => 'fr',
        ])->assertOk()->assertJsonPath('label', 'French')->assertJsonPath('enabled', true);
    }

    public function test_a_linked_reply_leaves_through_the_phone()
    {
        $user = $this->person('Nia', '250780000711');
        $this->script(['status' => 'CONNECTED', 'phone' => '250780000711']);
        $this->actingAs($user);
        $this->get('/whatsapp-mai/inbox')->assertOk();
        $session = MaiSession::where('user_id', $user->id)->first();
        $this->assertNotNull($session);
        $session->status = 'CONNECTED';
        $session->save();
        $contact = new WhatsAppContact();
        $contact->normalized_phone = '250788000111';
        $contact->display_phone = '+250 788 000 111';
        $contact->wa_name = 'Client';
        $contact->save();
        $chat = new WhatsAppConversation();
        $chat->contact_id = $contact->id;
        $chat->mai_session_id = $session->id;
        $chat->mode = 'HUMAN';
        $chat->status = 'OPEN';
        $chat->save();
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->text('media_json')->nullable();
            $table->string('sender_type', 32)->nullable();
            $table->unsignedInteger('sender_user_id')->nullable();
            $table->string('provider_message_id', 128)->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('read_at')->nullable();
        });
        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->string('first_message', 191)->nullable();
            $table->timestamp('last_outgoing_at')->nullable();
        });
        Schema::create('whatsapp_webhook_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('provider_event_id')->nullable();
            $table->timestamps();
        });

        $blocked = $this->actingAs($user)->withSession(['whatsapp_chats_only' => 1])
            ->post('/admin/whatsapp/chats/'.$chat->id.'/reply', [
                'body' => 'Hello from MAI',
                'send_token' => 'blockedtoken1',
            ]);
        $blocked->assertRedirect('https://mai.beyondtechworld.com/whatsapp-mai/inbox');

        config(['cloud.mai_customer.transport' => function ($method, $path, $body = null) {
            $this->calls[] = $method.' '.$path;

            return ['success' => true, 'id' => 'out-1'];
        }]);
        $sent = $this->actingAs($user)->withSession(['whatsapp_chats_only' => 1])
            ->post('/whatsapp-mai/inbox/'.$chat->id.'/reply', [
                'body' => 'Hello from MAI',
                'send_token' => 'sendtoken1',
            ]);
        $sent->assertOk()->assertJsonPath('ok', true);
        $this->assertContains('POST /sessions/p250780000711/send', $this->calls);
        $page = $this->actingAs($user)->get('/whatsapp-mai/inbox?chat='.$chat->id);
        $page->assertOk()->assertSee('/whatsapp-mai/inbox/'.$chat->id.'/reply', false);
    }

    public function test_a_linked_group_and_a_scheduled_post_stay_on_the_phone()
    {
        $user = $this->person('Nia', '250780000811');
        $this->script(['status' => 'CONNECTED', 'phone' => '250780000811', 'success' => true, 'id' => 'g1']);
        $this->actingAs($user);
        $this->get('/whatsapp-mai/inbox')->assertOk();
        $page = $this->get('/whatsapp-mai/inbox?pane=schedule');
        $page->assertOk();
        $page->assertSee('Schedule Post');
        $page->assertSee('/whatsapp-mai/announcements');
        $menu = $this->get('/whatsapp-mai/inbox?pane=schedules');
        $menu->assertOk();
        $menu->assertSee('Schedule a message');
        $menu->assertSee('Schedule a post');
        $menu->assertSee('Multiple schedules');
        $this->get('/whatsapp-mai/inbox?pane=schedule-message')->assertOk()->assertSee('Schedule a message');

        $sent = $this->actingAs($user)->withSession(['whatsapp_chats_only' => 1])->post('/whatsapp-mai/inbox/group', [
            'jid' => '120363000@g.us',
            'body' => 'Hello group',
            'send_token' => 'gtoken1',
        ]);
        $sent->assertOk()->assertJsonPath('ok', true);
        $this->assertContains('POST /sessions/p250780000811/send', $this->calls);

        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->string('guard_name')->default('web');
                $table->timestamps();
            });
            \Illuminate\Support\Facades\DB::table('roles')->insert([
                'id' => 5,
                'name' => 'Customer',
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        if (! Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->string('guard_name')->default('web');
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('role_has_permissions')) {
            Schema::create('role_has_permissions', function (Blueprint $table) {
                $table->unsignedInteger('permission_id');
                $table->unsignedInteger('role_id');
            });
        }
        if (! Schema::hasTable('letters')) {
            Schema::create('letters', function (Blueprint $table) {
                $table->increments('id');
                $table->string('reference')->nullable();
            });
        }
        if (! Schema::hasTable('wa_announcement_settings')) {
        Schema::create('wa_announcement_settings', function (Blueprint $table) {
            $table->increments('id');
            $table->string('company_name')->nullable();
            $table->string('default_header')->nullable();
            $table->string('serial_prefix')->nullable();
            $table->unsignedInteger('next_serial')->default(1);
            $table->unsignedTinyInteger('serial_padding')->default(4);
            $table->string('timezone')->nullable();
            $table->string('timezone_offset', 10)->nullable();
            $table->timestamps();
        });
        }
        if (! Schema::hasTable('wa_announcements')) {
        Schema::create('wa_announcements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference')->nullable();
            $table->string('subject');
            $table->string('header')->nullable();
            $table->longText('body')->nullable();
            $table->string('footer')->nullable();
            $table->unsignedInteger('category_id')->nullable();
            $table->string('status', 30)->default('draft');
            $table->string('whatsapp_status', 30)->default('draft');
            $table->boolean('send_whatsapp')->default(true);
            $table->boolean('send_sms')->default(false);
            $table->boolean('personalized')->default(false);
            $table->boolean('broadcast')->default(false);
            $table->boolean('is_scheduled')->default(false);
            $table->dateTime('scheduled_for')->nullable();
            $table->longText('schedules_json')->nullable();
            $table->longText('recipients_json')->nullable();
            $table->longText('cc_json')->nullable();
            $table->longText('send_results_json')->nullable();
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('cc_sent_count')->default(0);
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->uuid('cloned_from_id')->nullable();
            $table->unsignedInteger('mai_session_id')->nullable();
            $table->timestamps();
        });
        }

        $when = now()->addDay()->format('Y-m-d\TH:i');
        $saved = $this->actingAs($user)->post('/whatsapp-mai/announcements', [
            'subject' => 'Morning note',
            'body' => 'See you then',
            'audience' => 'people',
            'recipient_ids' => ['wa:250780000812'],
            'send_whatsapp' => '1',
            'send_mode' => 'schedule',
            'schedule_at' => $when,
        ]);
        $saved->assertRedirect(route('whatsapp.mai.inbox', ['pane' => 'scheduled']));
        $this->assertDatabaseHas('wa_announcements', [
            'subject' => 'Morning note',
            'status' => 'scheduled',
        ]);
        $this->actingAs($user)->get('/whatsapp-mai/inbox?pane=scheduled')->assertOk()->assertSee('Morning note');

        $session = MaiSession::where('worker_session_id', 'p250780000811')->first();
        $groupPost = new \App\WaAnnouncement();
        $groupPost->subject = 'Group note';
        $groupPost->body = 'Posted in the group';
        $groupPost->status = 'draft';
        $groupPost->send_whatsapp = true;
        $groupPost->mai_session_id = $session->id;
        $groupPost->recipients_json = json_encode([[
            'id' => 'group',
            'kind' => 'group',
            'group_jid' => '120363000@g.us',
            'name' => 'Family',
            'phone' => '',
        ]]);
        $groupPost->save();
        $this->calls = [];
        app(\App\Services\AnnouncementNotificationService::class)->dispatchAnnouncement($groupPost->fresh());
        $this->assertContains('POST /sessions/p250780000811/send', $this->calls);
        $waiting = \App\WaAnnouncement::where('subject', 'Morning note')->first();
        $this->actingAs($user)->post('/whatsapp-mai/announcements/'.$waiting->id.'/cancel')
            ->assertRedirect(route('whatsapp.mai.inbox', ['pane' => 'scheduled']));
        $this->assertSame('deleted', $waiting->fresh()->status);
    }

    public function test_a_personal_chat_can_switch_to_ai_without_a_company()
    {
        $user = $this->person('Faye', '250780000821');
        $this->script(['status' => 'CONNECTED', 'phone' => '250780000821']);
        $this->actingAs($user);
        $this->get('/whatsapp-mai/inbox')->assertOk();
        $session = MaiSession::where('user_id', $user->id)->first();
        $this->assertNotNull($session);
        $contact = new WhatsAppContact();
        $contact->normalized_phone = '250788000821';
        $contact->display_phone = '+250788000821';
        $contact->wa_name = 'Neighbor';
        $contact->save();
        $chat = new WhatsAppConversation();
        $chat->contact_id = $contact->id;
        $chat->mai_session_id = $session->id;
        $chat->mode = 'HUMAN';
        $chat->status = 'OPEN';
        $chat->save();
        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->unsignedInteger('cloud_tenant_id')->nullable();
            $table->unsignedInteger('assigned_user_id')->nullable();
        });
        \App\Services\Cloud\CloudTenantColumns::forget();
        Schema::create('whatsapp_conversation_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('conversation_id');
            $table->string('type', 64);
            $table->text('body')->nullable();
            $table->unsignedInteger('actor_user_id')->nullable();
            $table->timestamps();
        });
        Schema::table('whatsapp_contacts', function (Blueprint $table) {
            $table->unsignedInteger('cloud_tenant_id')->nullable();
        });
        \App\Services\Cloud\CloudTenantColumns::forget();
        \DB::table('whatsapp_contacts')->where('id', $contact->id)->update(['cloud_tenant_id' => 9]);
        config(['cloud.isolate_queries' => true]);
        $company = new \App\Cloud\CloudTenant();
        $company->setAttribute('id', 4);
        $company->exists = true;
        app(\App\Services\Cloud\CloudTenantContext::class)->set($company);
        $chat->mode = 'HUMAN';
        $chat->save();

        Schema::create('assistant_briefs', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('cloud_tenant_id')->nullable();
            $table->string('title');
            $table->text('details');
            $table->boolean('enabled')->default(1);
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });
        \DB::table('assistant_briefs')->insert([
            'title' => 'Hours',
            'details' => 'The shop opens at nine.',
            'enabled' => 1,
            'updated_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        \DB::table('whatsapp_messages')->insert([
            'conversation_id' => $chat->id,
            'contact_id' => $contact->id,
            'direction' => 'INCOMING',
            'type' => 'TEXT',
            'body' => 'When do you open?',
            'status' => 'DELIVERED',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if (! Schema::hasTable('mai_outbound_messages')) {
            Schema::create('mai_outbound_messages', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('mai_session_id')->index();
                $table->string('idempotency_key', 80);
                $table->string('to_phone', 32);
                $table->text('body');
                $table->string('status', 16)->default('pending');
                $table->string('provider_message_id', 128)->nullable();
                $table->string('last_error', 191)->nullable();
                $table->timestamps();
            });
        }
        config(['cloud.mai_customer.transport' => function ($method, $path, $body = null) {
            $this->calls[] = $method.' '.$path;

            return ['success' => true, 'id' => 'ai-1'];
        }]);
        $seen = new \stdClass();
        $seen->text = '';
        $this->app->instance(\App\Contracts\Ai\AiProviderInterface::class, new class($seen) implements \App\Contracts\Ai\AiProviderInterface {
            public $seen;

            public function __construct($seen)
            {
                $this->seen = $seen;
            }

            public function complete(array $messages, array $options = [])
            {
                if ($this->seen->text === '') {
                    $this->seen->text = isset($messages[0]['content']) ? $messages[0]['content'] : '';
                }

                return [
                    'ok' => true,
                    'content' => 'We open at nine.',
                    'json' => null,
                    'tool_calls' => null,
                    'error' => null,
                    'provider' => 'test',
                    'model' => 'test',
                    'input_tokens' => 1,
                    'output_tokens' => 1,
                    'latency_ms' => 1,
                ];
            }

            public function isConfigured()
            {
                return true;
            }

            public function name()
            {
                return 'test';
            }
        });

        $this->postJson('/whatsapp-mai/inbox/'.$chat->id.'/ai')
            ->assertOk()
            ->assertJsonPath('mode', 'AI');
        $this->assertSame('AI', \DB::table('whatsapp_conversations')->where('id', $chat->id)->value('mode'));
        $this->assertStringContainsString('The shop opens at nine.', $seen->text);
        $this->assertContains('POST /sessions/p250780000821/send', $this->calls);

        $this->postJson('/whatsapp-mai/inbox/'.$chat->id.'/human')
            ->assertOk()
            ->assertJsonPath('mode', 'HUMAN');
        $this->assertSame('HUMAN', \DB::table('whatsapp_conversations')->where('id', $chat->id)->value('mode'));
    }

    protected function person($name, $phone)
    {
        $user = new \App\User();
        $user->name = $name;
        $user->email = strtolower($name).'@example.test';
        $user->password = bcrypt('portal-secret');
        $user->phone = $phone;
        $user->role_id = 5;
        $user->is_active = 1;
        $user->save();

        return $user;
    }

    protected function script(array $state)
    {
        $this->calls = [];
        config(['cloud.whatsapp.link_transport' => function ($method, $path, $body = null) use ($state) {
            $line = $method.' '.$path;
            if (is_array($body) && ! empty($body['fresh'])) {
                $line .= ' fresh';
            }
            $this->calls[] = $line;

            return $state;
        }]);
    }

    protected function posted()
    {
        $posts = [];
        foreach ($this->calls as $call) {
            if (strpos($call, 'POST ') === 0) {
                $posts[] = $call;
            }
        }

        return $posts;
    }

    protected function pngSize($path)
    {
        $raw = file_get_contents($path);
        $this->assertNotFalse($raw);
        $this->assertSame('PNG', substr($raw, 1, 3));

        return [unpack('N', substr($raw, 16, 4))[1], unpack('N', substr($raw, 20, 4))[1]];
    }
}
