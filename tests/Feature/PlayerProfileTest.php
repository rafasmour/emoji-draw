<?php

namespace Tests\Feature;

use App\DataObjects\DrawingStats;
use App\DataObjects\GuessingStats;
use App\DataObjects\UserStats;
use App\Http\Contracts\StatsServiceInterface;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery\MockInterface;
use Tests\TestCase;

class PlayerProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        User::query()->delete();
    }

    protected function tearDown(): void
    {
        User::query()->delete();
        parent::tearDown();
    }

    public function test_profile_page_shows_the_stats_from_the_stats_service(): void
    {
        $player = User::factory()->create(['name' => 'Ana']);
        $viewer = User::factory()->create();

        $this->mock(StatsServiceInterface::class, fn (MockInterface $mock) => $mock
            ->shouldReceive('forUser')
            ->once()
            ->withArgs(fn (User $user) => $user->is($player))
            ->andReturn(new UserStats(
                games: 4,
                drawing: new DrawingStats(turns: 6, guessed: 4, unguessed: 2, first_guess_seconds: 50),
                guessing: new GuessingStats(guesses: 30, correct: 9, first: 3, seconds: 120),
            )));

        $this
            ->actingAs($viewer)
            ->get(route('profile.show', $player))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('profile/show')
                ->where('player.id', $player->id)
                ->where('player.name', 'Ana')
                ->where('player.is_guest', false)
                ->missing('player.email')
                ->where('is_self', false)
                ->where('stats.games', 4)
                ->where('stats.drawing.turns', 6)
                ->where('stats.drawing.guessed', 4)
                ->where('stats.drawing.unguessed', 2)
                ->where('stats.drawing.guessed_percent', 66.7)
                ->where('stats.drawing.average_seconds_to_first_guess', 12.5)
                ->where('stats.guessing.guesses', 30)
                ->where('stats.guessing.correct', 9)
                ->where('stats.guessing.first', 3)
                ->where('stats.guessing.accuracy_percent', 30)
                ->where('stats.guessing.first_guess_percent', 33.3)
                ->where('stats.guessing.average_seconds', 13.3)
            );
    }

    public function test_profile_page_reads_recorded_stats(): void
    {
        $player = User::factory()->create();
        User::where('id', $player->id)->update(['stats' => [
            'games' => 2,
            'drawing' => ['turns' => 3, 'guessed' => 3, 'unguessed' => 0, 'first_guess_seconds' => 30],
            'guessing' => ['guesses' => 5, 'correct' => 4, 'first' => 1, 'seconds' => 40],
        ]]);

        $this
            ->actingAs($player)
            ->get(route('profile.show', $player))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('is_self', true)
                ->where('stats.games', 2)
                ->where('stats.drawing.turns', 3)
                ->where('stats.guessing.correct', 4)
                ->where('stats.guessing.average_seconds', 10)
            );
    }

    public function test_player_without_games_has_empty_stats(): void
    {
        $player = User::factory()->create();

        $this
            ->actingAs($player)
            ->get(route('profile.show', $player))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.games', 0)
                ->where('stats.drawing.turns', 0)
                ->where('stats.drawing.guessed_percent', null)
                ->where('stats.drawing.average_seconds_to_first_guess', null)
                ->where('stats.guessing.guesses', 0)
                ->where('stats.guessing.accuracy_percent', null)
                ->where('stats.guessing.first_guess_percent', null)
                ->where('stats.guessing.average_seconds', null)
            );
    }

    public function test_brand_new_visitor_can_view_a_profile_as_a_guest(): void
    {
        $player = User::factory()->create();

        $this
            ->get(route('profile.show', $player))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('profile/show')
                ->where('is_self', false)
            );

        $this->assertAuthenticated();
        $this->assertTrue((bool) auth()->user()->is_guest);
    }

    public function test_profile_shows_the_uploaded_picture(): void
    {
        Storage::fake('public');
        $player = User::factory()->create();
        $player->forceFill(['avatar' => 'avatars/ana.png'])->save();
        $viewer = User::factory()->create();

        $this
            ->actingAs($viewer)
            ->get(route('profile.show', $player))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('player.avatar_url', Storage::disk('public')->url('avatars/ana.png'))
            );

        $this
            ->actingAs($viewer)
            ->get(route('profile.show', $viewer))
            ->assertInertia(fn (Assert $page) => $page->where('player.avatar_url', null));
    }

    public function test_guest_profiles_can_be_viewed(): void
    {
        $guest = User::factory()->create(['is_guest' => true]);
        $viewer = User::factory()->create();

        $this
            ->actingAs($viewer)
            ->get(route('profile.show', $guest))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('player.id', $guest->id)
                ->where('player.is_guest', true)
            );
    }

    public function test_unknown_player_is_not_found(): void
    {
        $viewer = User::factory()->create();

        $this
            ->actingAs($viewer)
            ->get(route('profile.show', ['user' => 'no-such-player']))
            ->assertNotFound();

        $this
            ->actingAs($viewer)
            ->get(route('profile.show', ['user' => '64b7f0c2a1b2c3d4e5f60718']))
            ->assertNotFound();
    }
}
