<?php

namespace Tests\Feature;

use App\Models\Term;
use Database\Seeders\TermSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class TermSeederTest extends TestCase
{
    /** Legacy idioms kept in their natural five-word form; every other phrase is 2–4 words. */
    private const FIVE_WORD_LEGACY = [
        'barking up the wrong tree',
        'bull in a china shop',
        'cat out of the bag',
        'once in a blue moon',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Term::query()->delete();
    }

    protected function tearDown(): void
    {
        Term::query()->delete();
        parent::tearDown();
    }

    private function dataset(): array
    {
        return json_decode(File::get(database_path('data/terms.en.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_dataset_rows_are_well_formed(): void
    {
        $terms = $this->dataset();

        $this->assertGreaterThanOrEqual(1600, count($terms));

        foreach ($terms as $term) {
            $this->assertSame(['value', 'difficulty', 'category', 'language'], array_keys($term));
            $this->assertContains($term['category'], Term::CATEGORIES, $term['value']);
            $this->assertContains($term['difficulty'], Term::DIFFICULTIES, $term['value']);
            $this->assertSame('EN', $term['language']);

            // No single words: most have their own emoji, so the turn would be one emoji.
            if (! in_array($term['value'], self::FIVE_WORD_LEGACY, true)) {
                $this->assertMatchesRegularExpression('/^[a-z]+( [a-z]+){1,3}$/', $term['value']);
            }
        }
    }

    public function test_dataset_has_no_duplicate_phrases(): void
    {
        // Guesses are compared squished and lowercased, so compare phrases the same way.
        $values = array_map(fn (array $term) => Str::of($term['value'])->squish()->lower()->value(), $this->dataset());
        $duplicates = array_keys(array_filter(array_count_values($values), fn (int $count) => $count > 1));

        $this->assertSame([], $duplicates);
    }

    public function test_every_difficulty_has_a_deep_pool(): void
    {
        // A room plays one difficulty and never repeats a phrase within a game, so each pool needs plenty of phrases.
        $terms = collect($this->dataset());

        foreach (Term::DIFFICULTIES as $difficulty) {
            $this->assertGreaterThanOrEqual(400, $terms->where('difficulty', $difficulty)->count(), $difficulty);
        }
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(TermSeeder::class);
        $count = Term::query()->count();

        $this->seed(TermSeeder::class);

        $this->assertSame(count($this->dataset()), $count);
        $this->assertSame($count, Term::query()->count());
        $this->assertGreaterThanOrEqual(1600, $count);
    }

    public function test_seeder_replaces_legacy_terms_and_drops_phrases_removed_from_the_dataset(): void
    {
        // Rows from the old inline seeder had no language, used the old categories and could be seeded twice.
        Term::create(['value' => 'night owl', 'difficulty' => 'medium', 'category' => 'animals']);
        Term::create(['value' => 'night owl', 'difficulty' => 'medium', 'category' => 'animals']);
        Term::create(['value' => 'let the cat out of the bag', 'difficulty' => 'hard', 'category' => 'animals']);
        // Seeded by an earlier deploy, since dropped from the dataset (single words are gone).
        Term::create(['value' => 'sunburn', 'difficulty' => 'easy', 'category' => 'nature', 'language' => 'EN']);
        Term::create(['value' => 'κουκουβάγια', 'difficulty' => 'easy', 'category' => 'animals', 'language' => 'GR']);

        $this->seed(TermSeeder::class);

        $nightOwl = Term::query()->where('value', 'night owl')->get();
        $this->assertCount(1, $nightOwl);
        $this->assertSame('EN', $nightOwl->first()->language);
        $this->assertSame('idioms', $nightOwl->first()->category);

        $this->assertFalse(Term::query()->where('value', 'let the cat out of the bag')->exists());
        $this->assertTrue(Term::query()->where('value', 'cat out of the bag')->exists());
        $this->assertFalse(Term::query()->where('value', 'sunburn')->exists());
        $this->assertTrue(Term::query()->where('language', 'GR')->exists());
        $this->assertSame(count($this->dataset()) + 1, Term::query()->count());
    }
}
