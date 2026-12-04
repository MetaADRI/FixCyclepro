<?php

namespace Tests\Feature\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Services\Provider\ProviderJobStateService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProviderJobStateServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMinimalSchema();
    }

    private function setUpMinimalSchema(): void
    {
        Schema::dropIfExists('provider_job_status_histories');
        Schema::dropIfExists('bookings');

        Schema::create('bookings', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('merchant_id')->nullable();
            $table->unsignedInteger('merchant_booking_id')->nullable();
            $table->unsignedInteger('driver_id')->nullable();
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

    private function createBooking(int $status = ProviderJobStatus::REQUESTED): Booking
    {
        $booking = new Booking();
        $booking->driver_id = 1;
        $booking->booking_status = $status;
        $booking->booking_status_history = json_encode([]);
        $booking->save();
        return $booking;
    }

    public function test_valid_transition_updates_booking_and_writes_history(): void
    {
        $booking = $this->createBooking(ProviderJobStatus::REQUESTED);
        $service = new ProviderJobStateService();

        $updated = $service->transition($booking, ProviderJobStatus::ACCEPTED, [], [
            'actor_type' => 'provider',
            'actor_id' => 7,
            'note' => 'accepted',
        ]);

        $this->assertSame(ProviderJobStatus::ACCEPTED, (int) $updated->booking_status);
        $history = json_decode($updated->booking_status_history, true);
        $this->assertCount(1, $history);
        $this->assertSame(ProviderJobStatus::REQUESTED, $history[0]['from']);
        $this->assertSame(ProviderJobStatus::ACCEPTED, $history[0]['to']);

        $row = DB::table('provider_job_status_histories')->where('booking_id', $booking->id)->first();
        $this->assertNotNull($row);
        $this->assertSame('provider', $row->actor_type);
    }

    public function test_invalid_transition_is_rejected(): void
    {
        $booking = $this->createBooking(ProviderJobStatus::COMPLETED);
        $service = new ProviderJobStateService();

        $this->expectException(ValidationException::class);
        $service->transition($booking, ProviderJobStatus::STARTED);
    }

    public function test_terminal_state_rejects_forward_transition(): void
    {
        $booking = $this->createBooking(ProviderJobStatus::USER_CANCELLED);
        $service = new ProviderJobStateService();

        $this->expectException(ValidationException::class);
        $service->transition($booking, ProviderJobStatus::ACCEPTED);
    }

    public function test_same_status_is_idempotent(): void
    {
        $booking = $this->createBooking(ProviderJobStatus::ACCEPTED);
        $service = new ProviderJobStateService();
        $updated = $service->transition($booking, ProviderJobStatus::ACCEPTED);
        $this->assertSame(ProviderJobStatus::ACCEPTED, (int) $updated->booking_status);
    }
}
