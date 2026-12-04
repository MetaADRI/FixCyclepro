<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('provider_reviews', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('booking_id')->index();
            $table->unsignedInteger('driver_id')->index();
            $table->unsignedInteger('user_id')->index();
            $table->unsignedTinyInteger('rating');
            $table->text('review')->nullable();
            $table->text('provider_reply')->nullable();
            $table->timestamp('provider_replied_at')->nullable();
            $table->boolean('is_visible')->default(true)->index();
            $table->timestamps();

            $table->unique('booking_id'); // one review per confirmed completed job
            $table->foreign('booking_id')->references('id')->on('bookings')->onDelete('CASCADE');
            $table->foreign('driver_id')->references('id')->on('drivers')->onDelete('CASCADE');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('CASCADE');
        });

        Schema::create('provider_credibility_scores', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('driver_id')->unique();
            $table->decimal('average_rating', 4, 2)->default(0);
            $table->decimal('bayesian_rating', 4, 2)->default(0);
            $table->unsignedInteger('ratings_count')->default(0);
            $table->unsignedInteger('completed_jobs_count')->default(0);
            $table->unsignedInteger('cancelled_jobs_count')->default(0);
            $table->decimal('completion_rate', 5, 2)->default(0);
            $table->unsignedInteger('response_rate')->default(0);
            $table->string('badge', 40)->nullable()->index();
            $table->timestamp('last_calculated_at')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamps();

            $table->foreign('driver_id')->references('id')->on('drivers')->onDelete('CASCADE');
        });
    }

    public function down()
    {
        Schema::dropIfExists('provider_credibility_scores');
        Schema::dropIfExists('provider_reviews');
    }
};
