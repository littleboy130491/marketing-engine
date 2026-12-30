<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One company per installation, so one connection. Connecting again replaces it and keeps the data.
        Schema::create('google_connections', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // oauth or service_account
            $table->string('email')->nullable();
            $table->text('refresh_token')->nullable(); // encrypted
            $table->text('error')->nullable();
            $table->timestamps();
        });
        Schema::create('google_sources', function (Blueprint $table) {
            $table->id();
            $table->string('service'); // search_console or analytics
            $table->string('external_id');
            $table->string('name');
            $table->string('timezone')->default('UTC');
            $table->boolean('active')->default(true);
            $table->date('data_from')->nullable();
            $table->date('data_to')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
            $table->unique(['service', 'external_id']);
        });
        Schema::create('google_daily', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained('google_sources')->cascadeOnDelete();
            $table->string('report');
            $table->date('date');
            $table->string('label', 1000)->default('');
            $table->unsignedInteger('clicks')->nullable();
            $table->unsignedInteger('impressions')->nullable();
            $table->double('position')->nullable();
            $table->unsignedInteger('sessions')->nullable();
            $table->unsignedInteger('engaged_sessions')->nullable();
            $table->double('key_events')->nullable();
            $table->index(['source_id', 'report', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_daily');
        Schema::dropIfExists('google_sources');
        Schema::dropIfExists('google_connections');
    }
};
