<?php

namespace Tests\Feature\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Services\Provider\ProviderJobStateService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProviderJobStateConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('provider_job_status_histories');
        Schema::dropIfExists('bookings');
        Schema::create('bookings', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('driver_id')->nullable();
            $table->unsignedInteger('merchant_booking_id')->nullable();
            $table->integer('booking_status')->nullable();
            $table->text('booking_status_history')->nullable();
            $table->timestamps();
        });
        Schema::create('provider_job_status_histories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('booking_id');
            $table->unsignedInteger('driver_id')->nullable();
            $table->unsignedInteger('from_status')->nullable();
            $table->unsignedInteger('to_status');
            $table->string('actor_type', 40)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('note')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_second_transition_rejected_when_state_already_moved(): void
    {
        $booking = new Booking();
        $booking->driver_id = 1;
        $booking->booking_status = ProviderJobStatus::REQUESTED;
        $booking->booking_status_history = json_encode([]);
        $booking->save();

        $service = new ProviderJobStateService();
        $service->transition($booking, ProviderJobStatus::ACCEPTED);

        $stale = Booking::find($booking->id);
        $this->expectException(ValidationException::class);
        // REQUESTED->EXPIRED would be valid from stale in-memory perspective, but locked row is ACCEPTED;
        // service must reject because ACCEPTED->EXPIRED is not allowed.
        $stale->booking_status = ProviderJobStatus::REQUESTED;
        $service->transition($stale, ProviderJobStatus::EXPIRED);
    }
}
