<?php

namespace Tests\Feature\Room;

use App\DataObjects\RoomSettings;
use App\DataObjects\RoomStatus;
use App\Events\StartRound;
use App\Http\Contracts\GameActionServiceInterface;
use App\Http\Contracts\GameServiceInterface;
use App\Jobs\HintHandler;
use App\Jobs\RoundHandler;
use App\Models\Room;
use App\Models\Term;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TurnIntroTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Room::query()->delete();
        User::query()->delete();
        Term::query()->delete();
        Term::factory()->create(['value' => 'apple']);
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
     * @param  array<int, User>  $players  the first player owns the room and draws first
     */
    private function startGame(array $players): Room
    {
        $room = Room::create([
            'name' => 'Intro Room',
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
            'settings' => new RoomSettings(difficulty: 'easy', public: true, cap: 8, rounds: 3, categories: [], language: 'en', timeLimit: 60),
            'chat' => [],
            'canvas' => [],
            'kicked_users' => [],
            'status' => new RoomStatus(started: false, round: 0, time: '0', term: '', guesses: 0),
        ]);

        app(GameServiceInterface::class)->start($players[0], $room);

        return $this->reloadRoom();
    }

    private function reloadRoom(): Room
    {
        return Room::query()->firstOrFail();
    }

    /** @return array{0: User, 1: User} [artist, guesser] */
    private function artistAndGuesser(Room $room, array $players): array
    {
        $artist = collect($players)->firstWhere('id', $room->artist);
        $guesser = collect($players)->first(fn (User $player) => $player->id !== $room->artist);

        return [$artist, $guesser];
    }

    public function test_intro_defaults_to_five_seconds(): void
    {
        $this->assertSame(5, config('room.turn_intro_seconds'));
    }

    public function test_intro_length_comes_from_config(): void
    {
        Queue::fake();
        config(['room.turn_intro_seconds' => 0]);

        $room = $this->startGame(User::factory()->count(2)->create()->all());

        $this->assertSame('2026-01-01 00:00:00', $room->status->startsAt);
        $this->assertSame('2026-01-01 00:01:00', $room->status->time);
    }

    public function test_start_schedules_the_turn_after_the_intro(): void
    {
        Queue::fake();
        Event::fake([StartRound::class]);
        $room = $this->startGame(User::factory()->count(2)->create()->all());

        $this->assertSame('2026-01-01 00:00:05', $room->status->startsAt);
        $this->assertSame('2026-01-01 00:01:05', $room->status->time);

        Queue::assertPushed(RoundHandler::class, fn (RoundHandler $job) => Carbon::parse($job->delay)->equalTo('2026-01-01 00:01:05'));
        Queue::assertPushed(HintHandler::class, fn (HintHandler $job) => Carbon::parse($job->delay)->equalTo('2026-01-01 00:00:15'));
        Event::assertDispatched(StartRound::class, fn (StartRound $event) => (int) $event->time === 65 && (int) $event->starts_in === 5);
    }

    public function test_next_turn_also_gets_an_intro(): void
    {
        Queue::fake();
        $this->startGame(User::factory()->count(3)->create()->all());
        Carbon::setTestNow('2026-01-01 00:00:30');
        $room = $this->reloadRoom();

        (new RoundHandler($room, $room->status->turn, $room->status->time))->handle(app(GameServiceInterface::class));

        $room = $this->reloadRoom();
        $this->assertSame('2026-01-01 00:00:35', $room->status->startsAt);
        $this->assertSame('2026-01-01 00:01:35', $room->status->time);
        Queue::assertPushed(RoundHandler::class, fn (RoundHandler $job) => Carbon::parse($job->delay)->equalTo('2026-01-01 00:01:35'));
        Queue::assertPushed(HintHandler::class, fn (HintHandler $job) => Carbon::parse($job->delay)->equalTo('2026-01-01 00:00:45'));
    }

    public function test_strokes_are_rejected_during_the_intro(): void
    {
        Queue::fake();
        $players = User::factory()->count(2)->create()->all();
        $room = $this->startGame($players);
        [$artist] = $this->artistAndGuesser($room, $players);
        $stroke = ['x' => 10, 'y' => 10, 'emoji' => '😀', 'size' => 10];

        try {
            app(GameActionServiceInterface::class)->handleStroke($artist, $room, $stroke);
            $this->fail('Expected a stroke during the intro to throw.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
            $this->assertSame("Turn hasn't started", $exception->getMessage());
        }
        $this->assertCount(0, $this->reloadRoom()->canvas);

        Carbon::setTestNow('2026-01-01 00:00:05');
        app(GameActionServiceInterface::class)->handleStroke($artist, $this->reloadRoom(), $stroke);
        $this->assertCount(1, $this->reloadRoom()->canvas);
    }

    public function test_guesses_are_rejected_during_the_intro(): void
    {
        Queue::fake();
        $players = User::factory()->count(2)->create()->all();
        $room = $this->startGame($players);
        [, $guesser] = $this->artistAndGuesser($room, $players);

        $this->actingAs($guesser)
            ->postJson(route('room.guess', $room), ['guess' => 'apple'])
            ->assertStatus(422)
            ->assertJson(['message' => "Turn hasn't started"]);

        $room = $this->reloadRoom();
        $this->assertFalse($room->users->firstWhere('id', $guesser->id)->guessed);
        $this->assertSame(0, $room->users->firstWhere('id', $guesser->id)->guesses);
        $this->assertCount(1, $room->chat);
    }

    public function test_guess_right_as_the_turn_starts_scores_the_full_time(): void
    {
        Queue::fake();
        $players = User::factory()->count(2)->create()->all();
        $room = $this->startGame($players);
        [, $guesser] = $this->artistAndGuesser($room, $players);
        Carbon::setTestNow('2026-01-01 00:00:05');

        app(GameActionServiceInterface::class)->handleGuess($guesser, $room, 'apple');

        $this->assertSame(600, $this->reloadRoom()->users->firstWhere('id', $guesser->id)->score);
    }

    public function test_game_view_during_the_intro_shows_starts_in_and_no_hints(): void
    {
        Queue::fake();
        $players = User::factory()->count(2)->create()->all();
        $room = $this->startGame($players);
        [$artist, $guesser] = $this->artistAndGuesser($room, $players);
        Carbon::setTestNow('2026-01-01 00:00:02');

        $this->actingAs($guesser)
            ->get(route('room.game', $room))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('room.status.starts_in', fn ($seconds) => (float) $seconds === 3.0)
                ->where('room.status.time', fn ($seconds) => (float) $seconds === 63.0)
                ->where('room.status.hint', '_ _ _ _ _'));

        $this->actingAs($artist)
            ->get(route('room.game', $room))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('room.status.starts_in', fn ($seconds) => (float) $seconds === 3.0)
                ->where('room.status.term', 'apple'));
    }

    public function test_game_view_counts_hints_from_the_turn_start(): void
    {
        Queue::fake();
        $players = User::factory()->count(2)->create()->all();
        $room = $this->startGame($players);
        [, $guesser] = $this->artistAndGuesser($room, $players);
        // 25s into the turn (30s after the game started): two hints are out.
        Carbon::setTestNow('2026-01-01 00:00:30');

        $this->actingAs($guesser)
            ->get(route('room.game', $room))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('room.status.starts_in', fn ($seconds) => (float) $seconds === 0.0)
                ->where('room.status.time', fn ($seconds) => (float) $seconds === 35.0)
                ->where('room.status.hint', 'a p _ _ _'));
    }

    public function test_status_without_starts_at_accepts_guesses(): void
    {
        Queue::fake();
        $players = User::factory()->count(2)->create()->all();
        $room = $this->startGame($players);
        [, $guesser] = $this->artistAndGuesser($room, $players);
        $room->status = new RoomStatus(started: true, round: 0, time: '2026-01-01 00:01:00', term: 'apple', guesses: 0);
        $room->save();

        app(GameActionServiceInterface::class)->handleGuess($guesser, $this->reloadRoom(), 'apple');

        $this->assertTrue($this->reloadRoom()->users->firstWhere('id', $guesser->id)->guessed);
    }
}
