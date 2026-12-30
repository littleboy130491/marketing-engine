<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('insights', function (Blueprint $table) {
            $table->string('lifespan')->nullable();
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();
            $table->string('holds_while')->nullable();
            $table->date('review_at')->nullable()->index();
            // No foreign key: SQLite would rebuild the table for it. Insights are never deleted, and the ID is validated.
            $table->unsignedBigInteger('supersedes_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('insights', function (Blueprint $table) {
            $table->dropIndex(['review_at']);
            $table->dropIndex(['supersedes_id']);
            $table->dropColumn(['lifespan', 'period_from', 'period_to', 'holds_while', 'review_at', 'supersedes_id']);
        });
    }
};
