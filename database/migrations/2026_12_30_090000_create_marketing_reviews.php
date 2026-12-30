<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_reviews', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);
            $t->unsignedBigInteger('record_id')->nullable();
            $t->string('subject');
            $t->string('status', 20)->default('pending')->index();
            $t->string('pending_key', 64)->nullable()->unique();
            $t->json('original');
            $t->json('changes');
            $t->json('approved')->nullable();
            $t->text('reason');
            $t->text('feedback')->nullable();
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('agent');
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_reviews');
    }
};
