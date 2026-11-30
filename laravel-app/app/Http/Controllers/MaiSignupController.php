<?php

namespace App\Http\Controllers;

use App\Services\Cloud\CloudOnboardingService;
use App\Services\Cloud\CloudPortalService;
use App\Services\Cloud\CloudSignupOtp;
use App\Services\Mai\MaiBusinessLine;
use App\Services\WhatsApp\WhatsAppChatAccess;
use App\Support\CountryDialCodes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Whats MAI signup and password sign-in.
 * These accounts open Whats MAI and Announcements only.
 */
class MaiSignupController extends Controller
{
    public function token()
    {
        return response()
            ->json(['csrf' => csrf_token()])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function show(Request $request)
    {
        return response()
            ->view('cloud.portal.mai_signup', [
                'countries' => CountryDialCodes::picker(),
                'start' => $request->filled('signup') ? 'phone' : 'choose',
                'lengths' => CountryDialCodes::bounds(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function code(Request $request)
    {
        $phone = $this->phone($request);
        if (! preg_match('/^[1-9][0-9]{7,14}$/', $phone)) {
            return $this->fail('Enter the full phone number.');
        }
        $channel = 'whatsapp';
        if (MaiBusinessLine::is($phone)) {
            return $this->fail('Use your personal WhatsApp number.');
        }
        $existing = app(CloudOnboardingService::class)->accountForPhone($phone);
        if ($this->protectedAccount($existing)) {
            return $this->fail('This number uses the Beyond sign-in.');
        }
        if ((string) $request->input('purpose') === 'reset' && ! $existing) {
            return response()->json(['message' => 'This number is not signed up yet.', 'signup' => true], 422);
        }
        try {
            $code = app(CloudSignupOtp::class)->sendPin($phone, $channel);
        } catch (\Exception $e) {
            return $this->fail($e->getMessage());
        }
        $body = ['sent' => true, 'channel' => $channel, 'exists' => (bool) $existing];
        if ($existing && ! $this->maiPerson($existing)) {
            $body['beyond'] = true;
        }
        if (app()->environment('testing')) {
            $body['testing_code'] = $code;
        }

        return response()->json($body);
    }

    public function verify(Request $request)
    {
        $phone = $this->phone($request);
        try {
            $phone = app(CloudSignupOtp::class)->verify($phone, $request->input('code'));
        } catch (\Exception $e) {
            return $this->fail($e->getMessage());
        }

        return response()->json(['verified' => true, 'phone' => $phone]);
    }

    public function account(Request $request)
    {
        $phone = $this->phone($request);
        if (! app(CloudSignupOtp::class)->matches($phone)) {
            return $this->fail('Confirm the code sent to this phone first.');
        }
        if (MaiBusinessLine::is($phone)) {
            return $this->fail('Use your personal WhatsApp number.');
        }
        $existing = app(CloudOnboardingService::class)->accountForPhone($phone);
        if ($this->protectedAccount($existing)) {
            return $this->fail('This number already belongs to a Beyond account.');
        }
        if ($existing && ! $this->maiPerson($existing)) {
            return $this->openBeyond($request, $existing);
        }
        $data = $request->validate([
            'password' => 'required|string|max:191|confirmed',
            'full_name' => 'required|string|max:120',
        ]);
        $name = trim($data['full_name']);
        $user = $existing ?: app(CloudOnboardingService::class)->ensurePerson($phone, $name);
        if (! $this->maiPerson($user)) {
            return $this->fail('This number already belongs to a Beyond account.');
        }
        $user->name = $name;
        $user->phone = $phone;
        $user->password = Hash::make($data['password']);
        if ($user->company_name === null || $user->company_name === '' || $user->company_name === 'Whats MAI') {
            $user->company_name = $name;
        }
        $user->save();
        $this->enter($request, $user);

        return response()->json(['ready' => true, 'csrf' => csrf_token()]);
    }

    /**
     * An existing Beyond role opens Whats MAI without becoming a MAI-only account.
     */
    public function keep(Request $request)
    {
        $phone = $this->phone($request);
        if (! app(CloudSignupOtp::class)->matches($phone)) {
            return $this->fail('Confirm the code sent to this phone first.');
        }
        $user = app(CloudOnboardingService::class)->accountForPhone($phone);
        if (! $user || $this->maiPerson($user)) {
            return $this->fail('Create a Whats MAI password for this number.');
        }
        if ($this->protectedAccount($user)) {
            return $this->fail('Use your personal WhatsApp number.');
        }

        return $this->openBeyond($request, $user);
    }

    public function login(Request $request)
    {
        $phone = $this->phone($request);
        $password = (string) $request->input('password');
        $user = app(CloudOnboardingService::class)->accountForPhone($phone);
        if (! $user) {
            return response()->json(['message' => 'This number is not signed up yet.', 'signup' => true], 422);
        }
        if ($password === '' || ! Hash::check($password, (string) $user->password)) {
            return $this->fail('That phone and password do not match.');
        }
        if ($this->protectedAccount($user)) {
            return $this->fail('This number uses the Beyond sign-in.');
        }
        $this->enter($request, $user, ! $this->maiPerson($user));
        $kind = app(\App\Services\Mai\MaiEntry::class)->kind($user->fresh() ?: $user);

        return response()->json([
            'redirect' => ($kind === 'inbox' || $kind === 'reconnect')
                ? route('whatsapp.mai.inbox')
                : route('whatsapp.mai.home'),
        ]);
    }

    public function reset(Request $request)
    {
        $phone = $this->phone($request);
        if (! app(CloudSignupOtp::class)->matches($phone)) {
            return $this->fail('Confirm the code sent to this phone first.');
        }
        $data = $request->validate([
            'password' => 'required|string|max:191|confirmed',
        ]);
        $user = app(CloudOnboardingService::class)->accountForPhone($phone);
        if (! $user) {
            return response()->json(['message' => 'This number is not signed up yet.', 'signup' => true], 422);
        }
        if ($this->protectedAccount($user)) {
            return $this->fail('This number uses the Beyond sign-in.');
        }
        $user->password = Hash::make($data['password']);
        $user->save();
        $this->enter($request, $user, ! $this->maiPerson($user));
        $kind = app(\App\Services\Mai\MaiEntry::class)->kind($user->fresh() ?: $user);

        return response()->json([
            'redirect' => ($kind === 'inbox' || $kind === 'reconnect')
                ? route('whatsapp.mai.inbox')
                : route('whatsapp.mai.home'),
        ]);
    }

    protected function openBeyond(Request $request, $user)
    {
        $this->enter($request, $user, true);

        return response()->json(['ready' => true, 'kept' => true, 'csrf' => csrf_token()]);
    }

    protected function enter(Request $request, $user, $keepRole = false)
    {
        Auth::login($user);
        $request->session()->regenerate();
        if ($keepRole) {
            return;
        }
        $access = app(WhatsAppChatAccess::class);
        $access->grant($user->fresh() ?: $user);
        $access->rememberSession();
    }

    /**
     * The business WhatsApp line stays on the staff inbox.
     * Any other Beyond role can open Whats MAI on that same number and keep the role.
     */
    protected function protectedAccount($user)
    {
        if (! $user) {
            return false;
        }

        return MaiBusinessLine::is($user->phone);
    }

    protected function maiPerson($user)
    {
        if (! $user) {
            return false;
        }
        if (in_array((int) $user->role_id, [1, 2], true) || MaiBusinessLine::is($user->phone)) {
            return false;
        }
        if (app(WhatsAppChatAccess::class)->holds($user)) {
            return true;
        }
        $email = strtolower((string) $user->email);
        $suffix = '@clients.mbole.invalid';
        if ($email === '' || strlen($email) < strlen($suffix) || substr($email, -strlen($suffix)) !== $suffix) {
            return false;
        }
        if (! Schema::hasTable('cloud_tenant_memberships')) {
            return true;
        }

        return ! app(CloudPortalService::class)->membershipFor($user);
    }

    protected function phone(Request $request)
    {
        return CountryDialCodes::whatsappDigits($request->input('phone'), $request->input('dial'));
    }

    protected function fail($message)
    {
        return response()->json(['message' => $message], 422);
    }
}
