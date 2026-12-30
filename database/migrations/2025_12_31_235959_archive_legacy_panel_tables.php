<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('sunrice_settings', 'value')) {
            Schema::rename('sunrice_settings', 'legacy_cms_settings');
            // SQLite shares index names across tables.
            Schema::table('legacy_cms_settings', function (Blueprint $table) {
                $table->dropUnique('sunrice_settings_key_unique');
                $table->unique('key', 'legacy_cms_settings_key_unique');
            });
        }
        if (Schema::hasColumn('sunrice_kept_edits', 'model_id')) {
            Schema::rename('sunrice_kept_edits', 'legacy_cms_kept_edits');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('legacy_cms_settings')) {
            Schema::table('legacy_cms_settings', function (Blueprint $table) {
                $table->dropUnique('legacy_cms_settings_key_unique');
                $table->unique('key', 'sunrice_settings_key_unique');
            });
            Schema::rename('legacy_cms_settings', 'sunrice_settings');
        }
        if (Schema::hasTable('legacy_cms_kept_edits')) {
            Schema::rename('legacy_cms_kept_edits', 'sunrice_kept_edits');
        }
    }
};
