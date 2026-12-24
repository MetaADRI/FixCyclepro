<?php

namespace Tests\Feature\Provider;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProviderAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['web.merchant_id' => 1]);
        $this->dropTables();
        if (!Schema::hasTable('merchants')) {
            Schema::create('merchants', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->timestamps();
            });
        }
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->unsignedInteger('user_merchant_id')->nullable();
            $table->unsignedInteger('merchant_driver_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('UserPhone')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('drivers', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->unsignedInteger('merchant_driver_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phoneNumber')->nullable();
            $table->string('password')->nullable();
            $table->tinyInteger('driver_admin_status')->default(1);
            $table->tinyInteger('driver_delete')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
        RateLimiter::clear('provider-login-account:ok@example.com');
    }

    protected function tearDown(): void
    {
        $this->dropTables();
        parent::tearDown();
    }

    private function dropTables(): void
    {
        $tables = ['users', 'drivers', 'bookings', 'provider_job_status_histories'];
        foreach ($tables as $table) {
            if (Schema::getConnection()->getDriverName() === 'pgsql') {
                \Illuminate\Support\Facades\DB::statement("DROP TABLE IF EXISTS {$table} CASCADE");
            } else {
                Schema::disableForeignKeyConstraints();
                Schema::dropIfExists($table);
                Schema::enableForeignKeyConstraints();
            }
        }
    }

    private function makeMerchant(): int
    {
        $data = ['created_at' => now(), 'updated_at' => now()];
        foreach (['BusinessName' => 'Test Merchant', 'name' => 'Test Merchant', 'email' => 'merchant.' . uniqid() . '@example.com', 'password' => Hash::make('Password123!'), 'BusinessLogo' => 'logo.png', 'merchantFirstName' => 'Test', 'merchantLastName' => 'Merchant', 'merchantPhone' => '+260970000000', 'merchantAddress' => 'Lusaka'] as $column => $value) {
            if (Schema::hasColumn('merchants', $column)) {
                $data[$column] = $value;
            }
        }
        $id = (int) \Illuminate\Support\Facades\DB::table('merchants')->insertGetId($data);
        config(['web.merchant_id' => $id]);
        return $id;
    }

    private function makeDriver(array $attrs = []): Driver
    {
        $driver = new Driver();
        $driver->merchant_id = 1;
        $driver->first_name = 'Prov';
        $driver->email = $attrs['email'] ?? 'provider@example.com';
        $driver->phoneNumber = $attrs['phoneNumber'] ?? '+260970000001';
        $driver->password = Hash::make($attrs['password'] ?? 'Password123!');
        $driver->driver_admin_status = $attrs['driver_admin_status'] ?? 1;
        $driver->driver_delete = $attrs['driver_delete'] ?? null;
        $driver->save();
        return $driver;
    }

    private function makeCustomer(array $attrs = []): User
    {
        $user = new User();
        $user->merchant_id = (int) ($attrs['merchant_id'] ?? config('web.merchant_id'));
        $user->first_name = 'Cust';
        $user->email = $attrs['email'] ?? 'customer@example.com';
        $user->UserPhone = $attrs['UserPhone'] ?? '+260977100000';
        $user->password = Hash::make($attrs['password'] ?? 'Password123!');
        $user->save();
        return $user;
    }

    public function test_guest_is_redirected_from_provider_dashboard(): void
    {
        $response = $this->get(route('provider.dashboard'));
        $response->assertRedirect(route('provider.login'));
    }

    public function test_customer_session_cannot_access_provider_dashboard(): void
    {
        $user = new User();
        $user->merchant_id = 1;
        $user->first_name = 'Cust';
        $user->email = 'cust@example.com';
        $user->password = Hash::make('Password123!');
        $user->save();

        $response = $this->actingAs($user, 'web')->get(route('provider.dashboard'));
        $response->assertRedirect(route('provider.login'));
    }

    public function test_blocked_driver_cannot_login_and_gets_generic_error(): void
    {
        $this->makeDriver(['email' => 'blocked@example.com', 'driver_admin_status' => 2]);
        $response = $this->from(route('provider.login'))->post(route('provider.login.submit'), [
            'login' => 'blocked@example.com',
            'password' => 'Password123!',
        ]);
        $response->assertRedirect(route('provider.login'));
        $response->assertSessionHasErrors(['login' => 'Unable to sign in with those credentials.']);
        $this->assertGuest('provider');
    }

    public function test_provider_can_login_with_password_and_logout(): void
    {
        $driver = $this->makeDriver(['email' => 'ok@example.com']);
        $response = $this->post(route('provider.login.submit'), [
            'login' => 'ok@example.com',
            'password' => 'Password123!',
        ]);
        $response->assertRedirect(route('provider.dashboard'));
        $this->assertAuthenticatedAs($driver, 'provider');

        $logout = $this->post(route('provider.logout'));
        $logout->assertRedirect(route('provider.login'));
        $this->assertGuest('provider');
    }

    public function test_login_throttling_per_account_independent_of_ip(): void
    {
        $this->makeDriver(['email' => 'throttle@example.com']);
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.' . $i])
                ->from(route('provider.login'))->post(route('provider.login.submit'), [
                    'login' => 'throttle@example.com',
                    'password' => 'wrong-password',
                ]);
        }
        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.200'])
            ->from(route('provider.login'))->post(route('provider.login.submit'), [
                'login' => 'throttle@example.com',
                'password' => 'Password123!',
            ]);
        $response->assertSessionHasErrors(['login' => 'Unable to sign in with those credentials.']);
        $this->assertGuest('provider');
    }

    public function test_otp_is_bound_to_phone_single_use_and_locked_after_five_attempts(): void
    {
        $driver = $this->makeDriver(['phoneNumber' => '+260970000099']);
        $recordKey = 'provider-otp:1:' . $driver->id . ':' . sha1('+260970000099');
        Cache::put($recordKey, [
            'hash' => Hash::make('123456'),
            'phone' => '+260970000099',
            'driver_id' => $driver->id,
            'merchant_id' => 1,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ], now()->addMinutes(10));

        // wrong phone binding should fail
        $this->from(route('provider.login.otp'))->post(route('provider.login.otp.submit'), ['phone' => '+260970000001', 'otp' => '123456'])
            ->assertSessionHasErrors('otp');

        for ($i = 0; $i < 5; $i++) {
            $this->from(route('provider.login.otp'))->post(route('provider.login.otp.submit'), ['phone' => '+260970000099', 'otp' => '000000']);
        }
        $this->assertNull(Cache::get($recordKey));
        RateLimiter::clear('provider-login-account:+260970000099');
        RateLimiter::clear('provider-login-ip:+260970000099|127.0.0.1');

        Cache::put($recordKey, [
            'hash' => Hash::make('654321'),
            'phone' => '+260970000099',
            'driver_id' => $driver->id,
            'merchant_id' => 1,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ], now()->addMinutes(10));
        $this->post(route('provider.login.otp.submit'), ['phone' => '+260970000099', 'otp' => '654321'])->assertRedirect(route('provider.dashboard'));
        $this->assertAuthenticatedAs($driver, 'provider');
        $this->assertNull(Cache::get($recordKey)); // single use
    }

    public function test_provider_cannot_access_other_provider_record(): void
    {
        $a = $this->makeDriver(['email' => 'a@example.com']);
        $b = $this->makeDriver(['email' => 'b@example.com', 'phoneNumber' => '+260970000002']);
        $this->assertFalse($a->can('view', $b));
        $this->assertTrue($a->can('view', $a));
    }

    public function test_provider_can_register_and_is_logged_in(): void
    {
        $this->makeMerchant();

        $response = $this->post(route('provider.register.submit'), [
            'first_name' => 'New',
            'last_name' => 'Provider',
            'email' => 'new.provider@example.com',
            'phone' => '260970000123',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('provider.onboarding.index'));
        $this->assertDatabaseHas('drivers', [
            'email' => 'new.provider@example.com',
            'phoneNumber' => '+260970000123',
        ]);
        $this->assertAuthenticated('provider');
    }

    public function test_provider_registration_requires_terms_acceptance(): void
    {
        $this->makeMerchant();

        $this->post(route('provider.register.submit'), [
            'first_name' => 'Policy',
            'last_name' => 'Provider',
            'email' => 'policy.provider@example.com',
            'phone' => '260970000125',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors('terms');

        $this->assertSame(0, Driver::where('email', 'policy.provider@example.com')->count());
    }

    public function test_provider_registration_rejects_duplicate_email_or_phone(): void
    {
        $this->makeMerchant();

        $payload = [
            'first_name' => 'New',
            'last_name' => 'Provider',
            'email' => 'duplicate.provider@example.com',
            'phone' => '260970000124',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ];

        $this->post(route('provider.register.submit'), $payload)->assertRedirect(route('provider.onboarding.index'));
        \Illuminate\Support\Facades\Auth::guard('provider')->logout();

        $this->post(route('provider.register.submit'), $payload)->assertSessionHasErrors('email');
        $this->assertSame(1, Driver::where('phoneNumber', '+260970000124')->count());
    }

    public function test_customer_email_cannot_sign_in_or_register_on_provider_pages(): void
    {
        $merchantId = $this->makeMerchant();
        $this->makeCustomer(['merchant_id' => $merchantId, 'email' => 'shared@example.com', 'UserPhone' => '+260977100001']);
        RateLimiter::clear('provider-login-account:shared@example.com');
        RateLimiter::clear('provider-login-ip:shared@example.com|127.0.0.1');

        $this->from(route('provider.login'))->post(route('provider.login.submit'), [
            'login' => 'shared@example.com',
            'password' => 'Password123!',
        ])->assertSessionHasErrors(['login' => 'This account is registered as a customer account. Please use customer sign in instead.']);
        $this->assertGuest('provider');

        $this->post(route('provider.register.submit'), [
            'first_name' => 'New',
            'last_name' => 'Provider',
            'email' => 'shared@example.com',
            'phone' => '+260955200009',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ])->assertSessionHasErrors('email');
        $this->assertSame(0, Driver::where('email', 'shared@example.com')->count());
    }

    public function test_customer_phone_cannot_use_provider_otp_or_registration(): void
    {
        $merchantId = $this->makeMerchant();
        $this->makeCustomer(['merchant_id' => $merchantId, 'email' => 'cust.phone@example.com', 'UserPhone' => '+260977100002']);
        RateLimiter::clear('provider-login-account:+260977100002');
        RateLimiter::clear('provider-login-ip:+260977100002|127.0.0.1');

        $this->from(route('provider.login.otp'))->post(route('provider.login.otp.send'), [
            'phone' => '0977100002',
        ])->assertSessionHasErrors('phone');

        $this->post(route('provider.register.submit'), [
            'first_name' => 'New',
            'last_name' => 'Provider',
            'email' => 'distinct.provider@example.com',
            'phone' => '0977100002',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => '1',
        ])->assertSessionHasErrors('phone');
        $this->assertSame(0, Driver::where('email', 'distinct.provider@example.com')->count());
    }

    public function test_provider_can_login_with_local_zambian_phone_format(): void
    {
        $driver = $this->makeDriver(['email' => 'local@example.com', 'phoneNumber' => '+260955200001']);
        RateLimiter::clear('provider-login-account:0955200001');
        RateLimiter::clear('provider-login-ip:0955200001|127.0.0.1');

        $this->post(route('provider.login.submit'), [
            'login' => '0955200001',
            'password' => 'Password123!',
        ])->assertRedirect(route('provider.dashboard'));
        $this->assertAuthenticatedAs($driver, 'provider');
    }

    public function test_provider_can_login_with_phone_number_without_plus_prefix(): void
    {
        $driver = $this->makeDriver(['email' => 'phone@example.com', 'phoneNumber' => '+260970000098']);
        RateLimiter::clear('provider-login-account:260970000098');
        RateLimiter::clear('provider-login-ip:260970000098|127.0.0.1');

        $response = $this->post(route('provider.login.submit'), [
            'login' => '260970000098',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect(route('provider.dashboard'));
        $this->assertAuthenticatedAs($driver, 'provider');
    }
}
