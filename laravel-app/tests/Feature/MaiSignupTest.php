<?php

namespace Tests\Feature;

use App\Support\MemorableOtp;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MaiSignupTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\ThrottleRequests::class,
        ]);
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('username')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('phone')->nullable();
            $table->string('company_name')->nullable();
            $table->integer('role_id')->default(5);
            $table->boolean('is_active')->default(1);
            $table->boolean('is_deleted')->default(0);
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'Admin', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'Owner', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()],
        ]);
        Schema::create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedInteger('permission_id');
            $table->unsignedInteger('role_id');
        });
        Schema::create('cloud_tenant_memberships', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('status')->nullable();
            $table->boolean('is_owner')->default(0);
            $table->timestamps();
        });
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedInteger('role_id');
            $table->string('model_type');
            $table->unsignedInteger('model_id');
        });
    }

    public function test_the_signup_code_is_a_repeated_pair()
    {
        for ($i = 0; $i < 20; $i++) {
            $pin = MemorableOtp::pin();
            $this->assertSame(4, strlen($pin));
            $this->assertSame(substr($pin, 0, 2), substr($pin, 2, 2));
            $this->assertNotSame($pin[0], $pin[1]);
        }
        $this->assertSame('47 47', MemorableOtp::display('4747'));
    }

    public function test_a_new_person_signs_up_for_mai_only_and_can_sign_in()
    {
        $page = $this->get('/whatsapp-mai');
        $page->assertOk();
        $page->assertSee('phone-row', false);
        $page->assertSee('WhatsApp');
        $page->assertDontSee('SMS');
        $page->assertDontSee('How should we send the code?');
        $page->assertSee('There are no extra rules.');
        $page->assertDontSee('Linked devices');
        $page->assertSee('Search a country');
        $page->assertSee('install-mini', false);
        $page->assertSee('json.csrf');
        $page->assertDontSee('at least one digit');

        $sent = $this->postJson('/whatsapp-mai/signup/code', [
            'phone' => '670000903',
            'dial' => '237',
            'channel' => 'whatsapp',
        ]);
        $sent->assertOk();
        $this->assertSame(4, strlen($sent->json('testing_code')));
        $sms = $this->postJson('/whatsapp-mai/signup/code', [
            'phone' => '670000904',
            'dial' => '237',
            'channel' => 'sms',
        ]);
        $sms->assertOk()->assertJsonPath('channel', 'whatsapp');
        $this->assertSame(4, strlen($sms->json('testing_code')));

        $this->postJson('/whatsapp-mai/signup/verify', [
            'phone' => '670000903',
            'dial' => '237',
            'code' => '0000',
        ])->assertStatus(422);
        $this->postJson('/whatsapp-mai/signup/verify', [
            'phone' => '670000903',
            'dial' => '237',
            'code' => $sent->json('testing_code'),
        ])->assertOk();
        $created = $this->postJson('/whatsapp-mai/signup/account', [
            'phone' => '670000903',
            'dial' => '237',
            'password' => 'a',
            'password_confirmation' => 'a',
            'full_name' => 'Amina Ndi',
        ]);
        $created->assertOk()->assertJsonPath('ready', true);
        $this->assertNotEmpty($created->json('csrf'));

        $user = User::where('phone', '237670000903')->first();
        $this->assertNotNull($user);
        $this->assertSame('Amina Ndi', $user->name);
        $this->assertTrue(Hash::check('a', $user->password));
        $role = DB::table('roles')->where('id', $user->role_id)->value('name');
        $this->assertSame('WhatsApp Chats', $role);
        $this->assertSame(1, session('whatsapp_chats_only'));

        auth()->logout();
        $signed = $this->postJson('/whatsapp-mai/login', [
            'phone' => '670000903',
            'dial' => '237',
            'password' => 'a',
        ]);
        $signed->assertOk()->assertJsonPath('redirect', route('whatsapp.mai.home'));
        $this->assertAuthenticated();
        $remembered = false;
        foreach ($signed->headers->getCookies() as $cookie) {
            if (strpos($cookie->getName(), 'remember_web_') === 0 && $cookie->getExpiresTime() > time() + (60 * 60 * 24 * 20)) {
                $remembered = true;
            }
        }
        $this->assertTrue($remembered);
    }

    public function test_an_admin_can_open_mai_without_losing_the_role()
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-mai@demo.test',
            'password' => Hash::make('keep-me'),
            'phone' => '237670000901',
            'role_id' => 1,
            'is_active' => 1,
        ]);
        $sent = $this->postJson('/whatsapp-mai/signup/code', [
            'phone' => '670000901',
            'dial' => '237',
            'channel' => 'whatsapp',
        ]);
        $sent->assertOk()->assertJsonPath('exists', true);
        $this->assertSame(4, strlen($sent->json('testing_code')));
        $admin = $admin->fresh();
        $this->assertSame(1, (int) $admin->role_id);
        $this->assertTrue(Hash::check('keep-me', $admin->password));
        $this->postJson('/whatsapp-mai/login', [
            'phone' => '670000901',
            'dial' => '237',
            'password' => 'keep-me',
        ])->assertOk();
        $this->assertAuthenticated();
        $this->assertSame(1, (int) $admin->fresh()->role_id);
        $this->assertTrue(Hash::check('keep-me', $admin->fresh()->password));
        $this->assertNull(session('whatsapp_chats_only'));
    }

    public function test_an_owner_keeps_the_beyond_role_when_opening_mai()
    {
        $this->get('/whatsapp-mai')->assertOk()->assertSee('/whatsapp-mai/signup/keep', false)->assertSee('Your Beyond role stays.');
        $owner = User::create([
            'name' => 'Nasrah',
            'email' => 'owner-mai@demo.test',
            'password' => Hash::make('beyond-pass'),
            'phone' => '250782024793',
            'role_id' => 2,
            'is_active' => 1,
        ]);
        $sent = $this->postJson('/whatsapp-mai/signup/code', [
            'phone' => '782024793',
            'dial' => '250',
        ]);
        $sent->assertOk()->assertJsonPath('exists', true)->assertJsonPath('beyond', true);
        $this->postJson('/whatsapp-mai/signup/verify', [
            'phone' => '782024793',
            'dial' => '250',
            'code' => $sent->json('testing_code'),
        ])->assertOk();
        $kept = $this->postJson('/whatsapp-mai/signup/keep', [
            'phone' => '782024793',
            'dial' => '250',
        ]);
        $kept->assertOk()->assertJsonPath('kept', true);
        $this->assertNotEmpty($kept->json('csrf'));
        $this->assertAuthenticated();
        $fresh = $owner->fresh();
        $this->assertSame('Nasrah', $fresh->name);
        $this->assertSame(2, (int) $fresh->role_id);
        $this->assertTrue(Hash::check('beyond-pass', $fresh->password));
        $this->assertNull(session('whatsapp_chats_only'));
    }

    public function test_an_existing_beyond_number_receives_whatsapp_without_losing_its_role()
    {
        $user = User::create([
            'name' => 'Manager',
            'email' => 'manager-mai@demo.test',
            'password' => Hash::make('keep-me'),
            'phone' => '237670778788',
            'role_id' => 19,
            'is_active' => 1,
        ]);
        DB::table('cloud_tenant_memberships')->insert([
            'user_id' => $user->id,
            'status' => 'ACTIVE',
            'is_owner' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sent = $this->postJson('/whatsapp-mai/signup/code', [
            'phone' => '670778788',
            'dial' => '237',
            'channel' => 'sms',
        ]);
        $sent->assertOk()->assertJsonPath('channel', 'whatsapp')->assertJsonPath('exists', true);

        $verified = $this->postJson('/whatsapp-mai/signup/verify', [
            'phone' => '670778788',
            'dial' => '237',
            'code' => $sent->json('testing_code'),
        ]);
        $verified->assertOk()->assertJsonPath('verified', true);
        $this->assertArrayNotHasKey('redirect', $verified->json());

        $this->assertGuest();
        $fresh = $user->fresh();
        $this->assertSame(19, (int) $fresh->role_id);
        $this->assertTrue(Hash::check('keep-me', $fresh->password));
        $this->assertNull(session('whatsapp_chats_only'));
    }

    public function test_sign_in_offers_signup_and_a_forgotten_password_can_be_reset()
    {
        $page = $this->get('/whatsapp-mai');
        $page->assertOk()->assertSee('id="step-choose"', false)->assertSee('Forgot password')->assertSee('function shapePhone');
        $page->assertSee('X-XSRF-TOKEN', false)->assertSee('/whatsapp-mai/csrf', false);
        $pair = app('router')->getRoutes()->getByName('whatsapp.mai.begin.pair');
        $this->assertNotNull($pair);
        $this->assertNotContains('throttle:6,1', $pair->gatherMiddleware());
        $this->getJson('/whatsapp-mai/csrf')->assertOk()->assertJsonStructure(['csrf']);

        $this->postJson('/whatsapp-mai/login', [
            'phone' => '670000999',
            'dial' => '237',
            'password' => 'missing',
        ])->assertStatus(422)->assertJsonPath('signup', true);

        $user = User::create([
            'name' => 'Ada',
            'email' => 'ada-mai@demo.test',
            'password' => Hash::make('old-pass'),
            'phone' => '237670000905',
            'role_id' => 5,
            'is_active' => 1,
        ]);
        $missing = $this->postJson('/whatsapp-mai/signup/code', [
            'phone' => '670000998',
            'dial' => '237',
            'purpose' => 'reset',
        ]);
        $missing->assertStatus(422)->assertJsonPath('message', 'This account does not exist.');
        $this->assertArrayNotHasKey('testing_code', $missing->json());
        $this->assertArrayNotHasKey('signup', $missing->json());

        $sent = $this->postJson('/whatsapp-mai/signup/code', [
            'phone' => '670000905',
            'dial' => '237',
            'purpose' => 'reset',
        ]);
        $sent->assertOk();
        $this->assertSame(4, strlen($sent->json('testing_code')));
        $this->postJson('/whatsapp-mai/password/reset', [
            'phone' => '670000905',
            'dial' => '237',
            'password' => 'new-pass',
            'password_confirmation' => 'new-pass',
        ])->assertStatus(422);

        $this->postJson('/whatsapp-mai/signup/verify', [
            'phone' => '670000905',
            'dial' => '237',
            'code' => $sent->json('testing_code'),
        ])->assertOk();
        auth()->logout();
        $this->postJson('/whatsapp-mai/password/reset', [
            'phone' => '670000905',
            'dial' => '237',
            'password' => 'new-pass',
            'password_confirmation' => 'new-pass',
        ])->assertOk()->assertJsonPath('redirect', route('whatsapp.mai.home'));
        $this->assertTrue(Hash::check('new-pass', $user->fresh()->password));
        $this->assertSame(5, (int) $user->fresh()->role_id);
    }
}
