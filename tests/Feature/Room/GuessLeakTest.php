<?php

namespace Tests\Feature\Room;

use App\DataObjects\RoomSettings;
use App\DataObjects\RoomStatus;
use App\Events\ChatMessage;
use App\Events\CloseGuess;
use App\Events\CorrectGuess;
use App\Events\RevealHint;
use App\Http\Contracts\GameActionServiceInterface;
use App\Jobs\HintHandler;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class GuessLeakTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Room::query()->delete();
        User::query()->delete();
        Carbon::setTestNow('2026-01-01 00:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Room::query()->delete();
        User::query()->delete();
        parent::tearDown();
    }

    /** @return array{0: Room, 1: User, 2: User} [room, artist, guesser] */
    private function makeTurn(string $term, int $secondsIn = 0): array
    {
        [$artist, $guesser] = User::factory()->count(2)->create()->all();
        $startsAt = Carbon::now()->subSeconds($secondsIn);

        $room = Room::create([
            'name' => 'Leak Room',
            'owner' => $artist->id,
            'artist' => $artist->id,
            'users' => collect([$artist, $guesser])->map(fn (User $player) => [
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
            'status' => new RoomStatus(
                started: true,
                round: 0,
                time: $startsAt->copy()->addSeconds(60)->toDateTimeString('second'),
                term: $term,
                guesses: 0,
                turn: 1,
                startsAt: $startsAt->toDateTimeString('second'),
            ),
        ]);

        return [$room, $artist, $guesser];
    }

    private function reloadRoom(): Room
    {
        return Room::query()->firstOrFail();
    }

    public function test_punctuation_and_accents_still_count_as_correct(): void
    {
        foreach (['night owl!', 'Night-Owl', '  níght   öwl?? '] as $guess) {
            Queue::fake();
            Room::query()->delete();
            User::query()->delete();
            [$room, , $guesser] = $this->makeTurn('night owl');

            app(GameActionServiceInterface::class)->handleGuess($guesser, $room, $guess);

            $this->assertTrue($this->reloadRoom()->users->firstWhere('id', $guesser->id)->guessed, "'{$guess}' should match");
        }
    }

    public function test_accented_term_matches_a_plain_guess(): void
    {
        Queue::fake();
        [$room, , $guesser] = $this->makeTurn('crème brûlée');

        app(GameActionServiceInterface::class)->handleGuess($guesser, $room, 'creme brulee');

        $this->assertTrue($this->reloadRoom()->users->firstWhere('id', $guesser->id)->guessed);
    }

    public function test_near_miss_is_only_sent_to_the_guesser(): void
    {
        Queue::fake();
        Event::fake([ChatMessage::class, CloseGuess::class, CorrectGuess::class]);
        [$room, , $guesser] = $this->makeTurn('night owl');

        // One letter off (Levenshtein 1).
        app(GameActionServiceInterface::class)->handleGuess($guesser, $room, 'night owls');

        $room = $this->reloadRoom();
        $seat = $room->users->firstWhere('id', $guesser->id);
        $this->assertFalse($seat->guessed);
        $this->assertSame(1, $seat->guesses);
        $this->assertCount(0, $room->chat);
        Event::assertNotDispatched(ChatMessage::class);
        Event::assertNotDispatched(CorrectGuess::class);
        Event::assertDispatched(CloseGuess::class, function (CloseGuess $event) use ($room, $guesser) {
            $channel = $event->broadcastOn();

            return $channel instanceof PrivateChannel
                && $channel->name === "private-room.{$room->id}.user.{$guesser->id}"
                && $event->guess === 'night owls';
        });
    }

    public function test_guess_containing_the_answer_is_only_sent_to_the_guesser(): void
    {
        Queue::fake();
        Event::fake([ChatMessage::class, CloseGuess::class]);
        [$room, , $guesser] = $this->makeTurn('cat');

        app(GameActionServiceInterface::class)->handleGuess($guesser, $room, 'is it a cat or a dog');

        $this->assertCount(0, $this->reloadRoom()->chat);
        Event::assertNotDispatched(ChatMessage::class);
        Event::assertDispatched(CloseGuess::class);
    }

    public function test_one_letter_off_a_short_term_is_an_ordinary_wrong_guess(): void
    {
        Queue::fake();
        Event::fake([ChatMessage::class, CloseGuess::class]);
        [$room, , $guesser] = $this->makeTurn('cat');

        app(GameActionServiceInterface::class)->handleGuess($guesser, $room, 'bat');

        $this->assertSame('bat', $this->reloadRoom()->chat->last()->message);
        Event::assertDispatched(ChatMessage::class);
        Event::assertNotDispatched(CloseGuess::class);
    }

    public function test_far_off_guess_is_still_broadcast(): void
    {
        Queue::fake();
        Event::fake([ChatMessage::class, CloseGuess::class]);
        [$room, , $guesser] = $this->makeTurn('night owl');

        app(GameActionServiceInterface::class)->handleGuess($guesser, $room, 'early bird');

        $this->assertSame('early bird', $this->reloadRoom()->chat->last()->message);
        Event::assertDispatched(ChatMessage::class);
        Event::assertNotDispatched(CloseGuess::class);
    }

    public function test_hint_handler_never_reveals_more_than_half_of_the_letters(): void
    {
        Queue::fake();
        Event::fake([RevealHint::class]);
        [$room] = $this->makeTurn('apple');

        // 'apple' has 5 letters, so at most 2 are revealed.
        (new HintHandler($room, forTurn: 1, hintsRevealed: 1))->handle();
        Event::assertDispatched(RevealHint::class, fn (RevealHint $event) => $event->hint === 'a p _ _ _');
        Queue::assertNotPushed(HintHandler::class);

        Event::fake([RevealHint::class]);
        (new HintHandler($room, forTurn: 1, hintsRevealed: 2))->handle();
        Event::assertNotDispatched(RevealHint::class);
    }

    public function test_game_view_hint_is_capped_at_half_of_the_letters(): void
    {
        Queue::fake();
        // 55s into the turn would be 5 reveals; 'apple' caps at 2.
        [$room, , $guesser] = $this->makeTurn('apple', secondsIn: 55);

        $this->actingAs($guesser)
            ->get(route('room.game', $room))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('room.status.hint', 'a p _ _ _'));
    }

    public function test_chat_during_a_game_returns_conflict(): void
    {
        Queue::fake();
        [$room, , $guesser] = $this->makeTurn('apple');

        $this->actingAs($guesser)
            ->postJson(route('room.send.message', $room), ['message' => 'hello'])
            ->assertStatus(409)
            ->assertJsonStructure(['message']);

        $this->assertCount(0, $this->reloadRoom()->chat);
    }
}
