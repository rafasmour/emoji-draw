<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    protected $connection = 'mongodb';

    /** TermSeeder upserts ~2,000 phrases by (value, language) on every deploy. */
    public function up(): void
    {
        Schema::table('terms', function (Blueprint $table) {
            $table->index(['value', 'language'], 'value_language_index');
        });
    }

    public function down(): void
    {
        Schema::table('terms', function (Blueprint $table) {
            $table->dropIndex('value_language_index');
        });
    }
};
