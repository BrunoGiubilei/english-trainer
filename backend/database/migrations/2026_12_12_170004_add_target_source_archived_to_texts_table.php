<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('texts', function (Blueprint $table) {
            $table->foreignId('target_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('source', 20)->default('seed')->after('kind'); // seed | ai | user
            $table->boolean('is_archived')->default(false)->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('texts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('target_id');
            $table->dropColumn(['source', 'is_archived']);
        });
    }
};
