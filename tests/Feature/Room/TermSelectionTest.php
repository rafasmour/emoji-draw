<?php

namespace Tests\Feature\Room;

use App\Casts\RoomStatusCast;
use App\Contracts\TermServiceInterface;
use App\DataObjects\RoomSettings;
use App\DataObjects\RoomStatus;
use App\Http\Contracts\GameServiceInterface;
use App\Jobs\RoundHandler;
use App\Models\Room;
use App\Models\Term;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TermSelectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Room::query()->delete();
        User::query()->delete();
        Term::query()->delete();
        Carbon::setTestNow('2026-01-01 00:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Room::query()->delete();
        User::query()->delete();
        Term::query()->delete();
        parent::tearDown();
    }

    /**
     * @param  array<int, User>  $players  the first player owns the room
     * @param  array<int, string>  $categories
     */
    private function makeLobby(array $players, int $rounds = 3, string $difficulty = 'easy', array $categories = []): Room
    {
        return Room::create([
            'name' => 'Term Room',
            'owner' => $players[0]->id,
            'users' => collect($players)->map(fn (User $player) => [
                'id' => $player->id,
                'name' => $player->name,
                'score' => 0,
                'guesses' => 0,
                'correct_guesses' => 0,
                'guessed' => false,
                'room_token' => null,
            ])->all(),
            'settings' => new RoomSettings(difficulty: $difficulty, public: true, cap: 8, rounds: $rounds, categories: $categories, language: 'EN', timeLimit: 60),
            'chat' => [],
            'canvas' => [],
            'kicked_users' => [],
            'status' => new RoomStatus(started: false, round: 0, time: '0', term: '', guesses: 0),
        ]);
    }

    private function reloadRoom(): Room
    {
        return Room::query()->firstOrFail();
    }

    /** Run the RoundHandler that a turn's timer would fire. */
    private function endTurn(): void
    {
        $room = $this->reloadRoom();
        (new RoundHandler($room, $room->status->turn, $room->status->time))
            ->handle(app(GameServiceInterface::class));
    }

    /**
     * A TermService stand-in that hands out "term 1", "term 2", … and records what it was asked for.
     */
    private function fakeTermService(): object
    {
        $fake = new class implements TermServiceInterface
        {
            /** @var array<int, array{settings: RoomSettings, exclude: array<int, string>}> */
            public array $calls = [];

            public function random(RoomSettings $settings, array $exclude = []): string
            {
                $this->calls[] = ['settings' => $settings, 'exclude' => $exclude];

                return 'term '.count($this->calls);
            }
        };
        $this->app->instance(TermServiceInterface::class, $fake);

        return $fake;
    }

    public function test_each_turn_asks_for_a_term_with_the_room_settings_excluding_the_ones_used(): void
    {
        Queue::fake();
        $terms = $this->fakeTermService();
        $players = User::factory()->count(3)->create()->all();
        app(GameServiceInterface::class)->start($players[0], $this->makeLobby($players, difficulty: 'hard', categories: ['food']));

        $room = $this->reloadRoom();
        $this->assertSame('term 1', $room->status->term);
        $this->assertSame(['term 1'], $room->status->usedTerms);

        $this->endTurn();
        $this->endTurn();

        $room = $this->reloadRoom();
        $this->assertSame('term 3', $room->status->term);
        $this->assertSame(['term 1', 'term 2', 'term 3'], $room->status->usedTerms);

        $this->assertCount(3, $terms->calls);
        $this->assertSame([[], ['term 1'], ['term 1', 'term 2']], array_column($terms->calls, 'exclude'));
        foreach ($terms->calls as $call) {
            $this->assertSame('hard', $call['settings']->difficulty);
            $this->assertSame(['food'], $call['settings']->categories);
            $this->assertSame('EN', $call['settings']->language);
        }
    }

    public function test_a_game_never_repeats_a_term_while_unused_ones_match(): void
    {
        Queue::fake();
        foreach (['apple', 'pear', 'plum', 'kiwi', 'lime', 'fig'] as $value) {
            Term::factory()->create(['value' => $value, 'difficulty' => 'medium', 'category' => 'food']);
        }
        Term::factory()->create(['value' => 'night owl', 'difficulty' => 'hard', 'category' => 'food']);
        Term::factory()->create(['value' => 'cat', 'difficulty' => 'medium', 'category' => 'animals']);
        $players = User::factory()->count(3)->create()->all();
        app(GameServiceInterface::class)->start($players[0], $this->makeLobby($players, rounds: 2, difficulty: 'medium', categories: ['food']));

        $played = [];
        for ($i = 0; $i < 10 && $this->reloadRoom()->status->started; $i++) {
            $played[] = $this->reloadRoom()->status->term;
            $this->endTurn();
        }

        $this->assertCount(6, $played);
        sort($played);
        $this->assertSame(['apple', 'fig', 'kiwi', 'lime', 'pear', 'plum'], $played);
    }

    public function test_stopping_a_game_forgets_the_used_terms(): void
    {
        Queue::fake();
        $this->fakeTermService();
        $players = User::factory()->count(2)->create()->all();
        app(GameServiceInterface::class)->start($players[0], $this->makeLobby($players));
        $this->endTurn();
        $this->assertCount(2, $this->reloadRoom()->status->usedTerms);

        app(GameServiceInterface::class)->stop($players[0], $this->reloadRoom());

        $this->assertSame([], $this->reloadRoom()->status->usedTerms);
    }

    public function test_finishing_a_game_forgets_the_used_terms_so_the_next_game_starts_fresh(): void
    {
        Queue::fake();
        $terms = $this->fakeTermService();
        $players = User::factory()->count(2)->create()->all();
        app(GameServiceInterface::class)->start($players[0], $this->makeLobby($players, rounds: 1));
        $this->endTurn();
        $this->endTurn();

        $this->assertFalse($this->reloadRoom()->status->started);
        $this->assertSame([], $this->reloadRoom()->status->usedTerms);

        app(GameServiceInterface::class)->start($players[0], $this->reloadRoom());

        $this->assertSame([], end($terms->calls)['exclude']);
        $this->assertSame(['term 3'], $this->reloadRoom()->status->usedTerms);
    }

    public function test_status_saved_before_used_terms_existed_hydrates_with_none(): void
    {
        $status = (new RoomStatusCast)->get(
            new Room,
            'status',
            json_encode(['started' => true, 'round' => 1, 'time' => '2026-01-01 00:01:00', 'term' => 'apple', 'guesses' => 0]),
            [],
        );

        $this->assertSame([], $status->usedTerms);
    }
}
