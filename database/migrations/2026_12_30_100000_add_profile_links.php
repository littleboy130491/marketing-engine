<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->text('website')->nullable();
            $table->json('links')->nullable();
        });
        Schema::table('accounts', fn (Blueprint $table) => $table->json('links')->nullable());
    }

    public function down(): void
    {
        Schema::table('businesses', fn (Blueprint $table) => $table->dropColumn(['website', 'links']));
        Schema::table('accounts', fn (Blueprint $table) => $table->dropColumn('links'));
    }
};
