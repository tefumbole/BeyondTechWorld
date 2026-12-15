<?php

namespace Tests\Feature;

use App\Support\PayoutStepUp;
use App\Support\StaffLoginOtp;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PayoutStepUpTest extends TestCase
{
    public function test_a_withdrawal_code_works_once()
    {
        $request = Request::create('/admin/payout/direct', 'POST', ['payout_code' => '474782']);
        $request->setLaravelSession($this->app['session.store']);
        $request->session()->put(PayoutStepUp::KEY, [
            'hash' => hash('sha256', '474782'),
            'until' => time() + 60,
            'sent' => time(),
        ]);

        $this->assertTrue(PayoutStepUp::passes($request));
        $this->assertFalse(PayoutStepUp::passes($request));
    }

    public function test_a_login_code_is_not_enough_to_send_money()
    {
        $request = Request::create('/admin/payout/pay', 'POST', ['payout_code' => '']);
        $request->setLaravelSession($this->app['session.store']);

        $this->assertFalse(PayoutStepUp::passes($request));
    }

    public function test_a_code_kept_for_the_user_works_when_the_page_session_missed_it()
    {
        $user = new User();
        $user->id = 41;
        Auth::setUser($user);
        Cache::put('payout-otp-user:41', [
            'hash' => hash('sha256', '474782'),
            'until' => time() + 60,
            'sent' => time(),
        ], 60);
        $request = Request::create('/admin/payout/pay', 'POST', ['payout_code' => '47 47 82']);
        $request->setLaravelSession($this->app['session.store']);

        $this->assertTrue(PayoutStepUp::passes($request));
        $this->assertFalse(PayoutStepUp::passes($request));
        $this->assertNull(Cache::get('payout-otp-user:41'));
    }

    public function test_an_expired_withdrawal_code_is_refused()
    {
        $request = Request::create('/admin/payout/pay', 'POST', ['payout_code' => '474782']);
        $request->setLaravelSession($this->app['session.store']);
        $request->session()->put(PayoutStepUp::KEY, [
            'hash' => hash('sha256', '474782'),
            'until' => time() - 5,
            'sent' => time() - 200,
        ]);

        $this->assertFalse(PayoutStepUp::passes($request));
    }

    public function test_admin_and_owner_always_need_a_login_code()
    {
        $admin = (object) ['id' => 1];
        $owner = (object) ['id' => 2];
        $shop = (object) ['id' => 5];

        $this->assertTrue(StaffLoginOtp::required($admin));
        $this->assertTrue(StaffLoginOtp::required($owner));
        $this->assertFalse(StaffLoginOtp::required($shop));
        $this->assertFalse(StaffLoginOtp::required(null));
    }
}
