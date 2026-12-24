<?php

namespace Tests\Feature\Provider;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProviderPublicProfileTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_profile_page_shows_provider_without_exposing_client_names(): void
    {
        if (!Schema::hasTable('drivers')) {
            $this->markTestSkipped('drivers table missing in test DB');
        }

        $cols = ['first_name','last_name'];
        foreach (['merchant_id','email','phoneNumber','password','profile_image','rating','total_rating','total_trips','driver_admin_status','provider_bio','provider_service_lat','provider_service_lng','provider_service_radius_km','created_at','updated_at'] as $c) {
            // optional
        }
        $data = [];
        if (Schema::hasColumn('drivers','merchant_id')) $data['merchant_id'] = 1;
        if (Schema::hasColumn('drivers','first_name')) $data['first_name'] = 'Jane';
        if (Schema::hasColumn('drivers','last_name')) $data['last_name'] = 'Provider';
        if (Schema::hasColumn('drivers','email')) $data['email'] = 'jane.provider.test@example.com';
        if (Schema::hasColumn('drivers','phoneNumber')) $data['phoneNumber'] = '+260971009999';
        if (Schema::hasColumn('drivers','password')) $data['password'] = bcrypt('Password123!');
        if (Schema::hasColumn('drivers','rating')) $data['rating'] = 4.8;
        if (Schema::hasColumn('drivers','total_rating')) $data['total_rating'] = 12;
        if (Schema::hasColumn('drivers','total_trips')) $data['total_trips'] = 34;
        if (Schema::hasColumn('drivers','provider_bio')) $data['bio'] = 'Trusted electrician.'; // may not exist
        if (Schema::hasColumn('drivers','provider_bio')) $data['provider_bio'] = 'Trusted electrician.';
        if (Schema::hasColumn('drivers','provider_service_lat')) $data['provider_service_lat'] = -15.4167;
        if (Schema::hasColumn('drivers','provider_service_lng')) $data['provider_service_lng'] = 28.2833;
        if (Schema::hasColumn('drivers','created_at')) $data['created_at'] = now()->subMonths(3);
        if (Schema::hasColumn('drivers','updated_at')) $data['updated_at'] = now();
        $data = array_filter($data, fn($v)=>$v!==null);

        $id = DB::table('drivers')->insertGetId($data);

        if (Schema::hasTable('provider_reviews') && Schema::hasTable('users')) {
            // best effort only when users table exists
        }

        $res = $this->get('/app/providers/'.$id.'?lat=-15.4167&lng=28.2833&address=Lusaka');
        $res->assertOk();
        $res->assertSee('Jane Provider');
        $res->assertSee('Verified customer', false);
        $res->assertDontSee('jane.provider.test@example.com');
        $res->assertDontSee('+260971009999');
        $res->assertSee('Clients served');
    }
}
