<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthLogoutTest extends TestCase
{
    public function test_sign_out_on_mai_ends_the_login_and_opens_a_new_session()
    {
        $user = new User();
        $user->id = 41;
        $user->role_id = 5;
        $user->is_active = 1;
        $this->actingAs($user);
        $previous = session()->getId();
        session(['signed_in_marker' => 'yes']);

        $response = $this->get('http://mai.beyondtechworld.com/logout');

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertTrue($location === 'http://mai.beyondtechworld.com' || $location === 'http://mai.beyondtechworld.com/');
        $this->assertStringNotContainsString('whatsapp/chats', $location);
        $this->assertStringNotContainsString('/whatsapp-mai', $location);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertGuest();
        $this->assertNull(session('signed_in_marker'));
        $this->assertNotSame($previous, session()->getId());

        $expired = false;
        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getName() === 'beyond_enterprise_session' && $cookie->getExpiresTime() > 0 && $cookie->getExpiresTime() < time()) {
                $expired = true;
            }
        }
        $this->assertTrue($expired);
    }

    public function test_sign_out_on_the_main_site_still_leaves_the_portal()
    {
        $user = new User();
        $user->id = 42;
        $user->role_id = 1;
        $user->is_active = 1;
        $this->actingAs($user);

        $this->get('/logout')->assertRedirect(route('beyond.home'));
        $this->assertGuest();
    }

    public function test_a_remember_cookie_cannot_sign_mai_back_in()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('phone')->nullable();
            $table->integer('role_id')->default(5);
            $table->boolean('is_active')->default(1);
            $table->rememberToken();
            $table->timestamps();
        });
        $user = User::create([
            'name' => 'Ada',
            'email' => 'ada-remember@demo.test',
            'password' => Hash::make('keep-me'),
            'phone' => '237670009911',
            'role_id' => 5,
            'is_active' => 1,
        ]);
        $user->setRememberToken('remember-token-value-fixed-60-characters-long-pad-0001');
        $user->save();

        $guard = Auth::guard('web');
        $name = $guard->getRecallerName();
        $value = $user->id.'|'.$user->getRememberToken().'|'.$user->getAuthPassword();
        $encrypted = app('encrypter')->encrypt(
            CookieValuePrefix::create($name, app('encrypter')->getKey()).$value,
            false
        );

        $page = $this->call('GET', 'http://mai.beyondtechworld.com/', [], [$name => $encrypted]);
        $page->assertOk()->assertSee('How it works')->assertDontSee('Sign in with your phone number');
        $this->assertGuest();
        $this->assertSame('', (string) $user->fresh()->getRememberToken());
    }
}
