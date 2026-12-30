<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FIELDS = [
        'businesses' => ['segment', 'location', 'buyer', 'trigger_events', 'must_have', 'avoid', 'substitute', 'promise', 'objection', 'entry_offer', 'currency', 'revenue_goal', 'deal_value', 'close_rate', 'budget', 'capacity', 'search_terms'],
        'accounts' => ['segment', 'role', 'fit', 'pain', 'timing', 'authority', 'funding', 'trigger_event', 'impact', 'alternative', 'objection', 'angle', 'next_action', 'source', 'decision_process', 'positioning', 'pricing', 'acquisition', 'proof_points', 'conversion_path', 'counter_move'],
        'campaigns' => ['segment', 'hypothesis', 'objective', 'cta', 'variant', 'metric', 'target', 'spend_limit', 'decision_rule', 'destination'],
    ];

    public function up(): void
    {
        foreach (self::FIELDS as $name => $fields) {
            Schema::table($name, function (Blueprint $table) use ($name, $fields) {
                foreach ($fields as $key) {
                    $table->text($key)->nullable();
                }
                if ($name === 'accounts') {
                    $table->date('follow_up')->nullable()->index();
                }
                if ($name === 'campaigns') {
                    $table->json('outcomes')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::FIELDS as $name => $fields) {
            Schema::table($name, function (Blueprint $table) use ($name, $fields) {
                if ($name === 'accounts') {
                    $table->dropIndex(['follow_up']);
                    $fields[] = 'follow_up';
                }
                if ($name === 'campaigns') {
                    $fields[] = 'outcomes';
                }
                $table->dropColumn($fields);
            });
        }
    }
};
