<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insights', function (Blueprint $table) {
            $this->common($table);
            $table->text('finding');
            $table->text('relevance');
            $table->text('evidence')->nullable();
            $table->text('recommendation')->nullable();
            $table->string('confidence')->nullable();
            $table->date('observed_on')->nullable();
        });
        Schema::create('content_ideas', function (Blueprint $table) {
            $this->common($table);
            $table->foreignId('insight_id')->nullable()->constrained()->restrictOnDelete();
            $table->text('angle');
            $table->text('outline')->nullable();
            $table->text('objective')->nullable();
            $table->string('format')->nullable();
            $table->string('channel')->nullable();
            $table->string('cta')->nullable();
            $table->date('target_date')->nullable();
        });
    }

    private function common(Blueprint $table): void
    {
        $table->id();
        $table->string('title', 250);
        $table->string('segment')->nullable()->index();
        $table->string('topic')->nullable()->index();
        $table->string('status')->nullable()->index();
        $table->json('links')->nullable();
        $table->json('additional_fields')->nullable();
        $table->timestamps();
    }

    public function down(): void
    {
        Schema::dropIfExists('content_ideas');
        Schema::dropIfExists('insights');
    }
};
