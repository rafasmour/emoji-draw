<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    protected $connection = 'mongodb';

    private const COLLECTIONS = ['cache', 'cache_locks'];

    /**
     * The original cache migration put a unique `key_1` index on both collections, but MongoStore and
     * MongoLock never write `key`, so every document has key: null and the second write failed (E11000).
     * Drop it where it exists, and let MongoDB delete expired entries and abandoned locks itself.
     * Safe to run again and on databases that never had the index.
     */
    public function up(): void
    {
        foreach (self::COLLECTIONS as $collection) {
            Schema::table($collection, function (Blueprint $table) {
                // Both check the collection's listIndexes() first.
                $table->dropIndexIfExists('key_1');

                if (! $table->hasIndex('expires_at_1')) {
                    $table->expire('expires_at', 0);
                }
            });
        }
    }

    /**
     * The `key` index is not restored: it was never valid for the MongoDB cache store.
     */
    public function down(): void
    {
        foreach (self::COLLECTIONS as $collection) {
            Schema::table($collection, function (Blueprint $table) {
                $table->dropIndexIfExists('expires_at_1');
            });
        }
    }
};
