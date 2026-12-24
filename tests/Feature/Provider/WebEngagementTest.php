<?php

namespace Tests\Feature\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use App\Services\Provider\ProviderCredibilityService;
use App\Services\Provider\ProviderJobLifecycleService;
use App\Services\Provider\ProviderRatingService;
use App\Services\Provider\ProviderReliabilityService;
use App\Services\Web\WebEngagementService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WebEngagementTest extends TestCase
{
    use DatabaseTransactions;

    private array $createdTables = [];

    private int $providerSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema('users', function ($table) {
            $table->id();
            $table->unsignedInteger('merchant_id')->default(1);
            $table->integer('user_merchant_id')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('UserPhone')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('PhoneVerified')->default('0');
            $table->tinyInteger('signup_status')->default(0);
            $table->string('UserStatus')->default('1');
            $table->integer('user_delete')->nullable();
            $table->string('unique_number')->nullable();
            $table->string('ReferralCode')->nullable();
            $table->integer('country_area_id')->nullable();
            $table->timestamps();
        });

        $this->createSchema('drivers', function ($table) {
            $table->id();
            $table->string('merchant_driver_id')->nullable();
            $table->unsignedInteger('merchant_id')->default(1);
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('phoneNumber')->nullable();
            $table->string('profile_image')->default('');
            $table->decimal('rating', 10, 1)->nullable();
            $table->integer('total_trips')->nullable();
            $table->integer('driver_admin_status')->default(1);
            $table->integer('driver_delete')->nullable();
            $table->decimal('provider_service_lat', 10, 7)->nullable();
            $table->decimal('provider_service_lng', 10, 7)->nullable();
            $table->string('provider_headline')->nullable();
            $table->text('provider_bio')->nullable();
            $table->unsignedTinyInteger('years_experience')->nullable();
            $table->text('provider_skills')->nullable();
            $table->text('languages_known')->nullable();
            $table->text('provider_credentials_notes')->nullable();
            $table->string('provider_verified_badge')->nullable();
            $table->decimal('provider_reliability_score', 10, 1)->nullable();
            $table->timestamp('is_suspended')->nullable();
            $table->integer('country_area_id')->nullable();
            $table->timestamps();
        });

        $this->createSchema('bookings', function ($table) {
            $table->id();
            $table->unsignedInteger('merchant_id')->default(1);
            $table->unsignedInteger('merchant_booking_id')->nullable();
            $table->unsignedInteger('segment_id')->default(1);
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('driver_id')->nullable();
            $table->unsignedInteger('country_area_id')->nullable();
            $table->integer('service_type_id')->nullable();
            $table->integer('vehicle_type_id')->nullable();
            $table->integer('price_card_id')->nullable();
            $table->integer('booking_status')->default(ProviderJobStatus::REQUESTED);
            $table->text('booking_status_history')->nullable();
            $table->string('booking_type')->default('1');
            $table->string('pickup_latitude')->nullable();
            $table->string('pickup_longitude')->nullable();
            $table->string('pickup_location')->nullable();
            $table->string('drop_location')->nullable();
            $table->text('map_image')->nullable();
            $table->string('estimate_distance')->nullable();
            $table->string('estimate_time')->nullable();
            $table->string('estimate_bill')->nullable();
            $table->string('booking_timestamp')->nullable();
            $table->integer('platform')->default(1);
            $table->text('additional_notes')->nullable();
            $table->longText('additional_information')->nullable();
            $table->date('later_booking_date')->nullable();
            $table->string('later_booking_time')->nullable();
            $table->string('dispatch_mode')->nullable();
            $table->string('provider_substatus')->nullable();
            $table->string('cancel_reason_code')->nullable();
            $table->timestamp('customer_confirmed_at')->nullable();
            $table->timestamp('auto_confirm_at')->nullable();
            $table->timestamps();
        });

        $this->createSchema('provider_notifications', function ($table) {
            $table->id();
            $table->unsignedInteger('driver_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('type', 80);
            $table->string('title');
            $table->text('body');
            $table->json('data_json')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->json('channel_status_json')->nullable();
            $table->timestamps();
        });

        $this->createSchema('web_customer_notifications', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->unsignedInteger('driver_id')->nullable();
            $table->string('type', 80);
            $table->string('title');
            $table->text('body');
            $table->json('data_json')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        $this->createSchema('web_contact_reveals', function ($table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('driver_id');
            $table->string('phone_last4', 4)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
        });

        $this->createSchema('provider_reviews', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('driver_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->text('review')->nullable();
            $table->unsignedTinyInteger('rating');
            $table->boolean('is_visible')->default(true);
            $table->unsignedTinyInteger('original_rating')->nullable();
            $table->text('rating_reason')->nullable();
            $table->json('rating_tags')->nullable();
            $table->string('source', 30)->default('customer');
            $table->string('penalty_type', 40)->nullable();
            $table->unsignedBigInteger('penalty_id')->nullable();
            $table->timestamp('penalty_applied_at')->nullable();
            $table->timestamp('penalty_reversed_at')->nullable();
            $table->unsignedBigInteger('penalty_reversed_by')->nullable();
            $table->text('provider_reply')->nullable();
            $table->timestamp('provider_replied_at')->nullable();
            $table->boolean('is_auto')->default(false);
            $table->timestamps();
        });

        $this->createSchema('booking_ratings', function ($table) {
            $table->id();
            $table->unsignedBigInteger('booking_id')->unique();
            $table->string('user_rating_points')->nullable();
            $table->text('user_comment')->nullable();
            $table->unsignedBigInteger('provider_review_id')->nullable();
            $table->timestamps();
        });

        $this->createSchema('provider_credibility_scores', function ($table) {
            $table->id();
            $table->unsignedInteger('driver_id')->unique();
            $table->decimal('average_rating', 10, 2)->nullable();
            $table->decimal('bayesian_rating', 10, 2)->nullable();
            $table->unsignedInteger('ratings_count')->default(0);
            $table->unsignedInteger('completed_jobs_count')->default(0);
            $table->unsignedInteger('cancelled_jobs_count')->default(0);
            $table->decimal('completion_rate', 10, 1)->nullable();
            $table->unsignedInteger('response_rate')->default(0);
            $table->string('badge', 40)->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamp('last_calculated_at')->nullable();
            $table->timestamps();
        });

        $this->createSchema('provider_reliability_events', function ($table) {
            $table->id();
            $table->unsignedInteger('driver_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->string('event_type', 40);
            $table->unsignedTinyInteger('severity')->default(0);
            $table->unsignedInteger('minutes_value')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamp('occurred_at');
            $table->boolean('is_active')->default(true);
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();
            $table->unique(['booking_id', 'event_type']);
        });

        $this->createSchema('provider_no_show_reports', function ($table) {
            $table->id();
            $table->unsignedBigInteger('booking_id')->unique();
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('driver_id');
            $table->text('reason')->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('provider_response')->nullable();
            $table->timestamp('provider_responded_at')->nullable();
            $table->timestamp('response_due_at')->nullable();
            $table->boolean('reported_arrival')->default(false);
            $table->boolean('reporter_flagged')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamps();
        });

        $this->createSchema('provider_penalties', function ($table) {
            $table->id();
            $table->unsignedInteger('driver_id');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->unsignedBigInteger('no_show_report_id')->nullable();
            $table->unsignedBigInteger('review_id')->nullable();
            $table->string('type', 40);
            $table->unsignedTinyInteger('stars')->nullable();
            $table->text('reason');
            $table->string('status', 20)->default('active');
            $table->text('appeal_note')->nullable();
            $table->timestamp('appealed_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->unsignedBigInteger('reversed_by')->nullable();
            $table->text('reversal_note')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->createdTables) as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_direct_engagement_creates_booking_notifications_and_guards_duplicates(): void
    {
        $service = app(WebEngagementService::class);
        $user = $this->newUser();
        $provider = $this->newProvider('Jane', 'Electrician');

        $booking = $service->create($this->engagementData($provider), $user);

        $this->assertSame('direct_engage', $booking->dispatch_mode);
        $this->assertSame(ProviderJobStatus::REQUESTED, (int) $booking->booking_status);
        $this->assertEquals(-15.4167, (float) $booking->pickup_latitude);
        $this->assertEquals(28.2833, (float) $booking->pickup_longitude);

        $meta = $this->engagementMeta($booking);
        $this->assertSame('direct_engage', $meta['dispatch_mode']);
        $this->assertSame('now', $meta['preferred_time']);
        $this->assertSame($provider->id, $meta['provider_id']);

        $this->assertDatabaseHas('provider_notifications', [
            'driver_id' => $provider->id,
            'booking_id' => $booking->id,
            'type' => 'direct_engagement_created',
        ]);
        $this->assertDatabaseHas('web_customer_notifications', [
            'user_id' => $user->id,
            'booking_id' => $booking->id,
            'type' => 'direct_engagement_created',
        ]);

        $payload = $service->payload($booking->fresh(), true);
        $this->assertArrayNotHasKey('phone', $payload);
        $this->assertSame('Engaged — waiting for provider', $payload['status_label']);
        $this->assertSame('Jane Provider', $payload['provider']['name']);

        try {
            $service->create($this->engagementData($provider), $user);
            $this->fail('Expected duplicate open engagement validation error.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('open engagement', collect($e->errors())->flatten()->first());
        }
    }

    public function test_contact_reveal_is_logged_and_returns_phone_links(): void
    {
        $service = app(WebEngagementService::class);
        $user = $this->newUser();
        $provider = $this->newProvider('Linus', 'Plumber');

        $booking = $service->create($this->engagementData($provider), $user);
        $contact = $service->contactReveal($booking->fresh(), $user);

        $digits = preg_replace('/\D/', '', (string) $provider->phoneNumber) ?: '';

        $this->assertSame($provider->phoneNumber, $contact['phone']);
        $this->assertSame('tel:+' . $digits, $contact['tel']);
        $this->assertSame('https://wa.me/' . $digits, $contact['whatsapp']);

        $this->assertDatabaseHas('web_contact_reveals', [
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'driver_id' => $provider->id,
            'phone_last4' => substr($digits, -4),
        ]);

        $meta = $this->engagementMeta($booking->fresh());
        $this->assertNotNull($meta['contact_revealed_at'] ?? null);
    }

    public function test_provider_lifecycle_records_eta_verified_arrival_and_confirmation(): void
    {
        $engagements = app(WebEngagementService::class);
        $lifecycle = app(ProviderJobLifecycleService::class);
        $user = $this->newUser();
        $provider = $this->newProvider('Chisomo', 'Electrician');

        $booking = $engagements->create($this->engagementData($provider), $user);

        $accepted = $lifecycle->transition($provider, $booking, 'accept', null, ['eta_minutes' => 25]);
        $this->assertSame(ProviderJobStatus::ACCEPTED, (int) $accepted->booking_status);
        $this->assertSame(ProviderJobStatus::PROVIDER_ACCEPTED, $accepted->provider_substatus);
        $this->assertSame(25, $this->engagementMeta($accepted)['eta_minutes']);

        $enRoute = $lifecycle->transition($provider, $accepted, 'on_the_way');
        $this->assertSame(ProviderJobStatus::ACCEPTED, (int) $enRoute->booking_status);
        $this->assertSame(ProviderJobStatus::PROVIDER_EN_ROUTE, $enRoute->provider_substatus);

        $arrived = $lifecycle->transition($provider, $enRoute, 'arrived', null, [
            'lat' => -15.4168,
            'lng' => 28.2834,
        ]);
        $this->assertSame(ProviderJobStatus::ARRIVED, (int) $arrived->booking_status);
        $arrival = $this->engagementMeta($arrived)['arrival'];
        $this->assertTrue((bool) $arrival['verified']);
        $this->assertLessThanOrEqual(300, $arrival['distance_meters']);

        $started = $lifecycle->transition($provider, $arrived, 'started');
        $completed = $lifecycle->transition($provider, $started, 'completed');
        $this->assertSame(ProviderJobStatus::STARTED, (int) $completed->booking_status);
        $this->assertSame(ProviderJobStatus::PROVIDER_COMPLETED_PENDING_CONFIRMATION, $completed->provider_substatus);
        $this->assertNotNull($completed->auto_confirm_at);

        $confirmed = $engagements->confirm($completed->fresh(), $user);
        $this->assertSame(ProviderJobStatus::COMPLETED, (int) $confirmed->booking_status);
        $this->assertNotNull($confirmed->customer_confirmed_at);
    }

    public function test_provider_decline_notifies_customer_and_suggests_available_shortlist(): void
    {
        $engagements = app(WebEngagementService::class);
        $lifecycle = app(ProviderJobLifecycleService::class);
        $user = $this->newUser();
        $provider = $this->newProvider(' declined ', 'Electrician');
        $available = $this->newProvider('Available', 'Electrician');
        $busy = $this->newProvider('Busy', 'Electrician');

        $data = $this->engagementData($provider);
        $data['shortlist'] = [$available->id, $busy->id];
        $booking = $engagements->create($data, $user);
        $engagements->create($this->engagementData($busy), $user);

        $declined = $lifecycle->transition($provider, $booking, 'decline', 'No availability');

        $this->assertSame(ProviderJobStatus::DRIVER_CANCELLED, (int) $declined->booking_status);
        $this->assertSame('provider_declined_direct_engage', $declined->cancel_reason_code);
        $this->assertDatabaseHas('web_customer_notifications', [
            'user_id' => $user->id,
            'booking_id' => $booking->id,
            'type' => 'direct_engagement_declined',
        ]);

        $payload = $engagements->payload($declined->fresh(), true);
        $this->assertCount(1, $payload['suggestions']);
        $this->assertSame((int) $available->id, (int) $payload['suggestions'][0]['id']);
    }

    public function test_customer_rating_requires_reason_caps_late_arrival_and_supports_provider_reply(): void
    {
        config()->set('web.rating_late_grace_minutes', 15);
        config()->set('web.rating_late_cap_stars', 3);
        config()->set('web.rating_reason_required_max_stars', 3);

        $engagements = app(WebEngagementService::class);
        $lifecycle = app(ProviderJobLifecycleService::class);
        $ratings = app(ProviderRatingService::class);
        $user = $this->newUser();
        $provider = $this->newProvider('Rating', 'Electrician');
        $booking = $this->completedBooking($engagements, $lifecycle, $provider, $user);

        $this->putMeta($booking, [
            'web_request' => ['preferred_time' => now()->subHour()->toIso8601String()],
            'web_engagement' => [
                'arrival' => [
                    'recorded_at' => now()->toIso8601String(),
                    'verified' => true,
                    'distance_meters' => 12,
                ],
            ],
        ]);
        $booking = $booking->fresh();

        $this->assertTrue($ratings->canRate($booking));
        $this->assertEquals(60, $ratings->lateMinutes($booking));

        try {
            $ratings->rate($booking, $user, ['rating' => 5]);
            $this->fail('Expected reason validation error for a capped low rating.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('why', collect($e->errors())->flatten()->first());
        }

        $review = $ratings->rate($booking, $user, [
            'rating' => 5,
            'reason' => 'Arrived well after the agreed time.',
            'tags' => ['late arrival', 'late arrival', 'professional'],
        ]);

        $this->assertSame(3, (int) $review->rating);
        $this->assertSame(5, (int) $review->original_rating);
        $this->assertSame('customer', (string) $review->source);
        $this->assertSame(['late arrival', 'professional'], $review->rating_tags);
        $this->assertDatabaseHas('booking_ratings', [
            'booking_id' => $booking->id,
            'user_rating_points' => '3',
            'provider_review_id' => $review->id,
        ]);

        $ratings->reply($booking, $provider, 'Sorry for the delay; thank you for the feedback.');
        $this->assertDatabaseHas('provider_reviews', [
            'id' => $review->id,
            'provider_reply' => 'Sorry for the delay; thank you for the feedback.',
        ]);
        $this->assertDatabaseHas('web_customer_notifications', [
            'user_id' => $user->id,
            'booking_id' => $booking->id,
            'type' => 'rating_reply',
        ]);

        $score = app(ProviderCredibilityService::class)->score((int) $provider->id);
        $this->assertSame(1, (int) $score['ratings_count']);
        $this->assertEquals(3.0, (float) $score['average_rating']);

        $payload = $engagements->payload($booking->fresh(), true);
        $this->assertFalse((bool) $payload['can_rate']);
        $this->assertSame(3, (int) $payload['rating']['rating']);
        $this->assertNotNull($payload['rating']['provider_reply']);
    }

    public function test_no_show_reason_penalty_is_applied_and_reversed_by_admin(): void
    {
        config()->set('web.no_show_penalty_with_reason_stars', 2);

        $engagements = app(WebEngagementService::class);
        $lifecycle = app(ProviderJobLifecycleService::class);
        $reliability = app(ProviderReliabilityService::class);
        $user = $this->newUser();
        $provider = $this->newProvider('NoShow', 'Electrician');
        $booking = $engagements->create($this->engagementData($provider), $user);
        $accepted = $lifecycle->transition($provider, $booking, 'accept', null, ['eta_minutes' => 25]);

        $report = $reliability->reportNoShow($accepted, $user, 'The provider never arrived.');
        $this->assertSame('pending', (string) $report->status);
        $this->assertNotNull($report->response_due_at);
        $this->assertDatabaseHas('provider_notifications', [
            'driver_id' => $provider->id,
            'booking_id' => $booking->id,
            'type' => 'no_show_report',
        ]);

        $reliability->respondToReport($provider, $report->fresh(), 'reason', 'I was stuck in traffic nearby.');
        $penalty = DB::table('provider_penalties')->where('booking_id', $booking->id)->first();
        $this->assertNotNull($penalty);

        $this->assertSame('provider_reason', (string) $report->fresh()->status);
        $this->assertSame('no_show', (string) $penalty->type);
        $this->assertSame(2, (int) $penalty->stars);
        $this->assertSame('active', (string) $penalty->status);
        $this->assertDatabaseHas('provider_reviews', [
            'booking_id' => $booking->id,
            'source' => 'penalty',
            'rating' => 2,
            'is_visible' => 1,
        ]);
        $this->assertDatabaseHas('booking_ratings', [
            'booking_id' => $booking->id,
            'user_rating_points' => '2',
        ]);
        $this->assertDatabaseHas('provider_reliability_events', [
            'booking_id' => $booking->id,
            'event_type' => 'no_show',
            'is_active' => 1,
        ]);

        $reliability->resolveDispute($report->fresh(), 'dismiss', 'Provider supplied a valid explanation.', 99);

        $this->assertSame('dismissed', (string) $report->fresh()->status);
        $this->assertSame('reversed', (string) DB::table('provider_penalties')->where('id', $penalty->id)->value('status'));
        $this->assertDatabaseHas('provider_reviews', [
            'booking_id' => $booking->id,
            'source' => 'penalty',
            'is_visible' => 0,
        ]);
        $this->assertDatabaseHas('booking_ratings', [
            'booking_id' => $booking->id,
            'user_rating_points' => null,
        ]);
        $this->assertDatabaseHas('provider_reliability_events', [
            'booking_id' => $booking->id,
            'event_type' => 'no_show',
            'is_active' => 0,
        ]);

        $payload = $engagements->payload($accepted->fresh(), true);
        $this->assertSame('dismissed', $payload['no_show_report']['status']);
    }

    public function test_no_show_dispute_waits_for_admin_and_arrival_evidence_prevents_penalty(): void
    {
        config()->set('web.no_show_penalty_no_reason_stars', 1);

        $engagements = app(WebEngagementService::class);
        $lifecycle = app(ProviderJobLifecycleService::class);
        $reliability = app(ProviderReliabilityService::class);

        $arrivalUser = $this->newUser();
        $arrivalProvider = $this->newProvider('Arrived', 'Electrician');
        $arrivalBooking = $engagements->create($this->engagementData($arrivalProvider), $arrivalUser);
        $arrivalAccepted = $lifecycle->transition($arrivalProvider, $arrivalBooking, 'accept', null, ['eta_minutes' => 25]);
        $this->putMeta($arrivalAccepted, [
            'web_engagement' => [
                'arrival' => [
                    'recorded_at' => now()->toIso8601String(),
                    'verified' => true,
                    'distance_meters' => 20,
                ],
            ],
        ]);

        $arrivalReport = $reliability->reportNoShow($arrivalAccepted->fresh(), $arrivalUser, 'Provider did not show up.');
        $this->assertSame('disputed', (string) $arrivalReport->status);
        $this->assertTrue((bool) $arrivalReport->reported_arrival);
        $this->assertSame(0, DB::table('provider_penalties')->where('booking_id', $arrivalBooking->id)->count());

        $reliability->resolveDispute($arrivalReport->fresh(), 'dismiss', 'Verified GPS arrival.', 99);
        $this->assertSame('dismissed', (string) $arrivalReport->fresh()->status);

        $disputeUser = $this->newUser();
        $disputeProvider = $this->newProvider('Dispute', 'Plumber');
        $disputeBooking = $engagements->create($this->engagementData($disputeProvider), $disputeUser);
        $disputeAccepted = $lifecycle->transition($disputeProvider, $disputeBooking, 'accept', null, ['eta_minutes' => 25]);
        $disputeReport = $reliability->reportNoShow($disputeAccepted, $disputeUser, 'Provider never arrived.');

        $reliability->respondToReport($disputeProvider, $disputeReport->fresh(), 'dispute', 'I arrived and waited outside.');
        $this->assertSame('disputed', (string) $disputeReport->fresh()->status);
        $this->assertSame(0, DB::table('provider_penalties')->where('booking_id', $disputeBooking->id)->count());

        $reliability->resolveDispute($disputeReport->fresh(), 'uphold_no_reason', 'No evidence of arrival.', 99);
        $this->assertSame('penalized', (string) $disputeReport->fresh()->status);
        $this->assertDatabaseHas('provider_penalties', [
            'booking_id' => $disputeBooking->id,
            'status' => 'active',
            'stars' => 1,
        ]);
    }

    public function test_due_no_show_reports_apply_penalties_and_repeat_offender_controls(): void
    {
        config()->set('web.repeat_offender_window_days', 30);
        config()->set('web.repeat_offender_warning_count', 1);
        config()->set('web.repeat_offender_visibility_count', 2);
        config()->set('web.repeat_offender_suspension_count', 3);
        config()->set('web.repeat_offender_suspension_days', 7);

        $engagements = app(WebEngagementService::class);
        $lifecycle = app(ProviderJobLifecycleService::class);
        $reliability = app(ProviderReliabilityService::class);
        $provider = $this->newProvider('Repeat', 'Electrician');

        foreach (['One', 'Two', 'Three'] as $name) {
            $user = $this->newUser(['first_name' => $name]);
            $booking = $engagements->create($this->engagementData($provider), $user);
            $accepted = $lifecycle->transition($provider, $booking, 'accept', null, ['eta_minutes' => 25]);
            $report = $reliability->reportNoShow($accepted, $user, 'Provider did not arrive.');
            DB::table('provider_no_show_reports')->where('id', $report->id)->update([
                'response_due_at' => now()->subMinute(),
            ]);
        }

        $applied = $reliability->applyDueReports(10);

        $this->assertSame(3, $applied);
        $this->assertSame(3, (int) DB::table('provider_penalties')->where('driver_id', $provider->id)->where('type', 'no_show')->count());
        $this->assertNotNull(DB::table('drivers')->where('id', $provider->id)->value('is_suspended'));
        $this->assertDatabaseHas('provider_notifications', [
            'driver_id' => $provider->id,
            'type' => 'reliability_suspended',
        ]);
        $this->assertDatabaseHas('provider_penalties', [
            'driver_id' => $provider->id,
            'type' => 'repeat_offender',
            'status' => 'active',
        ]);

        $score = app(ProviderCredibilityService::class)->score((int) $provider->id);
        $this->assertSame(3, (int) ($score['meta']['repeat_no_show_count'] ?? 0));
        $this->assertSame(3, (int) ($score['meta']['repeat_offender_level'] ?? 0));
        $this->assertTrue((bool) ($score['meta']['suspension_set_by_reliability'] ?? false));
        $this->assertLessThan(100, (float) ($score['meta']['reliability_percent'] ?? 100));

        $cases = $reliability->providerCases($provider);
        $this->assertCount(3, $cases['reports']);
        $this->assertCount(4, $cases['penalties']);
    }

    public function test_daily_engagement_limit_blocks_further_engagements(): void
    {
        config()->set('web.engagement_daily_limit', 2);

        $service = app(WebEngagementService::class);
        $user = $this->newUser();
        $first = $this->newProvider('LimitOne', 'Electrician');
        $second = $this->newProvider('LimitTwo', 'Plumber');
        $third = $this->newProvider('LimitThree', 'Cleaning');

        $service->create($this->engagementData($first), $user);
        $service->create($this->engagementData($second), $user);

        try {
            $service->create($this->engagementData($third), $user);
            $this->fail('Expected daily engagement limit validation error.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Daily engagement limit', collect($e->errors())->flatten()->first());
        }

        $this->assertSame(2, Booking::where('user_id', $user->id)->where('dispatch_mode', 'direct_engage')->count());
    }

    public function test_rating_rejects_values_outside_one_to_five(): void
    {
        $ratings = app(ProviderRatingService::class);
        $engagements = app(WebEngagementService::class);
        $lifecycle = app(ProviderJobLifecycleService::class);
        $user = $this->newUser();
        $provider = $this->newProvider('Bounds', 'Electrician');
        $booking = $this->completedBooking($engagements, $lifecycle, $provider, $user);

        foreach ([0, 6] as $invalidRating) {
            try {
                $ratings->rate($booking->fresh(), $user, ['rating' => $invalidRating, 'reason' => 'Boundary check.']);
                $this->fail('Expected rating range validation error.');
            } catch (ValidationException $e) {
                $this->assertStringContainsString('rating', strtolower(collect($e->errors())->flatten()->first()));
            }
        }

        $this->assertSame(0, DB::table('provider_reviews')->where('driver_id', $provider->id)->count());
    }

    private function createSchema(string $table, callable $callback): void
    {
        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, $callback);
        $this->createdTables[] = $table;
    }

    private function newUser(array $overrides = []): User
    {
        $data = array_merge([
            'merchant_id' => 1,
            'user_merchant_id' => 1,
            'first_name' => 'Customer',
            'last_name' => 'Demo',
            'UserPhone' => '+260971000001',
            'email' => 'customer.' . Str::random(8) . '@example.test',
            'password' => bcrypt('Password123!'),
            'PhoneVerified' => '1',
            'signup_status' => 2,
            'UserStatus' => '1',
            'user_delete' => null,
            'unique_number' => Str::random(12),
            'ReferralCode' => Str::random(8),
            'country_area_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);

        return User::findOrFail($this->insertFiltered('users', $data));
    }

    private function newProvider(string $firstName, string $headline): Driver
    {
        $this->providerSequence++;

        $data = [
            'merchant_driver_id' => Str::random(8),
            'merchant_id' => 1,
            'first_name' => $firstName,
            'last_name' => 'Provider',
            'email' => Str::lower(Str::slug($firstName)) . '.' . Str::random(8) . '@example.test',
            'password' => bcrypt('Password123!'),
            'phoneNumber' => '+2609710' . str_pad((string) (10000 + $this->providerSequence), 5, '0', STR_PAD_LEFT),
            'profile_image' => '',
            'rating' => 4.8,
            'total_trips' => 12,
            'driver_admin_status' => 1,
            'driver_delete' => 0,
            'provider_service_lat' => null,
            'provider_service_lng' => null,
            'provider_headline' => $headline,
            'provider_bio' => 'Trusted service provider.',
            'provider_verified_badge' => 'Verified',
            'provider_reliability_score' => 96,
            'country_area_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        return Driver::findOrFail($this->insertFiltered('drivers', $data));
    }

    private function insertFiltered(string $table, array $data): int
    {
        foreach ($data as $column => $value) {
            if (!Schema::hasColumn($table, $column)) {
                unset($data[$column]);
            }
        }

        return (int) DB::table($table)->insertGetId($data);
    }

    private function engagementData(Driver $provider): array
    {
        return [
            'provider_id' => $provider->id,
            'service_type_id' => 42,
            'segment_id' => 1,
            'description' => 'Fix the kitchen socket.',
            'job_location' => 'Lusaka',
            'job_latitude' => -15.4167,
            'job_longitude' => 28.2833,
            'shortlist' => [],
        ];
    }

    private function completedBooking(
        WebEngagementService $engagements,
        ProviderJobLifecycleService $lifecycle,
        Driver $provider,
        User $user
    ): Booking {
        $booking = $engagements->create($this->engagementData($provider), $user);
        $accepted = $lifecycle->transition($provider, $booking, 'accept', null, ['eta_minutes' => 25]);
        $arrived = $lifecycle->transition($provider, $accepted, 'arrived', null, [
            'lat' => -15.4168,
            'lng' => 28.2834,
        ]);
        $started = $lifecycle->transition($provider, $arrived, 'started');
        $completed = $lifecycle->transition($provider, $started, 'completed');

        return $engagements->confirm($completed->fresh(), $user);
    }

    private function putMeta(Booking $booking, array $meta): void
    {
        $raw = $booking->additional_information;
        $raw = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        foreach ($meta as $key => $value) {
            $raw[$key] = array_replace((array) ($raw[$key] ?? []), (array) $value);
        }

        $booking->additional_information = json_encode($raw);
        $booking->save();
    }

    private function engagementMeta(Booking $booking): array
    {
        $raw = $booking->additional_information;
        $raw = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        return (array) ($raw['web_engagement'] ?? []);
    }
}
