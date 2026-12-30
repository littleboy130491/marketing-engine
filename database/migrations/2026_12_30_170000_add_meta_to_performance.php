<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['google_connections' => 'performance_connections', 'google_sources' => 'performance_sources', 'google_daily' => 'performance_daily'];

    public function up(): void
    {
        // No longer only Google.
        foreach (self::TABLES as $old => $new) {
            Schema::rename($old, $new);
        }
        Schema::table('performance_connections', fn (Blueprint $table) => $table->renameColumn('refresh_token', 'secret'));
        Schema::table('performance_connections', function (Blueprint $table) {
            $table->string('provider')->default('google'); // one connection per provider
            $table->date('expires_on')->nullable();
            $table->text('missing')->nullable(); // permissions the token lacks
        });
        Schema::table('performance_daily', function (Blueprint $table) {
            foreach (['views', 'reach', 'interactions', 'profile_views', 'followers'] as $column) {
                $table->unsignedBigInteger($column)->nullable();
            }
        });
        // Posts are kept with their figures so far, not per day: that is how Meta counts them.
        Schema::create('performance_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained('performance_sources')->cascadeOnDelete();
            $table->string('external_id');
            $table->timestamp('published_at');
            $table->string('type')->nullable();
            $table->text('text')->nullable();
            $table->string('url', 1000)->nullable();
            foreach (['views', 'reach', 'interactions', 'likes', 'comments', 'shares', 'saves', 'clicks'] as $column) {
                $table->unsignedBigInteger($column)->nullable();
            }
            $table->timestamps();
            $table->unique(['source_id', 'external_id']);
            $table->index(['source_id', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_posts');
        Schema::table('performance_daily', fn (Blueprint $table) => $table->dropColumn(['views', 'reach', 'interactions', 'profile_views', 'followers']));
        Schema::table('performance_connections', fn (Blueprint $table) => $table->dropColumn(['provider', 'expires_on', 'missing']));
        Schema::table('performance_connections', fn (Blueprint $table) => $table->renameColumn('secret', 'refresh_token'));
        foreach (self::TABLES as $old => $new) {
            Schema::rename($new, $old);
        }
    }
};
