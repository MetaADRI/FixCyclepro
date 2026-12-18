<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('web_contact_reveals')) {
            Schema::create('web_contact_reveals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('booking_id');
                $table->unsignedBigInteger('user_id');
                $table->unsignedInteger('driver_id');
                $table->string('phone_last4', 4)->nullable();
                $table->string('ip', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->timestamps();
                $table->index(['booking_id', 'created_at']);
                $table->index(['user_id', 'created_at']);
                $table->index('driver_id');
            });
        }

        if (!Schema::hasTable('web_customer_notifications')) {
            Schema::create('web_customer_notifications', function (Blueprint $table) {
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
                $table->index(['user_id', 'created_at']);
                $table->index(['user_id', 'read_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('web_customer_notifications');
        Schema::dropIfExists('web_contact_reveals');
    }
};
