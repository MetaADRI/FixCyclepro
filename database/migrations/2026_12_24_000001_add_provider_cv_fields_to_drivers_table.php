<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddProviderCvFieldsToDriversTable extends Migration
{
    public function up()
    {
        Schema::table('drivers', function (Blueprint $table) {
            if (!Schema::hasColumn('drivers', 'years_experience')) {
                $table->unsignedTinyInteger('years_experience')->nullable()->after('provider_bio');
            }
            if (!Schema::hasColumn('drivers', 'provider_skills')) {
                $table->text('provider_skills')->nullable()->after('years_experience');
            }
            if (!Schema::hasColumn('drivers', 'provider_headline')) {
                $table->string('provider_headline')->nullable()->after('provider_skills');
            }
            if (!Schema::hasColumn('drivers', 'provider_verified_badge')) {
                $table->string('provider_verified_badge')->nullable()->after('provider_headline');
            }
            if (!Schema::hasColumn('drivers', 'provider_reliability_score')) {
                $table->decimal('provider_reliability_score', 10, 1)->nullable()->after('provider_verified_badge');
            }
            if (!Schema::hasColumn('drivers', 'languages_known')) {
                $table->text('languages_known')->nullable()->after('provider_reliability_score');
            }
        });
    }

    public function down()
    {
        Schema::table('drivers', function (Blueprint $table) {
            foreach (['years_experience', 'provider_skills'] as $column) {
                if (Schema::hasColumn('drivers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
}
