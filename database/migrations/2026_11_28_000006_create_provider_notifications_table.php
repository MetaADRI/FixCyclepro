<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('provider_notifications', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('driver_id')->index();
            $table->unsignedInteger('booking_id')->nullable()->index();
            $table->string('type', 80)->index();
            $table->string('title');
            $table->text('body')->nullable();
            $table->json('data_json')->nullable();
            $table->timestamp('read_at')->nullable()->index();
            $table->string('channel_status_json')->nullable(); // tracks email/sms/push sent where configured
            $table->timestamps();

            $table->foreign('driver_id')->references('id')->on('drivers')->onDelete('CASCADE');
            $table->foreign('booking_id')->references('id')->on('bookings')->onDelete('SET NULL');
        });
    }

    public function down()
    {
        Schema::dropIfExists('provider_notifications');
    }
};

