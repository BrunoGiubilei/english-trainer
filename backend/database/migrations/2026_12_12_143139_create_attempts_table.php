<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sentence_id')->constrained()->cascadeOnDelete();
            $table->string('audio_path')->nullable();
            $table->text('transcript')->nullable();
            $table->decimal('score', 5, 2)->default(0);
            $table->json('diff_json')->nullable();
            $table->decimal('wpm', 6, 2)->nullable();
            $table->timestamps();

            $table->index('sentence_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempts');
    }
};
