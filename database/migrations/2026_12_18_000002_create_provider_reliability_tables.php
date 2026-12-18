<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('provider_no_show_reports')) {
            Schema::create('provider_no_show_reports', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('booking_id')->unique();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedInteger('driver_id')->index();
                $table->text('reason')->nullable();
                $table->string('status', 30)->default('pending')->index();
                $table->text('provider_response')->nullable();
                $table->timestamp('provider_responded_at')->nullable();
                $table->timestamp('response_due_at')->nullable()->index();
                $table->boolean('reported_arrival')->default(false);
                $table->boolean('reporter_flagged')->default(false);
                $table->timestamp('resolved_at')->nullable();
                $table->unsignedBigInteger('resolved_by')->nullable();
                $table->text('resolution_note')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('provider_penalties')) {
            Schema::create('provider_penalties', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('driver_id')->index();
                $table->unsignedBigInteger('booking_id')->nullable()->index();
                $table->unsignedBigInteger('no_show_report_id')->nullable()->index();
                $table->unsignedBigInteger('review_id')->nullable()->index();
                $table->string('type', 40)->index();
                $table->unsignedTinyInteger('stars')->nullable();
                $table->text('reason');
                $table->string('status', 20)->default('active')->index();
                $table->text('appeal_note')->nullable();
                $table->timestamp('appealed_at')->nullable();
                $table->timestamp('reversed_at')->nullable();
                $table->unsignedBigInteger('reversed_by')->nullable();
                $table->text('reversal_note')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('provider_reliability_events')) {
            Schema::create('provider_reliability_events', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('driver_id')->index();
                $table->unsignedBigInteger('booking_id')->nullable();
                $table->string('event_type', 40)->index();
                $table->unsignedTinyInteger('severity')->default(0);
                $table->unsignedInteger('minutes_value')->nullable();
                $table->json('meta_json')->nullable();
                $table->timestamp('occurred_at')->index();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamp('reversed_at')->nullable();
                $table->timestamps();

                $table->unique(['booking_id', 'event_type']);
            });
        }

        if (Schema::hasTable('provider_reviews')) {
            $reviewColumns = [
                'original_rating' => fn (Blueprint $table) => $table->unsignedTinyInteger('original_rating')->nullable(),
                'rating_reason' => fn (Blueprint $table) => $table->text('rating_reason')->nullable(),
                'rating_tags' => fn (Blueprint $table) => $table->json('rating_tags')->nullable(),
                'source' => fn (Blueprint $table) => $table->string('source', 30)->default('customer')->index(),
                'penalty_type' => fn (Blueprint $table) => $table->string('penalty_type', 40)->nullable(),
                'penalty_id' => fn (Blueprint $table) => $table->unsignedBigInteger('penalty_id')->nullable()->index(),
                'penalty_applied_at' => fn (Blueprint $table) => $table->timestamp('penalty_applied_at')->nullable(),
                'penalty_reversed_at' => fn (Blueprint $table) => $table->timestamp('penalty_reversed_at')->nullable(),
                'penalty_reversed_by' => fn (Blueprint $table) => $table->unsignedBigInteger('penalty_reversed_by')->nullable(),
                'is_auto' => fn (Blueprint $table) => $table->boolean('is_auto')->default(false),
            ];

            Schema::table('provider_reviews', function (Blueprint $table) use ($reviewColumns) {
                foreach ($reviewColumns as $column => $callback) {
                    if (!Schema::hasColumn('provider_reviews', $column)) {
                        $callback($table);
                    }
                }
            });

            $this->addRatingCheckConstraint();
        }

        if (Schema::hasTable('booking_ratings') && !Schema::hasColumn('booking_ratings', 'provider_review_id')) {
            Schema::table('booking_ratings', function (Blueprint $table) {
                $table->unsignedBigInteger('provider_review_id')->nullable()->index();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('provider_reliability_events');
        Schema::dropIfExists('provider_penalties');
        Schema::dropIfExists('provider_no_show_reports');

        if (Schema::hasTable('provider_reviews')) {
            Schema::table('provider_reviews', function (Blueprint $table) {
                foreach (['original_rating', 'rating_reason', 'rating_tags', 'source', 'penalty_type', 'penalty_id', 'penalty_applied_at', 'penalty_reversed_at', 'penalty_reversed_by', 'is_auto'] as $column) {
                    if (Schema::hasColumn('provider_reviews', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('booking_ratings') && Schema::hasColumn('booking_ratings', 'provider_review_id')) {
            Schema::table('booking_ratings', function (Blueprint $table) {
                $table->dropColumn('provider_review_id');
            });
        }
    }

    private function addRatingCheckConstraint(): void
    {
        $driver = DB::getDriverName();
        $name = 'provider_reviews_rating_range_check';

        if ($driver === 'pgsql') {
            $exists = DB::select("SELECT 1 FROM pg_constraint WHERE conname = ?", [$name]);
            if (empty($exists)) {
                DB::statement("ALTER TABLE provider_reviews ADD CONSTRAINT {$name} CHECK (rating >= 1 AND rating <= 5)");
            }
            return;
        }

        if ($driver === 'mysql') {
            $exists = DB::select(
                "SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'provider_reviews' AND CONSTRAINT_NAME = ?",
                [$name]
            );
            if (empty($exists)) {
                DB::statement("ALTER TABLE provider_reviews ADD CONSTRAINT {$name} CHECK (rating >= 1 AND rating <= 5)");
            }
        }
    }
};
