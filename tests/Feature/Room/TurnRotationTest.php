<?php

namespace Tests\Feature\Room;

use App\Casts\RoomStatusCast;
use App\Contracts\RoomServiceInterface;
use App\DataObjects\RoomSettings;
use App\DataObjects\RoomStatus;
use App\Events\ArtistTermAssigned;
use App\Events\GameOver;
use App\Events\Join;
use App\Events\Leave;
use App\Events\PlayerKicked;
use App\Events\RevealHint;
use App\Events\StartRound;
use App\Http\Contracts\GameServiceInterface;
use App\Http\Contracts\RoomEntranceServiceInterface;
use App\Jobs\HintHandler;
use App\Jobs\RoundHandler;
use App\Models\Room;
use App\Models\Term;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TurnRotationTest extends TestCase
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
     * @param  array<int, User>  $players  the first player owns the room
     */
    private function makeLobby(array $players, int $rounds): Room
    {
        return Room::create([
            'name' => 'Rotation Room',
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
            'settings' => new RoomSettings(difficulty: 'easy', public: true, cap: 8, rounds: $rounds, categories: [], language: 'en', timeLimit: 60),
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

    public function test_three_players_two_rounds_play_six_turns_each_drawing_once_per_round(): void
    {
        Queue::fake();
        Event::fake([GameOver::class]);
        $players = User::factory()->count(3)->create()->all();
        $owner = $players[0];
        app(GameServiceInterface::class)->start($owner, $this->makeLobby($players, rounds: 2));

        $turns = [];
        for ($i = 0; $i < 10 && $this->reloadRoom()->status->started; $i++) {
            $room = $this->reloadRoom();
            $turns[] = ['artist' => $room->artist, 'round' => $room->status->round, 'turn' => $room->status->turn];
            $this->endTurn();
        }

        $this->assertCount(6, $turns);
        $this->assertSame([0, 1, 2, 3, 4, 5], array_column($turns, 'turn'));
        $this->assertSame([0, 0, 0, 1, 1, 1], array_column($turns, 'round'));

        $ids = collect($players)->pluck('id')->sort()->values()->all();
        $this->assertSame($ids, collect(array_slice($turns, 0, 3))->pluck('artist')->sort()->values()->all());
        $this->assertSame($ids, collect(array_slice($turns, 3, 3))->pluck('artist')->sort()->values()->all());

        $this->assertFalse($this->reloadRoom()->status->started);
        Event::assertDispatched(GameOver::class, 1);
    }

    public function test_one_round_game_finishes_after_everyone_drew_once(): void
    {
        Queue::fake();
        $players = User::factory()->count(2)->create()->all();
        app(GameServiceInterface::class)->start($players[0], $this->makeLobby($players, rounds: 1));

        $this->endTurn();
        $this->assertTrue($this->reloadRoom()->status->started);

        $this->endTurn();
        $this->assertFalse($this->reloadRoom()->status->started);
    }

    public function test_start_queues_everyone_but_the_first_artist(): void
    {
        Queue::fake();
        $players = User::factory()->count(3)->create()->all();
        app(GameServiceInterface::class)->start($players[0], $this->makeLobby($players, rounds: 3));

        $room = $this->reloadRoom();
        $this->assertSame(0, $room->status->turn);
        $this->assertSame(0, $room->status->turnInRound);
        $this->assertCount(2, $room->status->queue);
        $this->assertNotContains($room->artist, $room->status->queue);
        $this->assertSame(3, $room->status->turnsInRound());
    }

    public function test_late_joiner_gets_a_turn_in_the_current_round(): void
    {
        Queue::fake();
        $players = User::factory()->count(2)->create()->all();
        $late = User::factory()->create();
        app(GameServiceInterface::class)->start($players[0], $this->makeLobby($players, rounds: 1));

        app(RoomEntranceServiceInterface::class)->join($late, $this->reloadRoom());

        $room = $this->reloadRoom();
        $this->assertSame($late->id, collect($room->status->queue)->last());
        $this->assertSame(3, $room->status->turnsInRound());

        $artists = [$room->artist];
        while ($this->reloadRoom()->status->started) {
            $this->endTurn();
            $room = $this->reloadRoom();
            if ($room->status->started) {
                $artists[] = $room->artist;
            }
        }

        $this->assertCount(3, $artists);
        $this->assertContains($late->id, $artists);
    }

    public function test_player_who_already_drew_this_round_is_not_requeued_when_rejoining(): void
    {
        Queue::fake();
        $players = collect(User::factory()->count(3)->create()->all());
        app(GameServiceInterface::class)->start($players[0], $this->makeLobby($players->all(), rounds: 1));
        $firstArtist = $players->firstWhere('id', $this->reloadRoom()->artist);
        $this->endTurn();

        app(RoomEntranceServiceInterface::class)->leave($firstArtist, $this->reloadRoom());
        app(RoomEntranceServiceInterface::class)->join($firstArtist, $this->reloadRoom());

        $room = $this->reloadRoom();
        $this->assertTrue($room->users->contains('id', $firstArtist->id));
        $this->assertNotContains($firstArtist->id, $room->status->queue);
        $this->assertSame(3, $room->status->turnsInRound());

        $artists = [$firstArtist->id, $room->artist];
        while ($this->reloadRoom()->status->started) {
            $this->endTurn();
            $room = $this->reloadRoom();
            if ($room->status->started) {
                $artists[] = $room->artist;
            }
        }

        $this->assertEqualsCanonicalizing($players->pluck('id')->all(), $artists);
    }

    public function test_queued_player_who_leaves_and_rejoins_keeps_a_turn(): void
    {
        Queue::fake();
        [$ana, $ben, $cy] = User::factory()->count(3)->create()->all();
        app(GameServiceInterface::class)->start($ana, $this->makeLobby([$ana, $ben, $cy], rounds: 1));
        $queued = User::find($this->reloadRoom()->status->queue[0]);

        app(RoomEntranceServiceInterface::class)->leave($queued, $this->reloadRoom());
        app(RoomEntranceServiceInterface::class)->join($queued, $this->reloadRoom());

        $room = $this->reloadRoom();
        $this->assertSame($queued->id, collect($room->status->queue)->last());
        $this->assertSame(3, $room->status->turnsInRound());
    }

    public function test_players_who_drew_are_tracked_per_round(): void
    {
        Queue::fake();
        [$ana, $ben] = User::factory()->count(2)->create()->all();
        app(GameServiceInterface::class)->start($ana, $this->makeLobby([$ana, $ben], rounds: 2));
        $first = $this->reloadRoom()->artist;
        $this->assertSame([$first], $this->reloadRoom()->status->drawn);

        $this->endTurn();
        $second = $this->reloadRoom()->artist;
        $this->assertSame([$first, $second], $this->reloadRoom()->status->drawn);

        $this->endTurn();
        $room = $this->reloadRoom();
        $this->assertSame(1, $room->status->round);
        $this->assertSame([$room->artist], $room->status->drawn);
    }

    public function test_join_leave_and_kick_events_carry_the_updated_turn_count(): void
    {
        Queue::fake();
        Event::fake([Join::class, Leave::class, PlayerKicked::class]);
        [$ana, $ben, $cy, $dee] = User::factory()->count(4)->create()->all();
        $lobby = $this->makeLobby([$ana, $ben], rounds: 1);

        app(RoomEntranceServiceInterface::class)->join($cy, $lobby);
        Event::assertDispatched(Join::class, fn (Join $event) => $event->user->id === $cy->id && $event->turns_in_round === null);

        app(GameServiceInterface::class)->start($ana, $this->reloadRoom());
        app(RoomEntranceServiceInterface::class)->join($dee, $this->reloadRoom());
        Event::assertDispatched(Join::class, fn (Join $event) => $event->user->id === $dee->id && $event->turns_in_round === 4);

        // Not the owner, so ownership (and with it the kick below) stays with Ana.
        $queued = collect($this->reloadRoom()->status->queue)->reject(fn (string $id) => in_array($id, [$ana->id, $dee->id], true))->first();
        app(RoomEntranceServiceInterface::class)->leave(User::find($queued), $this->reloadRoom());
        Event::assertDispatched(Leave::class, fn (Leave $event) => $event->user_id === $queued && $event->turns_in_round === 3);

        app(RoomEntranceServiceInterface::class)->kick($ana, $this->reloadRoom(), $dee->id);
        Event::assertDispatched(PlayerKicked::class, fn (PlayerKicked $event) => $event->user_id === $dee->id && $event->turns_in_round === 2);
    }

    public function test_leaver_is_removed_from_the_queue_and_skipped(): void
    {
        Queue::fake();
        [$ana, $ben, $cy, $dee] = User::factory()->count(4)->create()->all();
        $room = $this->makeLobby([$ana, $ben, $cy, $dee], rounds: 1);
        $room->artist = $ana->id;
        $room->status = new RoomStatus(
            started: true,
            round: 0,
            time: Carbon::now()->addSeconds(60)->toDateTimeString('second'),
            term: 'apple',
            guesses: 0,
            turn: 0,
            queue: [$ben->id, $cy->id, $dee->id],
        );
        $room->save();

        app(RoomEntranceServiceInterface::class)->leave($cy, $this->reloadRoom());

        $this->assertSame([$ben->id, $dee->id], $this->reloadRoom()->status->queue);

        $this->endTurn();
        $this->assertSame($ben->id, $this->reloadRoom()->artist);
        $this->endTurn();
        $this->assertSame($dee->id, $this->reloadRoom()->artist);
        $this->endTurn();
        $this->assertFalse($this->reloadRoom()->status->started);
    }

    public function test_new_round_reshuffles_without_the_last_artist_drawing_twice_in_a_row(): void
    {
        Queue::fake();
        [$ana, $ben] = User::factory()->count(2)->create()->all();
        $room = $this->makeLobby([$ana, $ben], rounds: 3);
        $room->artist = $ben->id;
        $room->status = new RoomStatus(
            started: true,
            round: 0,
            time: Carbon::now()->addSeconds(60)->toDateTimeString('second'),
            term: 'apple',
            guesses: 0,
            turn: 1,
            queue: [],
            turnInRound: 1,
        );
        $room->save();

        $this->endTurn();

        $room = $this->reloadRoom();
        $this->assertSame(1, $room->status->round);
        $this->assertSame(2, $room->status->turn);
        $this->assertSame(0, $room->status->turnInRound);
        $this->assertSame($ana->id, $room->artist);
        $this->assertSame([$ben->id], $room->status->queue);
    }

    public function test_stale_round_handler_for_an_earlier_turn_self_deletes(): void
    {
        Queue::fake();
        $players = User::factory()->count(3)->create()->all();
        app(GameServiceInterface::class)->start($players[0], $this->makeLobby($players, rounds: 2));
        $room = $this->reloadRoom();
        $staleTime = $room->status->time;

        $this->endTurn();
        $room = $this->reloadRoom();
        $this->assertSame(1, $room->status->turn);

        (new RoundHandler($room, forTurn: 0, forTurnEndsAt: $staleTime))->handle(app(GameServiceInterface::class));

        $this->assertSame(1, $this->reloadRoom()->status->turn);
    }

    public function test_stale_hint_handler_for_an_earlier_turn_in_the_same_round_self_deletes(): void
    {
        Queue::fake();
        Event::fake([RevealHint::class]);
        $players = User::factory()->count(3)->create()->all();
        app(GameServiceInterface::class)->start($players[0], $this->makeLobby($players, rounds: 2));
        $this->endTurn();
        $room = $this->reloadRoom();
        $this->assertSame(0, $room->status->round);

        (new HintHandler($room, forTurn: 0))->handle();

        Event::assertNotDispatched(RevealHint::class);
    }

    public function test_turn_events_carry_turn_and_turns_in_round(): void
    {
        Queue::fake();
        Event::fake([StartRound::class, ArtistTermAssigned::class]);
        $players = User::factory()->count(3)->create()->all();
        app(GameServiceInterface::class)->start($players[0], $this->makeLobby($players, rounds: 2));
        $this->endTurn();

        Event::assertDispatched(StartRound::class, fn (StartRound $event) => $event->turn === 1
            && $event->round === 0
            && $event->turn_in_round === 1
            && $event->turns_in_round === 3);
        Event::assertDispatched(ArtistTermAssigned::class, fn (ArtistTermAssigned $event) => $event->turn === 1);
    }

    public function test_game_view_exposes_turn_progress(): void
    {
        Queue::fake();
        $players = User::factory()->count(3)->create()->all();
        app(GameServiceInterface::class)->start($players[0], $this->makeLobby($players, rounds: 2));
        $this->endTurn();

        $this->actingAs($players[0])
            ->get(route('room.game', $this->reloadRoom()))
            ->assertInertia(fn ($page) => $page
                ->where('room.status.round', 0)
                ->where('room.status.turn', 1)
                ->where('room.status.turn_in_round', 1)
                ->where('room.status.turns_in_round', 3));
    }

    public function test_status_without_turn_fields_hydrates_with_defaults(): void
    {
        $status = (new RoomStatusCast)->get(
            new Room,
            'status',
            json_encode(['started' => true, 'round' => 1, 'time' => '2026-01-01 00:01:00', 'term' => 'apple', 'guesses' => 0]),
            [],
        );

        $this->assertSame(0, $status->turn);
        $this->assertSame([], $status->queue);
        $this->assertSame(0, $status->turnInRound);
        $this->assertSame([], $status->drawn);
    }

    public function test_new_rooms_default_to_three_rounds(): void
    {
        $owner = User::factory()->create();

        $room = app(RoomServiceInterface::class)->create($owner, 'Fresh Room');

        $this->assertSame(3, $room->settings->rounds);
    }
}
