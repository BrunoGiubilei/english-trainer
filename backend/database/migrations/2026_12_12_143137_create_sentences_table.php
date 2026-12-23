<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sentences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('text_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->text('en');
            $table->timestamps();

            $table->index(['text_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sentences');
    }
};
