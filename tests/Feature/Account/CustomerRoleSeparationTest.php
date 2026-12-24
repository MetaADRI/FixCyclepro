<?php

namespace Tests\Feature\Account;

use App\Http\Controllers\Account\UserController;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerRoleSeparationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['web.merchant_id' => 1]);
        $this->dropTables();

        if (!Schema::hasTable('merchants')) {
            Schema::create('merchants', function ($table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->string('string_file')->nullable();
                $table->timestamps();
            });
        }
        Schema::create('configurations', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->tinyInteger('encrypt_decrypt_enable')->default(0);
            $table->timestamps();
        });
        Schema::create('application_configurations', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->tinyInteger('email_phone_enable_on_login')->default(1);
            $table->tinyInteger('user_login')->default(1);
            $table->timestamps();
        });
        Schema::create('users', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->unsignedInteger('user_merchant_id')->nullable();
            $table->unsignedInteger('merchant_driver_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('UserPhone')->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });
        Schema::create('drivers', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->unsignedInteger('merchant_driver_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phoneNumber')->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });

        $merchantId = (int) DB::table('merchants')->insertGetId([
            'name' => 'Test Merchant',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('configurations')->insert([
            'merchant_id' => $merchantId,
            'encrypt_decrypt_enable' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('application_configurations')->insert([
            'merchant_id' => $merchantId,
            'email_phone_enable_on_login' => 1,
            'user_login' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        config(['web.merchant_id' => $merchantId]);
    }

    protected function tearDown(): void
    {
        $this->dropTables();
        parent::tearDown();
    }

    private function dropTables(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (['configurations', 'application_configurations', 'users', 'drivers'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }

    public function test_customer_login_rejects_provider_email_and_local_phone(): void
    {
        $driver = new Driver();
        $driver->merchant_id = (int) config('web.merchant_id');
        $driver->first_name = 'Prov';
        $driver->email = 'provider.only@example.com';
        $driver->phoneNumber = '+260955200001';
        $driver->password = Hash::make('Password123!');
        $driver->save();

        $controller = app(UserController::class);
        $emailResponse = $controller->login(Request::create('/api/user/login', 'POST', [
            'merchant_id' => $driver->merchant_id,
            'requested_from' => 'web',
            'login_type' => 'EMAIL',
            'logintype' => 'EMAIL',
            'phone' => 'provider.only@example.com',
            'password' => 'Password123!',
        ]));
        $this->assertSame('0', (string) $emailResponse->getData()->result);
        $this->assertSame('Provider accounts cannot sign in here. Please use the provider sign in page.', $emailResponse->getData()->message);

        $phoneResponse = $controller->login(Request::create('/api/user/login', 'POST', [
            'merchant_id' => $driver->merchant_id,
            'requested_from' => 'web',
            'phone' => '0955200001',
            'password' => 'Password123!',
        ]));
        $this->assertSame('0', (string) $phoneResponse->getData()->result);
        $this->assertSame('Provider accounts cannot sign in here. Please use the provider sign in page.', $phoneResponse->getData()->message);
    }

    public function test_customer_login_still_allows_customer_email_and_local_phone(): void
    {
        $user = new User();
        $user->merchant_id = (int) config('web.merchant_id');
        $user->first_name = 'Cust';
        $user->email = 'customer.only@example.com';
        $user->UserPhone = '+260977100000';
        $user->password = Hash::make('Password123!');
        $user->save();

        $controller = app(UserController::class);
        $response = $controller->login(Request::create('/api/user/login', 'POST', [
            'merchant_id' => $user->merchant_id,
            'requested_from' => 'web',
            'login_type' => 'EMAIL',
            'logintype' => 'EMAIL',
            'phone' => 'customer.only@example.com',
            'password' => 'Password123!',
        ]));
        $this->assertNotSame('Provider accounts cannot sign in here. Please use the provider sign in page.', $response->getData()->message);
        $this->assertNotSame(trans('api.email_not'), $response->getData()->message);
    }
}
