<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('google_sources', function (Blueprint $table) {
            $table->string('manager_id')->nullable(); // the Google Ads manager account that gives access
            $table->string('currency', 3)->nullable();
        });
        Schema::table('google_daily', function (Blueprint $table) {
            $table->double('cost')->nullable();
            $table->double('conversions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('google_sources', fn (Blueprint $table) => $table->dropColumn(['manager_id', 'currency']));
        Schema::table('google_daily', fn (Blueprint $table) => $table->dropColumn(['cost', 'conversions']));
    }
};
