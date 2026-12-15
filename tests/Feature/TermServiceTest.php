<?php

namespace Tests\Feature;

use App\Contracts\TermServiceInterface;
use App\DataObjects\RoomSettings;
use App\Models\Term;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TermServiceTest extends TestCase
{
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

    /**
     * @param  array<int, string>  $categories
     */
    private function settings(string $difficulty = 'easy', array $categories = [], string $language = 'EN'): RoomSettings
    {
        return new RoomSettings(difficulty: $difficulty, public: true, cap: 8, rounds: 3, categories: $categories, language: $language, timeLimit: 60);
    }

    private function term(string $value, string $difficulty = 'easy', string $category = 'misc', string $language = 'EN'): void
    {
        Term::create(['value' => $value, 'difficulty' => $difficulty, 'category' => $category, 'language' => $language]);
    }

    /**
     * Pick several times, so a filter that only sometimes holds would show up.
     *
     * @param  array<int, string>  $exclude
     * @return array<int, string> the distinct terms picked
     */
    private function picks(RoomSettings $settings, array $exclude = []): array
    {
        $service = app(TermServiceInterface::class);
        $picked = [];

        for ($i = 0; $i < 15; $i++) {
            $picked[] = $service->random($settings, $exclude);
        }

        return array_values(array_unique($picked));
    }

    public function test_picks_only_terms_of_the_room_difficulty_and_language(): void
    {
        $this->term('apple', 'easy');
        $this->term('pear', 'easy');
        $this->term('night owl', 'medium');
        $this->term('lame duck', 'hard');
        $this->term('μήλο', 'easy', language: 'GR');

        $picked = $this->picks($this->settings('easy'));
        sort($picked);

        $this->assertSame(['apple', 'pear'], $picked);
        $this->assertSame(['night owl'], $this->picks($this->settings('medium')));
    }

    public function test_room_language_matches_regardless_of_case(): void
    {
        $this->term('apple', 'easy');
        $this->term('μήλο', 'easy', language: 'GR');

        $this->assertSame(['apple'], $this->picks($this->settings(language: 'en')));
        $this->assertSame(['μήλο'], $this->picks($this->settings(language: 'gr')));
    }

    public function test_picks_only_terms_from_the_room_categories(): void
    {
        $this->term('apple', 'easy', 'food');
        $this->term('cat', 'easy', 'animals');
        $this->term('house', 'easy', 'places');
        $this->term('kite', 'easy', 'objects');

        $picked = $this->picks($this->settings('easy', ['food', 'animals']));
        sort($picked);

        $this->assertSame(['apple', 'cat'], $picked);
    }

    public function test_skips_excluded_terms(): void
    {
        $this->term('apple', 'easy');
        $this->term('pear', 'easy');
        $this->term('plum', 'easy');

        $this->assertSame(['plum'], $this->picks($this->settings('easy'), ['apple', 'pear']));
    }

    public function test_drops_the_categories_before_the_difficulty(): void
    {
        $this->term('apple', 'easy', 'food');
        $this->term('night owl', 'hard', 'animals');

        // No easy animal: an easy term from another category beats a hard animal.
        $this->assertSame(['apple'], $this->picks($this->settings('easy', ['animals'])));
    }

    public function test_drops_the_difficulty_before_allowing_repeats(): void
    {
        $this->term('apple', 'easy');
        $this->term('night owl', 'medium');

        // Every easy term was used: an unused term of another difficulty beats a repeat.
        $this->assertSame(['night owl'], $this->picks($this->settings('easy'), ['apple']));
    }

    public function test_repeats_a_term_once_the_whole_pool_was_used(): void
    {
        $this->term('apple', 'easy');

        $this->assertSame(['apple'], $this->picks($this->settings('easy', ['food']), ['apple']));
    }

    public function test_falls_back_to_other_languages_when_the_room_language_has_no_terms(): void
    {
        $this->term('μήλο', 'easy', language: 'GR');

        $this->assertSame(['μήλο'], $this->picks($this->settings(language: 'EN')));
    }

    public function test_fails_clearly_when_no_terms_are_seeded(): void
    {
        try {
            app(TermServiceInterface::class)->random($this->settings());
            $this->fail('Expected picking from an empty term pool to throw.');
        } catch (HttpException $exception) {
            $this->assertSame(503, $exception->getStatusCode());
            $this->assertStringContainsString('TermSeeder', $exception->getMessage());
        }

        $this->assertSame(0, Term::query()->count());
    }
}
