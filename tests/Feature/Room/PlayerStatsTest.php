<?php

namespace Tests\Feature\Room;

use App\DataObjects\RoomSettings;
use App\DataObjects\RoomStatus;
use App\DataObjects\RoomUser;
use App\DataObjects\UserStats;
use App\Http\Contracts\GameActionServiceInterface;
use App\Http\Contracts\GameServiceInterface;
use App\Http\Contracts\RoomEntranceServiceInterface;
use App\Http\Contracts\StatsServiceInterface;
use App\Jobs\RoundHandler;
use App\Models\Room;
use App\Models\Term;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PlayerStatsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Room::query()->delete();
        User::query()->delete();
        Term::query()->delete();
        Term::factory()->create(['value' => 'apple']);
        Carbon::setTestNow('2026-01-01 00:00:00');
        Queue::fake();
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
     * @param  array<string, array<string, int>>  $counters  per-player seat counters for this game
     */
    private function makeRoom(array $players, int $rounds = 1, bool $started = false, array $counters = []): Room
    {
        return Room::create([
            'name' => 'Stats Room',
            'owner' => $players[0]->id,
            'artist' => $started ? $players[0]->id : null,
            'users' => collect($players)->map(fn (User $player) => [
                'id' => $player->id,
                'name' => $player->name,
                'score' => 0,
                'guesses' => 0,
                'correct_guesses' => 0,
                'guessed' => false,
                'room_token' => null,
                ...($counters[$player->id] ?? []),
            ])->all(),
            'settings' => new RoomSettings(difficulty: 'easy', public: true, cap: 8, rounds: $rounds, categories: [], language: 'en', timeLimit: 60),
            'chat' => [],
            'canvas' => [],
            'kicked_users' => [],
            'status' => $started
                ? new RoomStatus(started: true, round: 0, time: '2026-01-01 00:01:00', term: 'apple', guesses: 1, startsAt: '2026-01-01 00:00:00')
                : new RoomStatus(started: false, round: 0, time: '0', term: '', guesses: 0),
        ]);
    }

    private function room(): Room
    {
        return Room::query()->firstOrFail();
    }

    private function endTurn(): void
    {
        $room = $this->room();
        (new RoundHandler($room, $room->status->turn, $room->status->time))->handle(app(GameServiceInterface::class));
    }

    private function statsOf(User $user): UserStats
    {
        return app(StatsServiceInterface::class)->forUser($user);
    }

    public function test_a_played_game_records_drawing_and_guessing_stats(): void
    {
        $players = User::factory()->count(2)->create()->all();
        app(GameServiceInterface::class)->start($players[0], $this->makeRoom($players));
        $room = $this->room();
        $firstArtist = collect($players)->firstWhere('id', $room->artist);
        $firstGuesser = collect($players)->first(fn (User $p) => $p->id !== $room->artist);

        // Turn 1 opens at 00:00:05 after the intro; a wrong guess, then the right one 12s in.
        Carbon::setTestNow('2026-01-01 00:00:17');
        app(GameActionServiceInterface::class)->handleGuess($firstGuesser, $this->room(), 'pear');
        app(GameActionServiceInterface::class)->handleGuess($firstGuesser, $this->room(), 'apple');
        $this->endTurn();

        // Turn 2: the other player draws and nobody guesses; the game ends.
        Carbon::setTestNow('2026-01-01 00:02:30');
        $this->endTurn();
        $this->assertFalse($this->room()->status->started);

        $artistStats = $this->statsOf($firstArtist);
        $this->assertSame(1, $artistStats->games);
        $this->assertSame(1, $artistStats->drawing->turns);
        $this->assertSame(1, $artistStats->drawing->guessed);
        $this->assertSame(0, $artistStats->drawing->unguessed);
        $this->assertSame(12, $artistStats->drawing->first_guess_seconds);
        $this->assertSame(100.0, $artistStats->drawing->guessed_percent);
        $this->assertSame(12.0, $artistStats->drawing->average_seconds_to_first_guess);
        $this->assertSame(0, $artistStats->guessing->guesses);
        $this->assertNull($artistStats->guessing->accuracy_percent);

        $guesserStats = $this->statsOf($firstGuesser);
        $this->assertSame(1, $guesserStats->games);
        $this->assertSame(2, $guesserStats->guessing->guesses);
        $this->assertSame(1, $guesserStats->guessing->correct);
        $this->assertSame(1, $guesserStats->guessing->first);
        $this->assertSame(12, $guesserStats->guessing->seconds);
        $this->assertSame(50.0, $guesserStats->guessing->accuracy_percent);
        $this->assertSame(100.0, $guesserStats->guessing->first_guess_percent);
        $this->assertSame(12.0, $guesserStats->guessing->average_seconds);
        $this->assertSame(1, $guesserStats->drawing->turns);
        $this->assertSame(0, $guesserStats->drawing->guessed);
        $this->assertSame(1, $guesserStats->drawing->unguessed);
        $this->assertSame(0.0, $guesserStats->drawing->guessed_percent);
        $this->assertNull($guesserStats->drawing->average_seconds_to_first_guess);

        // The seats are back to zero for the next game.
        $this->room()->users->each(function (RoomUser $seat): void {
            $this->assertSame(0, $seat->guesses);
            $this->assertSame(0, $seat->turns_drawn);
            $this->assertSame(0, $seat->guess_seconds);
        });
    }

    public function test_stats_accumulate_across_games(): void
    {
        [$ana, $ben] = User::factory()->count(2)->create()->all();
        $counters = [
            $ben->id => ['guesses' => 3, 'correct_guesses' => 1, 'first_guesses' => 1, 'guess_seconds' => 20],
            $ana->id => ['turns_drawn' => 1, 'turns_guessed' => 1, 'first_guess_seconds' => 20],
        ];

        $this->makeRoom([$ana, $ben], started: true, counters: $counters);
        app(GameServiceInterface::class)->finish($this->room());
        Room::query()->delete();
        $this->makeRoom([$ana, $ben], started: true, counters: $counters);
        app(GameServiceInterface::class)->finish($this->room());

        $ben = $this->statsOf($ben);
        $this->assertSame(2, $ben->games);
        $this->assertSame(6, $ben->guessing->guesses);
        $this->assertSame(2, $ben->guessing->correct);
        $this->assertSame(33.3, $ben->guessing->accuracy_percent);
        $this->assertSame(20.0, $ben->guessing->average_seconds);

        $ana = $this->statsOf($ana);
        $this->assertSame(2, $ana->games);
        // finish() also credits the last turn (Ana drew it and Ben guessed it): 1 + 1 per game.
        $this->assertSame(4, $ana->drawing->turns);
        $this->assertSame(4, $ana->drawing->guessed);
        $this->assertSame(40, $ana->drawing->first_guess_seconds);
    }

    public function test_players_who_leave_before_the_end_get_nothing_for_that_game(): void
    {
        [$ana, $ben, $cy] = User::factory()->count(3)->create()->all();
        $this->makeRoom([$ana, $ben, $cy], started: true, counters: [
            $cy->id => ['guesses' => 4, 'correct_guesses' => 2],
        ]);

        app(RoomEntranceServiceInterface::class)->leave($cy, $this->room());
        app(GameServiceInterface::class)->finish($this->room());

        $this->assertSame(0, $this->statsOf($cy)->games);
        $this->assertSame(0, $this->statsOf($cy)->guessing->guesses);
        $this->assertSame(1, $this->statsOf($ben)->games);
    }

    public function test_guests_get_stats_too(): void
    {
        $ana = User::factory()->create();
        $guest = User::factory()->create(['is_guest' => true, 'password' => null]);
        $this->makeRoom([$ana, $guest], started: true, counters: [
            $guest->id => ['guesses' => 1, 'correct_guesses' => 1],
        ]);

        app(GameServiceInterface::class)->finish($this->room());

        $this->assertSame(1, $this->statsOf($guest)->games);
        $this->assertSame(1, $this->statsOf($guest)->guessing->correct);
    }

    public function test_a_stopped_game_records_nothing(): void
    {
        [$ana, $ben] = User::factory()->count(2)->create()->all();
        $this->makeRoom([$ana, $ben], started: true, counters: [
            $ben->id => ['guesses' => 2, 'correct_guesses' => 1],
        ]);

        app(GameServiceInterface::class)->stop($ana, $this->room());

        $this->assertSame(0, $this->statsOf($ben)->games);
        $this->assertSame(0, $this->room()->users->firstWhere('id', $ben->id)->guesses);
    }

    public function test_finish_no_longer_overwrites_guess_count_on_the_user(): void
    {
        [$ana, $ben] = User::factory()->count(2)->create()->all();
        $this->makeRoom([$ana, $ben], started: true, counters: [
            $ben->id => ['guesses' => 2, 'correct_guesses' => 1],
        ]);

        app(GameServiceInterface::class)->finish($this->room());

        $raw = User::query()->findOrFail($ben->id)->getAttributes();
        $this->assertArrayNotHasKey('guess_count', $raw);
        $this->assertArrayNotHasKey('guess_accuracy', $raw);
    }

    public function test_new_players_have_empty_stats(): void
    {
        $stats = $this->statsOf(User::factory()->create());

        $this->assertSame(0, $stats->games);
        $this->assertSame(0, $stats->drawing->turns);
        $this->assertNull($stats->drawing->guessed_percent);
        $this->assertNull($stats->drawing->average_seconds_to_first_guess);
        $this->assertSame(0, $stats->guessing->guesses);
        $this->assertNull($stats->guessing->accuracy_percent);
        $this->assertNull($stats->guessing->first_guess_percent);
        $this->assertNull($stats->guessing->average_seconds);
    }

    public function test_saving_a_stale_user_model_keeps_recorded_stats(): void
    {
        [$ana, $ben] = User::factory()->count(2)->create()->all();
        $staleBen = User::query()->findOrFail($ben->id);
        $this->makeRoom([$ana, $ben], started: true, counters: [
            $ben->id => ['guesses' => 2, 'correct_guesses' => 1],
        ]);
        app(GameServiceInterface::class)->finish($this->room());

        $staleBen->name = 'Benjamin';
        $staleBen->save();

        $this->assertSame(1, $this->statsOf($ben)->games);
        $this->assertSame(2, $this->statsOf($ben)->guessing->guesses);
    }

    public function test_stats_serialize_with_derived_values(): void
    {
        $user = User::factory()->create();
        $this->makeRoom([$user, User::factory()->create()], started: true);
        app(GameServiceInterface::class)->finish($this->room());

        $json = json_decode(json_encode($this->statsOf($user)), true);

        $this->assertSame(['games', 'drawing', 'guessing'], array_keys($json));
        $this->assertEqualsCanonicalizing(
            ['turns', 'guessed', 'unguessed', 'first_guess_seconds', 'guessed_percent', 'average_seconds_to_first_guess'],
            array_keys($json['drawing']),
        );
        $this->assertEqualsCanonicalizing(
            ['guesses', 'correct', 'first', 'seconds', 'accuracy_percent', 'first_guess_percent', 'average_seconds'],
            array_keys($json['guessing']),
        );
        $this->assertEquals(100.0, $json['drawing']['guessed_percent']);
    }

    public function test_stats_are_hidden_from_the_serialized_user(): void
    {
        $user = User::factory()->create();

        $this->assertArrayNotHasKey('stats', $user->toArray());
    }

    public function test_starting_a_game_clears_last_games_counters(): void
    {
        [$ana, $ben] = User::factory()->count(2)->create()->all();
        $this->makeRoom([$ana, $ben], counters: [
            $ben->id => ['guesses' => 5, 'first_guesses' => 2, 'turns_drawn' => 3],
        ]);

        app(GameServiceInterface::class)->start($ana, $this->room());

        $seat = $this->room()->users->firstWhere('id', $ben->id);
        $this->assertSame(0, $seat->guesses);
        $this->assertSame(0, $seat->first_guesses);
        $this->assertSame(0, $seat->turns_drawn);
    }
}
