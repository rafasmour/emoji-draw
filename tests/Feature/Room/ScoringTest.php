<?php

namespace Tests\Feature\Room;

use App\DataObjects\RoomSettings;
use App\DataObjects\RoomStatus;
use App\Events\CorrectGuess;
use App\Http\Contracts\GameActionServiceInterface;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ScoringTest extends TestCase
{
    private const TURN_STARTS_AT = '2026-01-01 00:00:00';

    protected function setUp(): void
    {
        parent::setUp();
        Room::query()->delete();
        User::query()->delete();
        Carbon::setTestNow(self::TURN_STARTS_AT);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Room::query()->delete();
        User::query()->delete();
        parent::tearDown();
    }

    /**
     * A live 60s turn: the first player draws "apple", everyone else guesses.
     *
     * @param  array<int, User>  $players
     */
    private function makeTurn(array $players): Room
    {
        return Room::create([
            'name' => 'Scoring Room',
            'owner' => $players[0]->id,
            'artist' => $players[0]->id,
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
            'status' => new RoomStatus(
                started: true,
                round: 0,
                time: Carbon::parse(self::TURN_STARTS_AT)->addSeconds(60)->toDateTimeString('second'),
                term: 'apple',
                guesses: 0,
                startsAt: self::TURN_STARTS_AT,
            ),
        ]);
    }

    private function guessAfter(int $seconds, User $guesser): void
    {
        Carbon::setTestNow(Carbon::parse(self::TURN_STARTS_AT)->addSeconds($seconds));
        app(GameActionServiceInterface::class)->handleGuess($guesser, Room::query()->firstOrFail(), 'apple');
    }

    private function scoreOf(User $player): int
    {
        return Room::query()->firstOrFail()->users->firstWhere('id', $player->id)->score;
    }

    public function test_worked_example_from_the_readme(): void
    {
        Queue::fake();
        Event::fake([CorrectGuess::class]);
        [$ana, $ben, $cy, $dee] = User::factory()->count(4)->create()->all();
        $this->makeTurn([$ana, $ben, $cy, $dee]);

        // Ben: 48s left, 1st → (50 + 450 × 0.8) × 1.0 + 100 = 510; Ana gets 510 / 3 = 170.
        $this->guessAfter(12, $ben);
        $this->assertSame(510, $this->scoreOf($ben));
        $this->assertSame(170, $this->scoreOf($ana));

        // Cy: 30s left, 2nd → floor((50 + 450 × 0.5) × 0.9) = 247; Ana gets floor(247 / 3) = 82.
        $this->guessAfter(30, $cy);
        $this->assertSame(247, $this->scoreOf($cy));
        $this->assertSame(170 + 82, $this->scoreOf($ana));

        // Dee never guesses.
        $this->assertSame(0, $this->scoreOf($dee));
        $this->assertSame(252, $this->scoreOf($ana));

        Event::assertDispatched(CorrectGuess::class, fn (CorrectGuess $event) => $event->user_id === $ben->id
            && $event->guesser_score === 510
            && $event->artist_score === 170
            && $event->is_first_guess);
        Event::assertDispatched(CorrectGuess::class, fn (CorrectGuess $event) => $event->user_id === $cy->id
            && $event->guesser_score === 247
            && $event->artist_score === 82
            && ! $event->is_first_guess);
    }

    public function test_each_earlier_guesser_takes_ten_percent_down_to_half(): void
    {
        Queue::fake();
        $players = User::factory()->count(8)->create()->all();
        $this->makeTurn($players);
        $guessers = array_slice($players, 1);

        // Everyone guesses instantly (60s left = 500 time points).
        foreach ($guessers as $guesser) {
            $this->guessAfter(0, $guesser);
        }

        $this->assertSame(
            [600, 450, 400, 350, 300, 250, 250],
            array_map(fn (User $guesser) => $this->scoreOf($guesser), $guessers),
        );
        // The artist earns the average, not a share of every guess: 85+64+57+50+42+35+35.
        $this->assertSame(368, $this->scoreOf($players[0]));
    }

    public function test_slowest_guess_scores_the_minimum(): void
    {
        Queue::fake();
        [$ana, $ben, $cy] = User::factory()->count(3)->create()->all();
        $this->makeTurn([$ana, $ben, $cy]);

        $this->guessAfter(10, $cy);
        $this->guessAfter(60, $ben);

        // 0s left → 50 time points, 2nd guesser → × 0.9.
        $this->assertSame(45, $this->scoreOf($ben));
    }

    public function test_artist_scores_nothing_when_nobody_guesses(): void
    {
        Queue::fake();
        [$ana, $ben] = User::factory()->count(2)->create()->all();
        $this->makeTurn([$ana, $ben]);

        Carbon::setTestNow(Carbon::parse(self::TURN_STARTS_AT)->addSeconds(20));
        app(GameActionServiceInterface::class)->handleGuess($ben, Room::query()->firstOrFail(), 'pear');

        $this->assertSame(0, $this->scoreOf($ana));
        $this->assertSame(0, $this->scoreOf($ben));
    }
}
