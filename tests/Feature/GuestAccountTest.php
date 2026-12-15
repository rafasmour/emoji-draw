<?php

namespace Tests\Feature;

use App\DataObjects\RoomSettings;
use App\DataObjects\RoomStatus;
use App\Events\PlayerUpdated;
use App\Models\Room;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GuestAccountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Room::query()->delete();
        User::query()->delete();
    }

    protected function tearDown(): void
    {
        Room::query()->delete();
        User::query()->delete();
        parent::tearDown();
    }

    private function makeGuest(): User
    {
        return User::factory()->create([
            'name' => 'Guest_ABC123',
            'email' => 'guest_123@guest.local',
            'password' => null,
            'is_guest' => true,
        ]);
    }

    private function makeRoom(User $owner, array $extraUsers = []): Room
    {
        $users = [
            ['id' => $owner->id, 'name' => $owner->name, 'score' => 120, 'guesses' => 3, 'correct_guesses' => 1, 'guessed' => true, 'room_token' => null],
        ];

        foreach ($extraUsers as $user) {
            $users[] = ['id' => $user->id, 'name' => $user->name, 'score' => 0, 'guesses' => 0, 'correct_guesses' => 0, 'guessed' => false, 'room_token' => null];
        }

        return Room::create([
            'name' => 'Test Room',
            'owner' => $owner->id,
            'users' => $users,
            'settings' => new RoomSettings(difficulty: 'easy', public: true, cap: 8, rounds: 3, categories: [], language: 'en', timeLimit: 60),
            'chat' => [],
            'canvas' => [],
            'kicked_users' => [],
            'status' => new RoomStatus(started: false, round: 0, time: '0', term: '', guesses: 0),
        ]);
    }

    private function register(User $as, string $name = 'Ana', string $email = 'ana@example.com')
    {
        return $this->actingAs($as)->post(route('register.store'), [
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
    }

    public function test_guest_registering_upgrades_the_same_user(): void
    {
        $guest = $this->makeGuest();

        $this->register($guest)->assertRedirect(route('room.rooms', absolute: false));

        $this->assertDatabaseCount('users', 1);
        $user = $guest->fresh();
        $this->assertFalse($user->is_guest);
        $this->assertSame('Ana', $user->name);
        $this->assertSame('ana@example.com', $user->email);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_guest_registering_keeps_their_room_seat_and_score(): void
    {
        Event::fake([PlayerUpdated::class]);
        $guest = $this->makeGuest();
        $other = User::factory()->create(['name' => 'Ben']);
        $room = $this->makeRoom($guest, [$other]);

        $this->register($guest)->assertSessionHasNoErrors();

        $room->refresh();
        $seat = $room->users->firstWhere('id', $guest->id);
        $this->assertSame('Ana', $seat->name);
        $this->assertSame(120, $seat->score);
        $this->assertSame(1, $seat->correct_guesses);
        $this->assertTrue($seat->guessed);
        $this->assertSame('Ben', $room->users->firstWhere('id', $other->id)->name);
        $this->assertSame($guest->id, $room->owner);

        Event::assertDispatched(PlayerUpdated::class, fn (PlayerUpdated $e) => $e->user_id === $guest->id && $e->name === 'Ana');
    }

    public function test_guest_cannot_claim_an_email_that_is_already_taken(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);
        $guest = $this->makeGuest();

        $this->register($guest)->assertSessionHasErrors('email');

        $this->assertTrue($guest->fresh()->is_guest);
    }

    public function test_register_page_prefills_a_guest_nickname(): void
    {
        $guest = $this->makeGuest();
        $guest->update(['name' => 'Ana the Artist']);

        $this->actingAs($guest)
            ->get(route('register'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/register')
                ->where('defaultName', 'Ana the Artist'));
    }

    public function test_register_page_does_not_prefill_a_generated_guest_name(): void
    {
        $this->actingAs($this->makeGuest())
            ->get(route('register'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/register')
                ->where('defaultName', null));
    }

    public function test_guest_can_open_the_profile_page(): void
    {
        $guest = $this->makeGuest();

        $this->actingAs($guest)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/profile'));
    }

    public function test_guest_can_change_their_nickname_but_not_their_email(): void
    {
        $guest = $this->makeGuest();

        $this->actingAs($guest)
            ->patch(route('profile.update'), ['name' => 'Speedy', 'email' => 'speedy@example.com'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $guest->refresh();
        $this->assertSame('Speedy', $guest->name);
        $this->assertSame('guest_123@guest.local', $guest->email);
        $this->assertTrue($guest->is_guest);
    }

    public function test_guest_still_cannot_reach_password_or_delete_account(): void
    {
        $guest = $this->makeGuest();

        $this->actingAs($guest)->get(route('password.edit'))->assertRedirect(route('home'));
        $this->actingAs($guest)->delete(route('profile.destroy'), ['password' => ''])->assertRedirect(route('home'));

        $this->assertNotNull($guest->fresh());
    }

    public function test_name_change_updates_the_room_seat_and_broadcasts_it(): void
    {
        Event::fake([PlayerUpdated::class]);
        $owner = User::factory()->create(['name' => 'Owner']);
        $guest = $this->makeGuest();
        $room = $this->makeRoom($owner, [$guest]);

        $this->actingAs($guest)
            ->patch(route('profile.update'), ['name' => 'Speedy'])
            ->assertSessionHasNoErrors();

        $room->refresh();
        $this->assertSame('Speedy', $room->users->firstWhere('id', $guest->id)->name);
        $this->assertSame('Owner', $room->users->firstWhere('id', $owner->id)->name);
        $this->assertSame(120, $room->users->firstWhere('id', $owner->id)->score);

        Event::assertDispatched(PlayerUpdated::class, function (PlayerUpdated $e) use ($guest, $room) {
            return $e->user_id === $guest->id
                && $e->name === 'Speedy'
                && $e->broadcastOn() == [new PrivateChannel("room.{$room->id}")];
        });
    }

    public function test_unchanged_name_or_no_room_does_not_broadcast(): void
    {
        Event::fake([PlayerUpdated::class]);
        $user = User::factory()->create(['name' => 'Ana']);
        $loner = User::factory()->create(['name' => 'Cy']);
        $this->makeRoom($user);

        $this->actingAs($user)
            ->patch(route('profile.update'), ['name' => 'Ana', 'email' => 'new@example.com'])
            ->assertSessionHasNoErrors();
        $this->actingAs($loner)
            ->patch(route('profile.update'), ['name' => 'Cyrus', 'email' => $loner->email])
            ->assertSessionHasNoErrors();

        $this->assertSame('Cyrus', $loner->fresh()->name);
        Event::assertNotDispatched(PlayerUpdated::class);
    }
}
