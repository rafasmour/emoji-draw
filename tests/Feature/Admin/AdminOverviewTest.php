<?php

namespace Tests\Feature\Admin;

use App\DataObjects\RoomSettings;
use App\DataObjects\RoomStatus;
use App\Http\Contracts\StatsServiceInterface;
use App\Models\Room;
use App\Models\Term;
use App\Models\User;
use Carbon\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminOverviewTest extends TestCase
{
    private const KEY = 'correct-horse-battery-staple';

    protected function setUp(): void
    {
        parent::setUp();
        Room::query()->delete();
        User::query()->delete();
        Term::query()->delete();
        config(['admin.key' => self::KEY]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Room::query()->delete();
        User::query()->delete();
        Term::query()->delete();
        parent::tearDown();
    }

    private function makeRoom(User $owner, array $others = [], ?RoomStatus $status = null, string $name = 'Lobby Room'): Room
    {
        return Room::create([
            'name' => $name,
            'owner' => $owner->id,
            'users' => collect([$owner, ...$others])->map(fn (User $user) => [
                'id' => $user->id, 'name' => $user->name, 'score' => 0, 'guesses' => 0,
                'correct_guesses' => 0, 'guessed' => false, 'room_token' => null,
            ])->all(),
            'settings' => new RoomSettings(difficulty: 'easy', public: true, cap: 8, rounds: 3, categories: [], language: 'en', timeLimit: 60),
            'chat' => [],
            'canvas' => [],
            'kicked_users' => [],
            'status' => $status ?? new RoomStatus(started: false, round: 0, time: '0', term: '', guesses: 0),
        ]);
    }

    /** @param  array<string, mixed>  $stats */
    private function giveStats(User $user, array $stats): void
    {
        User::where('id', $user->id)->update(['stats' => $stats]);
    }

    private function asAdmin(): static
    {
        return $this->withSession(['admin' => true]);
    }

    public function test_every_admin_route_is_missing_when_no_key_is_configured(): void
    {
        config(['admin.key' => null]);

        $this->get(route('admin'))->assertNotFound();
        $this->post(route('admin.login'), ['key' => ''])->assertNotFound();
        $this->asAdmin()->get(route('admin.overview'))->assertNotFound();
        $this->asAdmin()->post(route('admin.logout'))->assertNotFound();

        config(['admin.key' => '']);
        $this->asAdmin()->get(route('admin.overview'))->assertNotFound();
    }

    public function test_login_page_renders_and_skips_ahead_for_admins(): void
    {
        $this->get(route('admin'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/login'));

        $this->asAdmin()->get(route('admin'))->assertRedirect(route('admin.overview'));
    }

    public function test_wrong_key_is_rejected_and_attempts_are_throttled(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('admin'))
                ->post(route('admin.login'), ['key' => 'nope'])
                ->assertRedirect(route('admin'))
                ->assertSessionHasErrors('key')
                ->assertSessionMissing('admin');
        }

        $this->from(route('admin'))
            ->post(route('admin.login'), ['key' => self::KEY])
            ->assertRedirect(route('admin'))
            ->assertSessionHasErrors(['key' => 'Too many attempts. Wait a minute and try again.'])
            ->assertSessionMissing('admin');
    }

    public function test_the_wrong_key_is_not_kept_in_the_session(): void
    {
        $this->from(route('admin'))->post(route('admin.login'), ['key' => 'my-guess']);

        $this->assertNull(session()->getOldInput('key'));
    }

    public function test_correct_key_opens_the_overview(): void
    {
        $this->post(route('admin.login'), ['key' => self::KEY])
            ->assertRedirect(route('admin.overview'))
            ->assertSessionHas('admin', true);

        $this->get(route('admin.overview'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/overview')->has('overview'));
    }

    public function test_overview_needs_an_admin_session(): void
    {
        $this->get(route('admin.overview'))->assertRedirect(route('admin'));
    }

    public function test_logout_ends_the_admin_session(): void
    {
        $this->asAdmin()->post(route('admin.logout'))->assertRedirect(route('admin'));

        $this->assertNull(session('admin'));
        $this->get(route('admin.overview'))->assertRedirect(route('admin'));
    }

    public function test_visiting_admin_never_creates_a_guest(): void
    {
        $this->get(route('admin'));
        $this->post(route('admin.login'), ['key' => 'nope']);
        $this->get(route('admin.overview'));
        $this->post(route('admin.login'), ['key' => self::KEY]);
        $this->get(route('admin.overview'))->assertOk();

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_overview_reports_rooms_players_users_stats_and_terms(): void
    {
        Carbon::setTestNow('2026-02-08 12:00:00');
        User::factory()->create(['name' => 'Old']);
        Carbon::setTestNow('2026-03-10 12:00:00');
        $ana = User::factory()->create(['name' => 'Ana']);
        $ben = User::factory()->create(['name' => 'Ben']);
        $cy = User::factory()->create(['name' => 'Guest_CY', 'is_guest' => true, 'password' => null]);

        $this->makeRoom($ana, [$cy], new RoomStatus(
            started: true, round: 1, time: '0', term: 'apple', guesses: 0, turn: 3, queue: [$cy->id], turnInRound: 0,
        ), 'Game Room');
        $this->makeRoom($ben);

        $this->giveStats($ana, ['games' => 3, 'drawing' => ['turns' => 4, 'guessed' => 3, 'unguessed' => 1, 'first_guess_seconds' => 30],
            'guessing' => ['guesses' => 10, 'correct' => 5, 'first' => 2, 'seconds' => 50]]);
        $this->giveStats($cy, ['games' => 1, 'drawing' => ['turns' => 1, 'guessed' => 1, 'unguessed' => 0, 'first_guess_seconds' => 10],
            'guessing' => ['guesses' => 10, 'correct' => 8, 'first' => 4, 'seconds' => 40]]);

        Term::factory()->create(['value' => 'apple', 'difficulty' => 'easy', 'category' => 'food']);
        Term::factory()->create(['value' => 'pear', 'difficulty' => 'easy', 'category' => 'food']);
        Term::factory()->create(['value' => 'volcano', 'difficulty' => 'hard', 'category' => 'nature']);

        $this->asAdmin()->get(route('admin.overview'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/overview')
                ->where('overview.rooms_in_game', 1)
                ->where('overview.players_in_rooms', 3)
                ->has('overview.rooms', 2)
                ->where('overview.rooms.0.name', 'Game Room')
                ->where('overview.rooms.0.in_game', true)
                ->where('overview.rooms.0.players', 2)
                ->where('overview.rooms.0.cap', 8)
                ->where('overview.rooms.0.owner', 'Ana')
                ->where('overview.rooms.0.round', 2)
                ->where('overview.rooms.0.rounds', 3)
                ->where('overview.rooms.0.turn_in_round', 1)
                ->where('overview.rooms.0.turns_in_round', 2)
                ->where('overview.rooms.1.name', 'Lobby Room')
                ->where('overview.rooms.1.in_game', false)
                ->where('overview.registered_users', 3)
                ->where('overview.guest_users', 1)
                ->where('overview.new_accounts_this_week', 2)
                ->where('overview.stats.games', 4)
                ->where('overview.stats.drawing.turns', 5)
                ->where('overview.stats.guessing.guesses', 20)
                ->where('overview.stats.guessing.correct', 13)
                ->where('overview.stats.guessing.accuracy_percent', 65)
                ->where('overview.top_by_games.0.name', 'Ana')
                ->where('overview.top_by_games.0.stats.games', 3)
                ->where('overview.top_by_games.0.avatar', null)
                ->where('overview.top_by_correct.0.name', 'Guest_CY')
                ->where('overview.top_by_correct.0.is_guest', true)
                ->has('overview.top_by_games', 2)
                ->where('overview.terms_total', 3)
                ->where('overview.terms_by_difficulty', ['easy' => 2, 'medium' => 0, 'hard' => 1])
                ->where('overview.terms_by_difficulty', fn ($counts) => $counts->keys()->all() === Term::DIFFICULTIES)
                ->where('overview.terms_by_category', fn ($counts) => $counts->keys()->all() === Term::CATEGORIES)
                ->where('overview.terms_by_category.food', 2)
                ->where('overview.terms_by_category.nature', 1)
                ->where('overview.terms_by_category.animals', 0)
                ->etc()
            );
    }

    public function test_stats_totals_and_top_players_are_aggregated_in_the_database(): void
    {
        $stats = app(StatsServiceInterface::class);
        $this->assertSame(0, $stats->totals()->games);
        $this->assertSame([], $stats->topPlayers());

        $players = collect(range(1, 12))->map(fn (int $i) => tap(User::factory()->create(['name' => "P{$i}"]),
            fn (User $user) => $this->giveStats($user, ['games' => $i, 'guessing' => ['correct' => 13 - $i]])));
        User::factory()->create(['name' => 'Never played']);

        $this->assertSame(78, $stats->totals()->games);
        $this->assertSame(78, $stats->totals()->guessing->correct);

        $byGames = $stats->topPlayers('games');
        $this->assertCount(10, $byGames);
        $this->assertSame(['P12', 'P11', 'P10'], array_map(fn ($p) => $p->name, array_slice($byGames, 0, 3)));
        $this->assertSame($players[11]->id, $byGames[0]->id);

        $this->assertSame('P1', $stats->topPlayers('correct', 3)[0]->name);
    }
}
