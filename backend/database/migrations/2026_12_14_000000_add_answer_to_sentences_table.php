<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sentences', function (Blueprint $table) {
            // Resposta esperada (modelo) para perguntas de entrevista.
            $table->text('answer_en')->nullable()->after('en');
            // Dica curta em português para montar a resposta.
            $table->text('tips_pt')->nullable()->after('answer_en');
        });
    }

    public function down(): void
    {
        Schema::table('sentences', function (Blueprint $table) {
            $table->dropColumn(['answer_en', 'tips_pt']);
        });
    }
};
