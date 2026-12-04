<?php

namespace Tests\Feature;

use App\Support\PayoutStepUp;
use App\Support\StaffLoginOtp;
use Illuminate\Http\Request;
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
