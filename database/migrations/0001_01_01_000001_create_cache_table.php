<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'mongodb';

    /**
     * Run the migrations.
     *
     * The MongoDB cache store and its locks key documents by `_id` and keep the expiry in `expires_at`,
     * so there is no `key` field to index: a unique index on it rejects the second entry (key: null).
     * The expiry TTL indexes are added by 2026_12_15_100000_drop_key_indexes_from_cache_collections.
     */
    public function up(): void
    {
        Schema::create('cache');
        Schema::create('cache_locks');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
    }
};
