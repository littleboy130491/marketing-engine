<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('performance_daily', function (Blueprint $table) {
            $table->unsignedInteger('events')->nullable();
            $table->string('detail', 1000)->default(''); // where the event in label came from
        });
        // Until now only key events were kept. The next sync reads the history again, a month at a time.
        foreach (DB::table('performance_sources')->where('service', 'analytics')->whereNotNull('data_to')->get() as $source) {
            DB::table('performance_sources')->where('id', $source->id)->update(['data_from' => max($source->data_from, Carbon::parse($source->data_to)->subDays(5)->toDateString())]);
        }
    }

    public function down(): void
    {
        DB::table('performance_daily')->whereIn('report', ['event_source', 'event_page', 'channel', 'device', 'city'])->delete();
        Schema::table('performance_daily', fn (Blueprint $table) => $table->dropColumn(['events', 'detail']));
    }
};
