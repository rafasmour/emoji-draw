<?php

namespace Tests\Feature\Room;

use App\DataObjects\RoomSettings;
use App\DataObjects\RoomStatus;
use App\Http\Contracts\GameServiceInterface;
use App\Http\Contracts\RoomEntranceServiceInterface;
use App\Jobs\RoundHandler;
use App\Models\Room;
use App\Models\Term;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TurnEndTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Room::query()->delete();
        User::query()->delete();
        Term::query()->delete();
        Term::factory()->create(['value' => 'banana']);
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
     * @param  array<int, User>  $players  the first player is owner and artist
     * @param  array<int, string>  $guessedIds
     */
    private function makeRoom(array $players, array $guessedIds = []): Room
    {
        return Room::create([
            'name' => 'Turn Room',
            'owner' => $players[0]->id,
            'artist' => $players[0]->id,
            'users' => collect($players)->map(fn (User $player) => [
                'id' => $player->id,
                'name' => $player->name,
                'score' => 0,
                'guesses' => 0,
                'correct_guesses' => 0,
                'guessed' => in_array($player->id, $guessedIds, true),
                'room_token' => null,
            ])->all(),
            'settings' => new RoomSettings(difficulty: 'easy', public: true, cap: 8, rounds: 3, categories: [], language: 'en', timeLimit: 60),
            'chat' => [],
            'canvas' => [],
            'kicked_users' => [],
            'status' => new RoomStatus(
                started: true,
                round: 0,
                time: Carbon::now()->addSeconds(60)->toDateTimeString('second'),
                term: 'apple',
                guesses: count($guessedIds),
            ),
        ]);
    }

    private function reloadRoom(): Room
    {
        return Room::query()->firstOrFail();
    }

    private function runPushedRoundHandler(): void
    {
        Queue::pushed(RoundHandler::class)->first()->handle(app(GameServiceInterface::class));
    }

    public function test_artist_leaving_mid_turn_moves_on_to_the_next_turn(): void
    {
        Queue::fake();
        [$artist, $ben, $cy] = User::factory()->count(3)->create()->all();
        $this->makeRoom([$artist, $ben, $cy]);

        app(RoomEntranceServiceInterface::class)->leave($artist, $this->reloadRoom());

        Queue::assertPushed(RoundHandler::class, 1);
        $this->runPushedRoundHandler();

        $room = $this->reloadRoom();
        $this->assertTrue($room->status->started);
        $this->assertSame(1, $room->status->round);
        $this->assertSame('banana', $room->status->term);
        $this->assertContains($room->artist, [$ben->id, $cy->id]);
    }

    public function test_artist_being_kicked_mid_turn_moves_on_to_the_next_turn(): void
    {
        Queue::fake();
        [$owner, $artist, $cy] = User::factory()->count(3)->create()->all();
        $room = $this->makeRoom([$owner, $artist, $cy]);
        $room->artist = $artist->id;
        $room->save();

        app(RoomEntranceServiceInterface::class)->kick($owner, $this->reloadRoom(), $artist->id);

        Queue::assertPushed(RoundHandler::class, 1);
        $this->runPushedRoundHandler();

        $room = $this->reloadRoom();
        $this->assertSame(1, $room->status->round);
        $this->assertContains($room->artist, [$owner->id, $cy->id]);
    }

    public function test_last_unguessed_player_leaving_ends_the_turn(): void
    {
        Queue::fake();
        [$artist, $ben, $cy] = User::factory()->count(3)->create()->all();
        $this->makeRoom([$artist, $ben, $cy], guessedIds: [$ben->id]);

        app(RoomEntranceServiceInterface::class)->leave($cy, $this->reloadRoom());

        Queue::assertPushed(RoundHandler::class, 1);
        $this->runPushedRoundHandler();

        $this->assertSame(1, $this->reloadRoom()->status->round);
    }

    public function test_guesser_leaving_while_others_still_guessing_keeps_the_turn(): void
    {
        Queue::fake();
        [$artist, $ben, $cy, $dee] = User::factory()->count(4)->create()->all();
        $this->makeRoom([$artist, $ben, $cy, $dee], guessedIds: [$ben->id]);

        app(RoomEntranceServiceInterface::class)->leave($cy, $this->reloadRoom());

        Queue::assertNotPushed(RoundHandler::class);
        $room = $this->reloadRoom();
        $this->assertSame(0, $room->status->round);
        $this->assertSame($artist->id, $room->artist);
    }

    public function test_leaving_down_to_one_player_stops_the_game_without_a_turn_change(): void
    {
        Queue::fake();
        [$artist, $ben] = User::factory()->count(2)->create()->all();
        $this->makeRoom([$artist, $ben]);

        app(RoomEntranceServiceInterface::class)->leave($artist, $this->reloadRoom());

        Queue::assertNotPushed(RoundHandler::class);
        $this->assertFalse($this->reloadRoom()->status->started);
    }

    public function test_end_turn_if_over_does_nothing_while_the_turn_is_live(): void
    {
        Queue::fake();
        [$artist, $ben] = User::factory()->count(2)->create()->all();
        $room = $this->makeRoom([$artist, $ben]);

        app(GameServiceInterface::class)->endTurnIfOver($room);

        Queue::assertNotPushed(RoundHandler::class);
    }

    public function test_end_turn_if_over_ends_the_turn_when_every_guesser_guessed(): void
    {
        Queue::fake();
        [$artist, $ben, $cy] = User::factory()->count(3)->create()->all();
        $room = $this->makeRoom([$artist, $ben, $cy], guessedIds: [$ben->id, $cy->id]);

        app(GameServiceInterface::class)->endTurnIfOver($room);

        Queue::assertPushed(RoundHandler::class, 1);
    }

    public function test_end_turn_if_over_ignores_a_stopped_game(): void
    {
        Queue::fake();
        [$artist, $ben] = User::factory()->count(2)->create()->all();
        $room = $this->makeRoom([$artist, $ben], guessedIds: [$ben->id]);
        $room->status = new RoomStatus(started: false, round: 0, time: '0', term: '', guesses: 0);
        $room->save();

        app(GameServiceInterface::class)->endTurnIfOver($this->reloadRoom());

        Queue::assertNotPushed(RoundHandler::class);
    }
}
