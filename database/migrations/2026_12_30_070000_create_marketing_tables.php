<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $t) {
            $t->id();
            foreach (['name', 'offer', 'audience', 'advantage', 'proof', 'market'] as $field) {
                $t->text($field)->nullable();
            }
            $t->timestamps();
        });
        Schema::create('accounts', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 15);
            $t->string('company');
            $t->string('stage', 20)->default('New');
            $t->string('email')->nullable();
            $t->unique(['kind', 'email']);
            $t->unique(['kind', 'company']);
            $t->index(['kind', 'stage']);
            foreach (['website', 'contact', 'condition', 'need', 'goal', 'strategy', 'channel', 'offer', 'strength', 'weakness', 'gap', 'evidence', 'consent'] as $field) {
                $t->text($field)->nullable();
            }
            $t->timestamp('consented_at')->nullable();
            $t->timestamps();
        });
        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('channel', 10);
            $t->string('subject');
            $t->text('body');
            $t->timestamp('launched_at')->nullable();
            $t->timestamps();
        });
        Schema::create('deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('campaign_id')->constrained();
            $t->foreignId('account_id')->constrained();
            $t->string('email');
            $t->string('token', 64)->unique();
            $t->text('subject');
            $t->text('body');
            $t->string('status')->default('queued')->index();
            $t->timestamps();
            $t->unique(['campaign_id', 'email']);
        });
        Schema::create('suppressions', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['suppressions', 'deliveries', 'campaigns', 'accounts', 'businesses'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
