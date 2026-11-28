<?php

use App\Models\Driver;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class ProviderWebDemoSeeder extends Seeder
{
    public function run()
    {
        $merchant = Merchant::query()->orderBy('id')->first();
        if (!$merchant) {
            $data = [];
            foreach ([
                'BusinessName' => 'FixCycle Demo Merchant',
                'email' => 'merchant.demo@fixcycle.test',
                'alias_name' => 'fixcycle-demo',
                'BusinessLogo' => 'demo-logo.png',
                'merchantFirstName' => 'Demo',
                'merchantLastName' => 'Merchant',
                'merchantPhone' => '+260970000000',
                'merchantAddress' => 'Lusaka, Zambia',
                'password' => Hash::make('Password123!'),
                'merchantPublicKey' => 'demo-public-key',
                'merchantSecretKey' => 'demo-secret-key',
                'merchantStatus' => 1,
            ] as $col => $val) {
                if (Schema::hasColumn('merchants', $col)) $data[$col] = $val;
            }
            if (Schema::hasColumn('merchants', 'created_at')) $data['created_at'] = now();
            if (Schema::hasColumn('merchants', 'updated_at')) $data['updated_at'] = now();
            $merchantId = DB::table('merchants')->insertGetId($data);
            $merchant = Merchant::find($merchantId);
        }

        $driver = Driver::where('email', 'provider.demo@fixcycle.test')->first();
        if (!$driver) $driver = new Driver();
        $driver->merchant_id = $merchant->id;
        $driver->first_name = 'Demo';
        $driver->last_name = 'Provider';
        $driver->email = 'provider.demo@fixcycle.test';
        $driver->phoneNumber = '+260971000001';
        $driver->password = Hash::make('Password123!');
        if (Schema::hasColumn('drivers', 'driver_admin_status')) $driver->driver_admin_status = 1;
        if (Schema::hasColumn('drivers', 'driver_delete')) $driver->driver_delete = null;
        if (Schema::hasColumn('drivers', 'signupStep')) $driver->signupStep = 9;
        if (Schema::hasColumn('drivers', 'player_id')) $driver->player_id = 'demo-provider-player';
        if (Schema::hasColumn('drivers', 'provider_onboarding_status')) $driver->provider_onboarding_status = 'approved';
        if (Schema::hasColumn('drivers', 'provider_profile_completeness')) $driver->provider_profile_completeness = 100;
        if (Schema::hasColumn('drivers', 'provider_can_receive_requests')) $driver->provider_can_receive_requests = true;
        $driver->save();

        $user = User::where('email', 'customer.demo@fixcycle.test')->first();
        if (!$user) $user = new User();
        $user->merchant_id = $merchant->id;
        $user->first_name = 'Demo';
        $user->last_name = 'Customer';
        $user->email = 'customer.demo@fixcycle.test';
        $user->password = Hash::make('Password123!');
        if (Schema::hasColumn('users', 'UserPhone')) $user->UserPhone = '260972000001';
        if (Schema::hasColumn('users', 'UserStatus')) $user->UserStatus = 1;
        if (Schema::hasColumn('users', 'user_delete')) $user->user_delete = null;
        if (Schema::hasColumn('users', 'UserSignupType')) $user->UserSignupType = 1;
        if (Schema::hasColumn('users', 'UserSignupFrom')) $user->UserSignupFrom = 1;
        if (Schema::hasColumn('users', 'ReferralCode')) $user->ReferralCode = $user->ReferralCode ?: 'DEMO001';
        if (Schema::hasColumn('users', 'user_type')) $user->user_type = $user->user_type ?: 1;
        $user->save();

        $this->command && $this->command->info('Demo provider: provider.demo@fixcycle.test / Password123!');
        $this->command && $this->command->info('Demo customer: customer.demo@fixcycle.test / Password123!');
    }
}
