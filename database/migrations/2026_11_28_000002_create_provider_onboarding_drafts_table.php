<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('provider_onboarding_drafts', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('driver_id')->index();
            $table->string('current_step', 60)->default('basic_profile');
            $table->json('payload_json')->nullable();
            $table->unsignedTinyInteger('completeness_percent')->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('last_saved_at')->nullable();
            $table->timestamps();

            $table->foreign('driver_id')->references('id')->on('drivers')->onUpdate('RESTRICT')->onDelete('CASCADE');
            $table->unique('driver_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('provider_onboarding_drafts');
    }
};
