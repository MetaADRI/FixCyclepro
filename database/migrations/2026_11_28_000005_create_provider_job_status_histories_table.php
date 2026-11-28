<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('provider_job_status_histories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('booking_id')->index();
            $table->unsignedInteger('driver_id')->nullable()->index();
            $table->unsignedInteger('from_status')->nullable();
            $table->unsignedInteger('to_status');
            $table->string('actor_type', 40)->nullable(); // system/customer/provider/admin
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('note')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamp('occurred_at')->nullable()->index();
            $table->timestamps();

            $table->foreign('booking_id')->references('id')->on('bookings')->onDelete('CASCADE');
            $table->foreign('driver_id')->references('id')->on('drivers')->onDelete('SET NULL');
        });
    }

    public function down()
    {
        Schema::dropIfExists('provider_job_status_histories');
    }
};
