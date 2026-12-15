<?php

namespace Tests\Feature;

use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use MongoDB\Driver\Exception\BulkWriteException;
use MongoDB\Laravel\Schema\Blueprint;
use Tests\TestCase;

/**
 * The suite doesn't migrate and caches in memory, so this runs the cache migrations on the test
 * database and uses the real MongoDB cache store. It drops everything it touches afterwards.
 */
class CacheMigrationTest extends TestCase
{
    private const CREATE_MIGRATION = 'database/migrations/0001_01_01_000001_create_cache_table.php';

    private const FIX_MIGRATION = 'database/migrations/2026_12_15_100000_drop_key_indexes_from_cache_collections.php';

    protected function setUp(): void
    {
        parent::setUp();
        $this->dropCollections();
    }

    protected function tearDown(): void
    {
        $this->dropCollections();
        parent::tearDown();
    }

    private function dropCollections(): void
    {
        Schema::connection('mongodb')->dropIfExists('cache');
        Schema::connection('mongodb')->dropIfExists('cache_locks');
        Schema::connection('mongodb')->dropIfExists('migrations');
    }

    private function migrate(string ...$paths): void
    {
        $this->artisan('migrate', [
            '--database' => 'mongodb',
            '--path' => array_map(base_path(...), $paths),
            '--realpath' => true,
        ])->assertSuccessful();
    }

    /**
     * @return array<int, string>
     */
    private function indexNames(string $collection): array
    {
        $names = [];
        foreach (DB::connection('mongodb')->getCollection($collection)->listIndexes() as $index) {
            $names[] = $index->getName();
        }

        sort($names);

        return $names;
    }

    private function mongoCache(): Repository
    {
        return Cache::store('mongodb');
    }

    private function assertCacheWorks(): void
    {
        $cache = $this->mongoCache();

        $this->assertTrue($cache->put('first', 'one', 60));
        $this->assertTrue($cache->put('second', 'two', 60));
        $this->assertSame('one', $cache->get('first'));
        $this->assertSame('two', $cache->get('second'));

        $roomA = $cache->lock('room:a', 10);
        $roomB = $cache->lock('room:b', 10);
        $this->assertTrue($roomA->get());
        $this->assertTrue($roomB->get());
        $roomA->release();
        $roomB->release();

        $limiter = new RateLimiter($cache);
        $limiter->hit('login:ana');
        $limiter->hit('login:ana');
        $limiter->hit('login:ben');
        $this->assertSame(2, $limiter->attempts('login:ana'));
        $this->assertSame(1, $limiter->attempts('login:ben'));
    }

    public function test_fresh_install_has_no_key_index_and_the_cache_works(): void
    {
        $this->migrate(self::CREATE_MIGRATION, self::FIX_MIGRATION);

        $this->assertSame(['_id_', 'expires_at_1'], $this->indexNames('cache'));
        $this->assertSame(['_id_', 'expires_at_1'], $this->indexNames('cache_locks'));
        $this->assertCacheWorks();
    }

    public function test_existing_key_indexes_are_dropped_and_the_cache_works_again(): void
    {
        // What the original migration left on production databases.
        foreach (['cache', 'cache_locks'] as $collection) {
            Schema::connection('mongodb')->create($collection, function (Blueprint $table) {
                $table->string('key')->primary();
            });
        }
        $this->assertContains('key_1', $this->indexNames('cache'));
        $this->mongoCache()->put('first', 'one', 60);

        try {
            $this->mongoCache()->put('second', 'two', 60);
            $this->fail('Expected the unique key index to reject a second cache entry.');
        } catch (BulkWriteException $exception) {
            $this->assertStringContainsString('key_1', $exception->getMessage());
        }

        $this->migrate(self::FIX_MIGRATION);

        $this->assertSame(['_id_', 'expires_at_1'], $this->indexNames('cache'));
        $this->assertSame(['_id_', 'expires_at_1'], $this->indexNames('cache_locks'));
        $this->assertCacheWorks();
    }

    public function test_the_fix_migration_can_run_twice(): void
    {
        $this->migrate(self::CREATE_MIGRATION, self::FIX_MIGRATION);

        (require base_path(self::FIX_MIGRATION))->up();

        $this->assertSame(['_id_', 'expires_at_1'], $this->indexNames('cache'));
        $this->assertSame(['_id_', 'expires_at_1'], $this->indexNames('cache_locks'));
    }
}
