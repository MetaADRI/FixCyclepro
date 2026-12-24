<?php

namespace App\Http\Controllers\Web\Provider;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Merchant;
use App\Services\Auth\AccountRoleGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const OTP_TTL_MINUTES = 10;
    private const OTP_MAX_ATTEMPTS = 5;
    private const OTP_RESEND_COOLDOWN_SECONDS = 60;
    private const LOGIN_MAX_ATTEMPTS = 5;
    private const LOGIN_DECAY_SECONDS = 900;

    public function showLogin()
    {
        if (Auth::guard('provider')->check()) {
            return redirect()->route('provider.dashboard');
        }
        return view('web.provider.auth.login');
    }

    public function showRegister()
    {
        if (Auth::guard('provider')->check()) {
            return redirect()->route('provider.dashboard');
        }
        return view('web.provider.auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:191'],
            'last_name' => ['nullable', 'string', 'max:191'],
            'provider_type' => ['nullable', 'string', 'in:individual,business'],
            'provider_business_name' => ['nullable', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'max:191', 'confirmed'],
            'provider_credentials_file' => ['nullable', 'file', 'max:10240'],
            'provider_credentials_notes' => ['nullable', 'string', 'max:1000'],
            'terms' => ['accepted'],
        ]);

        $merchant = $this->registrationMerchant();
        if (!$merchant) {
            throw ValidationException::withMessages([
                'email' => 'Provider registration is not available right now. Please contact support.',
            ]);
        }

        $email = Str::lower(trim($data['email']));
        $phone = $this->normalizePhone($data['phone']);
        $phoneVariants = AccountRoleGuard::phoneVariants($data['phone']);

        $roleErrors = [];
        if (AccountRoleGuard::hasOtherRoleAccount($email, 'customer', [$merchant->id])) {
            $roleErrors['email'] = 'This email address is registered as a customer account. Please use customer sign in instead.';
        }
        if (AccountRoleGuard::hasOtherRoleAccount($data['phone'], 'customer', [$merchant->id])) {
            $roleErrors['phone'] = 'This phone number is registered as a customer account. Please use customer sign in instead.';
        }
        if ($roleErrors) {
            throw ValidationException::withMessages($roleErrors);
        }

        $duplicate = Driver::query()
            ->where('merchant_id', $merchant->id)
            ->whereNull('driver_delete')
            ->where(function ($query) use ($email, $phoneVariants) {
                $query->whereRaw('lower(email) = ?', [$email])
                    ->orWhereIn('phoneNumber', $phoneVariants);
            })
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'email' => 'An account with those details already exists. Try signing in instead.',
            ]);
        }

        $driver = new Driver();
        $driver->merchant_id = $merchant->id;
        $driver->first_name = $data['first_name'];
        $driver->last_name = $data['last_name'] ?? null;
        if (Schema::hasColumn('drivers', 'fullName')) {
            $driver->fullName = trim($data['first_name'] . ' ' . ($data['last_name'] ?? ''));
        }
        $driver->email = $email;
        $driver->phoneNumber = $phone;
        $driver->password = Hash::make($data['password']);
        $driver->driver_admin_status = 1;
        $driver->driver_delete = null;
        if (Schema::hasColumn('drivers', 'driver_verify_status')) {
            $driver->driver_verify_status = 1;
        }
        if (Schema::hasColumn('drivers', 'signupFrom')) {
            $driver->signupFrom = 1;
        }
        if (Schema::hasColumn('drivers', 'signupStep')) {
            $driver->signupStep = 1;
        }
        if (Schema::hasColumn('drivers', 'provider_onboarding_status')) {
            $driver->provider_onboarding_status = 'draft';
        }
        if (Schema::hasColumn('drivers', 'provider_profile_completeness')) {
            $driver->provider_profile_completeness = 0;
        }
        if (Schema::hasColumn('drivers', 'provider_can_receive_requests')) {
            $driver->provider_can_receive_requests = false;
        }
        if (Schema::hasColumn('drivers', 'country_area_id') && $merchant->country_area_id) {
            $driver->country_area_id = $merchant->country_area_id;
        }
        if (Schema::hasColumn('drivers', 'provider_type')) {
            $driver->provider_type = $data['provider_type'] ?? 'individual';
        }
        if (Schema::hasColumn('drivers', 'provider_business_name')) {
            $driver->provider_business_name = $data['provider_business_name'] ?? null;
        }
        if (Schema::hasColumn('drivers', 'provider_credentials_notes')) {
            $driver->provider_credentials_notes = $data['provider_credentials_notes'] ?? null;
        }
        if ($request->hasFile('provider_credentials_file') && Schema::hasColumn('drivers', 'provider_credentials_file')) {
            $path = $request->file('provider_credentials_file')->store('provider_credentials/' . $merchant->id, 'public');
            $driver->provider_credentials_file = $path;
            if (Schema::hasColumn('drivers', 'provider_credentials_status')) {
                $driver->provider_credentials_status = 'pending_review';
            }
        } elseif (Schema::hasColumn('drivers', 'provider_credentials_status')) {
            $driver->provider_credentials_status = 'none';
        }
        $driver->save();

        Auth::guard('provider')->login($driver, false);
        $request->session()->regenerate();

        return redirect()
            ->route('provider.onboarding.index')
            ->with('status', 'Provider account created. Complete your onboarding to start receiving requests.');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string', 'max:191'],
        ]);

        $accountKey = $this->accountThrottleKey($data['login']);
        $ipKey = $this->ipThrottleKey($request, $data['login']);
        $this->ensureLoginNotRateLimited($accountKey, $ipKey);

        $driver = $this->findDriver($data['login']);

        if (!$driver) {
            RateLimiter::hit($accountKey, self::LOGIN_DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::LOGIN_DECAY_SECONDS);
            if (AccountRoleGuard::hasOtherRoleAccount($data['login'], 'customer')) {
                throw ValidationException::withMessages([
                    'login' => 'This account is registered as a customer account. Please use customer sign in instead.',
                ]);
            }
            $this->throwGenericLoginError();
        }

        if (!$this->driverAllowed($driver) || !Hash::check($data['password'], (string) $driver->password)) {
            RateLimiter::hit($accountKey, self::LOGIN_DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::LOGIN_DECAY_SECONDS);
            $this->throwGenericLoginError();
        }

        if (AccountRoleGuard::hasOtherRoleAccount((string) $driver->email, 'customer')
            || ($driver->phoneNumber && AccountRoleGuard::hasOtherRoleAccount((string) $driver->phoneNumber, 'customer'))) {
            RateLimiter::hit($accountKey, self::LOGIN_DECAY_SECONDS);
            throw ValidationException::withMessages([
                'login' => 'This account is registered as a customer account. Please use customer sign in instead.',
            ]);
        }

        RateLimiter::clear($accountKey);
        RateLimiter::clear($ipKey);
        Auth::guard('provider')->login($driver, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('provider.dashboard'));
    }

    public function showOtpLogin()
    {
        if (Auth::guard('provider')->check()) {
            return redirect()->route('provider.dashboard');
        }
        return view('web.provider.auth.otp-login');
    }

    public function sendOtp(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $phone = $this->normalizePhone($data['phone']);
        $accountKey = $this->accountThrottleKey($phone);
        $ipKey = $this->ipThrottleKey($request, $phone);
        $this->ensureLoginNotRateLimited($accountKey, $ipKey);

        if (AccountRoleGuard::hasOtherRoleAccount($phone, 'customer')) {
            RateLimiter::hit($accountKey, self::LOGIN_DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::LOGIN_DECAY_SECONDS);
            throw ValidationException::withMessages(['phone' => 'This phone number is registered as a customer account. Please use customer sign in instead.']);
        }

        $driver = $this->findDriver($phone);
        if (!$driver || !$this->driverAllowed($driver)) {
            RateLimiter::hit($accountKey, self::LOGIN_DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::LOGIN_DECAY_SECONDS);
            throw ValidationException::withMessages(['phone' => 'Unable to send OTP. Please check your details and try again.']);
        }

        $cooldownKey = $this->otpCooldownKey($driver, $phone);
        if (Cache::has($cooldownKey)) {
            throw ValidationException::withMessages(['phone' => 'Please wait before requesting another OTP.']);
        }

        $otp = (string) random_int(100000, 999999);
        $otpRecordKey = $this->otpRecordKey($driver, $phone);
        Cache::put($otpRecordKey, [
            'hash' => Hash::make($otp),
            'phone' => $phone,
            'driver_id' => $driver->id,
            'merchant_id' => $driver->merchant_id,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES)->timestamp,
        ], now()->addMinutes(self::OTP_TTL_MINUTES));

        Cache::put($cooldownKey, true, now()->addSeconds(self::OTP_RESEND_COOLDOWN_SECONDS));

        // Reuse existing OTP delivery infrastructure where configured; never expose OTP in response.
        $this->dispatchOtp($driver, $phone, $otp);

        session(['provider_otp_phone' => $phone]);
        return back()->with('status', 'If the account is eligible, an OTP has been sent.');
    }

    public function loginOtp(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'otp' => ['required', 'string', 'max:10'],
        ]);
        $phone = $this->normalizePhone($data['phone']);
        $accountKey = $this->accountThrottleKey($phone);
        $ipKey = $this->ipThrottleKey($request, $phone);
        $this->ensureLoginNotRateLimited($accountKey, $ipKey);

        if (AccountRoleGuard::hasOtherRoleAccount($phone, 'customer')) {
            RateLimiter::hit($accountKey, self::LOGIN_DECAY_SECONDS);
            $this->throwGenericOtpError();
        }

        $driver = $this->findDriver($phone);
        if (!$driver || !$this->driverAllowed($driver)) {
            RateLimiter::hit($accountKey, self::LOGIN_DECAY_SECONDS);
            $this->throwGenericOtpError();
        }

        $recordKey = $this->otpRecordKey($driver, $phone);
        $record = Cache::get($recordKey);
        if (!$record || ($record['phone'] ?? null) !== $phone || (int) ($record['driver_id'] ?? 0) !== (int) $driver->id) {
            RateLimiter::hit($accountKey, self::LOGIN_DECAY_SECONDS);
            $this->throwGenericOtpError();
        }

        if (($record['expires_at'] ?? 0) < now()->timestamp) {
            Cache::forget($recordKey);
            RateLimiter::hit($accountKey, self::LOGIN_DECAY_SECONDS);
            $this->throwGenericOtpError();
        }

        if (($record['attempts'] ?? 0) >= self::OTP_MAX_ATTEMPTS) {
            Cache::forget($recordKey);
            RateLimiter::hit($accountKey, self::LOGIN_DECAY_SECONDS);
            $this->throwGenericOtpError();
        }

        $valid = Hash::check($data['otp'], $record['hash']);
        if (!$valid && app()->environment(['local', 'testing'])) {
            // Default OTP only in local/testing for dev convenience.
            $valid = hash_equals('082025', (string) $data['otp']);
        }

        if (!$valid) {
            $record['attempts'] = ((int) $record['attempts']) + 1;
            $ttl = max(1, ($record['expires_at'] - now()->timestamp));
            if ($record['attempts'] >= self::OTP_MAX_ATTEMPTS) {
                Cache::forget($recordKey);
            } else {
                Cache::put($recordKey, $record, now()->addSeconds($ttl));
            }
            RateLimiter::hit($accountKey, self::LOGIN_DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::LOGIN_DECAY_SECONDS);
            $this->throwGenericOtpError();
        }

        Cache::forget($recordKey);
        Cache::forget($this->otpCooldownKey($driver, $phone));
        RateLimiter::clear($accountKey);
        RateLimiter::clear($ipKey);
        session()->forget(['provider_otp_phone', 'provider_otp_expected']);

        Auth::guard('provider')->login($driver, false);
        $request->session()->regenerate();
        return redirect()->intended(route('provider.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('provider')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('provider.login');
    }

    private function dispatchOtp(Driver $driver, string $phone, string $otp): void
    {
        try {
            $merchantId = $driver->merchant_id;
            $otpRequest = Request::create('/api/driver/otp', 'POST', [
                'merchant_id' => $merchantId,
                'type' => 2,
                'for' => 'PHONE',
                'user_name' => $phone,
            ]);
            $otpRequest->headers->set('Accept', 'application/json');
            app()->instance('request', $otpRequest);
            app(\App\Http\Controllers\Api\DriverController::class)->Otp($otpRequest);
        } catch (\Throwable $e) {
            // Do not leak delivery internals. For local/testing we still allow default OTP.
        } finally {
            app()->instance('request', request());
        }
    }

    private function findDriver(string $login): ?Driver
    {
        $login = trim($login);
        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return Driver::query()
                ->whereNull('driver_delete')
                ->whereRaw('lower(email) = ?', [Str::lower($login)])
                ->first();
        }

        return Driver::query()
            ->whereNull('driver_delete')
            ->whereIn('phoneNumber', AccountRoleGuard::phoneVariants($login))
            ->first();
    }

    private function registrationMerchant(): ?Merchant
    {
        $merchantId = config('web.merchant_id');
        if ($merchantId) {
            $merchant = Merchant::find($merchantId);
            if ($merchant) {
                return $merchant;
            }
        }
        return Merchant::query()->orderBy('id')->first();
    }

    private function driverAllowed(Driver $driver): bool
    {
        return (int) $driver->driver_delete !== 1 && (int) $driver->driver_admin_status === 1;
    }

    private function normalizePhone(string $phone): string
    {
        return AccountRoleGuard::normalizePhone($phone);
    }

    private function accountThrottleKey(string $login): string
    {
        return 'provider-login-account:' . Str::lower(trim($login));
    }

    private function ipThrottleKey(Request $request, string $login): string
    {
        return 'provider-login-ip:' . Str::lower(trim($login)) . '|' . $request->ip();
    }

    private function otpRecordKey(Driver $driver, string $phone): string
    {
        return 'provider-otp:' . $driver->merchant_id . ':' . $driver->id . ':' . sha1($phone);
    }

    private function otpCooldownKey(Driver $driver, string $phone): string
    {
        return 'provider-otp-cooldown:' . $driver->merchant_id . ':' . $driver->id . ':' . sha1($phone);
    }

    private function ensureLoginNotRateLimited(string $accountKey, string $ipKey): void
    {
        if (RateLimiter::tooManyAttempts($accountKey, self::LOGIN_MAX_ATTEMPTS) || RateLimiter::tooManyAttempts($ipKey, self::LOGIN_MAX_ATTEMPTS)) {
            $this->throwGenericLoginError();
        }
    }

    private function throwGenericLoginError(): void
    {
        throw ValidationException::withMessages(['login' => 'Unable to sign in with those credentials.']);
    }

    private function throwGenericOtpError(): void
    {
        throw ValidationException::withMessages(['otp' => 'Unable to verify OTP. Please request a new code.']);
    }
}
