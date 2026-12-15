<?php

namespace Tests\Feature\Room;

use App\DataObjects\RoomSettings;
use App\DataObjects\RoomStatus;
use App\Http\Contracts\ChatServiceInterface;
use App\Http\Contracts\GameActionServiceInterface;
use App\Http\Contracts\GameServiceInterface;
use App\Http\Contracts\RoomEntranceServiceInterface;
use App\Http\Contracts\RoomOwnerServiceInterface;
use App\Jobs\RoundHandler;
use App\Models\Room;
use App\Models\Term;
use App\Models\User;
use App\Support\RoomLock;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RoomLockTest extends TestCase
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
     * @param  array<int, User>  $players  the first player owns the room and draws
     */
    private function makeRoom(array $players, bool $started = true): Room
    {
        return Room::create([
            'name' => 'Lock Room',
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
            ])->all(),
            'settings' => new RoomSettings(difficulty: 'easy', public: true, cap: 8, rounds: 3, categories: [], language: 'en', timeLimit: 60),
            'chat' => [],
            'canvas' => [],
            'kicked_users' => [],
            'status' => $started
                ? new RoomStatus(started: true, round: 0, time: '2026-01-01 00:01:00', term: 'apple', guesses: 0, turn: 0, startsAt: '2026-01-01 00:00:00')
                : new RoomStatus(started: false, round: 0, time: '0', term: '', guesses: 0),
        ]);
    }

    private function freshCopy(Room $room): Room
    {
        return Room::query()->findOrFail($room->id);
    }

    private function assertRoomUnlocked(Room $room): void
    {
        $lock = Cache::lock("room:{$room->id}", 1);
        $this->assertTrue($lock->get(), 'The room lock should have been released.');
        $lock->release();
    }

    public function test_two_guesses_from_stale_models_both_persist(): void
    {
        Queue::fake();
        [$ana, $ben, $cy, $dee] = User::factory()->count(4)->create()->all();
        $room = $this->makeRoom([$ana, $ben, $cy, $dee]);
        $staleForBen = $this->freshCopy($room);
        $staleForCy = $this->freshCopy($room);

        app(GameActionServiceInterface::class)->handleGuess($ben, $staleForBen, 'apple');
        app(GameActionServiceInterface::class)->handleGuess($cy, $staleForCy, 'apple');

        $room = $this->freshCopy($room);
        $this->assertTrue($room->users->firstWhere('id', $ben->id)->guessed);
        $this->assertTrue($room->users->firstWhere('id', $cy->id)->guessed);
        $this->assertSame(600, $room->users->firstWhere('id', $ben->id)->score);
        $this->assertSame(450, $room->users->firstWhere('id', $cy->id)->score);
        $this->assertSame(200 + 150, $room->users->firstWhere('id', $ana->id)->score);
        $this->assertSame(2, $room->status->guesses);
        $this->assertCount(2, $room->chat);
        $this->assertRoomUnlocked($room);
    }

    public function test_the_same_player_guessing_twice_from_stale_models_scores_once(): void
    {
        Queue::fake();
        [$ana, $ben, $cy] = User::factory()->count(3)->create()->all();
        $room = $this->makeRoom([$ana, $ben, $cy]);
        $first = $this->freshCopy($room);
        $second = $this->freshCopy($room);

        app(GameActionServiceInterface::class)->handleGuess($ben, $first, 'apple');

        try {
            app(GameActionServiceInterface::class)->handleGuess($ben, $second, 'apple');
            $this->fail('Expected the repeated guess to be rejected.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertSame(600, $this->freshCopy($room)->users->firstWhere('id', $ben->id)->score);
    }

    public function test_strokes_from_stale_models_both_persist(): void
    {
        Queue::fake();
        [$ana, $ben] = User::factory()->count(2)->create()->all();
        $room = $this->makeRoom([$ana, $ben]);
        $first = $this->freshCopy($room);
        $second = $this->freshCopy($room);

        app(GameActionServiceInterface::class)->handleStroke($ana, $first, ['x' => 1, 'y' => 1, 'emoji' => '😀', 'size' => 10]);
        app(GameActionServiceInterface::class)->handleStroke($ana, $second, ['x' => 2, 'y' => 2, 'emoji' => '😀', 'size' => 10]);

        $this->assertCount(2, $this->freshCopy($room)->canvas);
    }

    public function test_joins_from_stale_models_both_persist(): void
    {
        [$owner, $ben, $cy] = User::factory()->count(3)->create()->all();
        $room = $this->makeRoom([$owner], started: false);
        $staleForBen = $this->freshCopy($room);
        $staleForCy = $this->freshCopy($room);

        app(RoomEntranceServiceInterface::class)->join($ben, $staleForBen);
        app(RoomEntranceServiceInterface::class)->join($cy, $staleForCy);

        $room = $this->freshCopy($room);
        $this->assertTrue($room->users->contains('id', $ben->id));
        $this->assertTrue($room->users->contains('id', $cy->id));
        $this->assertCount(2, $room->chat);
    }

    public function test_chat_messages_from_stale_models_both_persist(): void
    {
        [$ana, $ben] = User::factory()->count(2)->create()->all();
        $room = $this->makeRoom([$ana, $ben], started: false);
        $staleForAna = $this->freshCopy($room);
        $staleForBen = $this->freshCopy($room);

        app(ChatServiceInterface::class)->sendMessage($ana, $staleForAna, 'hello');
        app(ChatServiceInterface::class)->sendMessage($ben, $staleForBen, 'hi there');

        $room = $this->freshCopy($room);
        $this->assertSame(['hello', 'hi there'], collect($room->chat)->pluck('message')->all());
        $this->assertRoomUnlocked($room);
    }

    public function test_guess_and_leave_from_stale_models_both_persist(): void
    {
        Queue::fake();
        [$ana, $ben, $cy, $dee] = User::factory()->count(4)->create()->all();
        $room = $this->makeRoom([$ana, $ben, $cy, $dee]);
        $staleForGuess = $this->freshCopy($room);
        $staleForLeave = $this->freshCopy($room);

        app(GameActionServiceInterface::class)->handleGuess($ben, $staleForGuess, 'apple');
        app(RoomEntranceServiceInterface::class)->leave($dee, $staleForLeave);

        $room = $this->freshCopy($room);
        $this->assertFalse($room->users->contains('id', $dee->id));
        $this->assertTrue($room->users->firstWhere('id', $ben->id)->guessed);
        $this->assertSame(600, $room->users->firstWhere('id', $ben->id)->score);
    }

    public function test_leave_that_stops_the_game_releases_the_lock(): void
    {
        Queue::fake();
        [$ana, $ben] = User::factory()->count(2)->create()->all();
        $room = $this->makeRoom([$ana, $ben]);

        app(RoomEntranceServiceInterface::class)->leave($ana, $room);

        $room = $this->freshCopy($room);
        $this->assertFalse($room->status->started);
        $this->assertSame($ben->id, $room->owner);
        $this->assertRoomUnlocked($room);
    }

    public function test_kick_that_stops_the_game_releases_the_lock(): void
    {
        Queue::fake();
        [$ana, $ben] = User::factory()->count(2)->create()->all();
        $room = $this->makeRoom([$ana, $ben]);

        app(RoomEntranceServiceInterface::class)->kick($ana, $room, $ben->id);

        $room = $this->freshCopy($room);
        $this->assertFalse($room->status->started);
        $this->assertRoomUnlocked($room);
    }

    public function test_round_handler_runs_under_the_lock_and_releases_it(): void
    {
        Queue::fake();
        [$ana, $ben, $cy] = User::factory()->count(3)->create()->all();
        $room = $this->makeRoom([$ana, $ben, $cy]);

        (new RoundHandler($room, 0, '2026-01-01 00:01:00'))->handle(app(GameServiceInterface::class));

        $this->assertSame(1, $this->freshCopy($room)->status->turn);
        $this->assertRoomUnlocked($room);
    }

    public function test_change_owner_from_a_stale_model_keeps_a_concurrent_join(): void
    {
        [$owner, $ben, $cy] = User::factory()->count(3)->create()->all();
        $room = $this->makeRoom([$owner, $ben], started: false);
        $staleForOwner = $this->freshCopy($room);

        app(RoomEntranceServiceInterface::class)->join($cy, $this->freshCopy($room));
        app(RoomOwnerServiceInterface::class)->changeOwner($owner, $staleForOwner, $ben->id);

        $room = $this->freshCopy($room);
        $this->assertSame($ben->id, $room->owner);
        $this->assertTrue($room->users->contains('id', $cy->id));
        $this->assertCount(2, $room->chat);
    }

    public function test_a_busy_room_answers_with_a_conflict(): void
    {
        [$ana] = User::factory()->count(1)->create()->all();
        $room = $this->makeRoom([$ana], started: false);
        config(['room.lock_wait_seconds' => 0]);
        $held = Cache::lock("room:{$room->id}", 10);
        $this->assertTrue($held->get());

        try {
            RoomLock::run($room, fn () => null);
            $this->fail('Expected a busy room to throw.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        } finally {
            $held->release();
        }
    }

    public function test_a_deleted_room_answers_with_not_found(): void
    {
        [$ana] = User::factory()->count(1)->create()->all();
        $room = $this->makeRoom([$ana], started: false);
        $stale = $this->freshCopy($room);
        $room->delete();

        try {
            RoomLock::run($stale, fn () => null);
            $this->fail('Expected a deleted room to throw.');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
        }
    }
}
