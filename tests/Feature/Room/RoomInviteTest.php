<?php

namespace Tests\Feature\Room;

use App\DataObjects\RoomSettings;
use App\DataObjects\RoomStatus;
use App\DataObjects\RoomUser;
use App\Models\Room;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoomInviteTest extends TestCase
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

    private function makeRoom(User $owner, array $extraUsers = [], int $cap = 8, array $kickedUsers = []): Room
    {
        $users = [
            ['id' => $owner->id, 'name' => $owner->name, 'score' => 0, 'guesses' => 0, 'correct_guesses' => 0, 'guessed' => false, 'room_token' => null],
        ];

        foreach ($extraUsers as $user) {
            $users[] = ['id' => $user->id, 'name' => $user->name, 'score' => 0, 'guesses' => 0, 'correct_guesses' => 0, 'guessed' => false, 'room_token' => null];
        }

        return Room::create([
            'name' => "Test Room {$owner->id}",
            'owner' => $owner->id,
            'users' => $users,
            'settings' => new RoomSettings(difficulty: 'easy', public: false, cap: $cap, rounds: 3, categories: [], language: 'en', timeLimit: 60),
            'chat' => [],
            'canvas' => [],
            'kicked_users' => $kickedUsers,
            'status' => new RoomStatus(started: false, round: 0, time: '0', term: '', guesses: 0),
        ]);
    }

    private function reloadRoom(Room $room): Room
    {
        return Room::query()->findOrFail($room->id);
    }

    public function test_invite_link_joins_the_room_and_opens_the_lobby(): void
    {
        $owner = User::factory()->create();
        $joiner = User::factory()->create();
        $room = $this->makeRoom($owner);

        $this
            ->actingAs($joiner)
            ->get(route('room.invite', $room))
            ->assertRedirect(route('room.lobby', $room));

        $this->assertTrue($this->reloadRoom($room)->users->contains('id', $joiner->id));
    }

    public function test_invite_link_joins_a_brand_new_visitor_as_a_guest(): void
    {
        $owner = User::factory()->create();
        $room = $this->makeRoom($owner);

        $this
            ->get(route('room.invite', $room))
            ->assertRedirect(route('room.lobby', $room));

        $this->assertAuthenticated();
        $guest = auth()->user();
        $this->assertTrue((bool) $guest->is_guest);
        $this->assertTrue($this->reloadRoom($room)->users->contains('id', $guest->id));
    }

    public function test_invite_link_sends_the_joiner_into_a_running_game(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $joiner = User::factory()->create();
        $room = $this->makeRoom($owner, [$other]);
        $room->artist = $owner->id;
        $room->status = new RoomStatus(started: true, round: 0, time: '2099-01-01 00:00:00', term: 'apple', guesses: 0, queue: [$other->id]);
        $room->save();

        $this
            ->actingAs($joiner)
            ->get(route('room.invite', $room))
            ->assertRedirect(route('room.game', $room));

        $room = $this->reloadRoom($room);
        $this->assertTrue($room->users->contains('id', $joiner->id));
        $this->assertSame([$other->id, $joiner->id], $room->status->queue);
    }

    public function test_invite_link_for_a_player_already_in_the_room_just_opens_it(): void
    {
        $owner = User::factory()->create();
        $room = $this->makeRoom($owner);

        $this
            ->actingAs($owner)
            ->get(route('room.invite', $room))
            ->assertRedirect(route('room.lobby', $room));

        $room = $this->reloadRoom($room);
        $this->assertCount(1, $room->users->filter(fn (RoomUser $user) => $user->id === $owner->id));
        $this->assertCount(0, $room->chat);
    }

    public function test_kicked_player_following_an_invite_goes_to_the_rooms_list_with_a_flash(): void
    {
        $owner = User::factory()->create();
        $kicked = User::factory()->create();
        $room = $this->makeRoom($owner, kickedUsers: [$kicked->id]);

        $this
            ->actingAs($kicked)
            ->get(route('room.invite', $room))
            ->assertRedirect(route('room.rooms'))
            ->assertSessionHas('error', "You can't enter this room. You were kicked by the owner and can't rejoin.");

        $this->assertFalse($this->reloadRoom($room)->users->contains('id', $kicked->id));
    }

    public function test_invite_to_a_full_room_goes_to_the_rooms_list_with_a_flash(): void
    {
        $owner = User::factory()->create();
        $joiner = User::factory()->create();
        $room = $this->makeRoom($owner, cap: 1);

        $this
            ->actingAs($joiner)
            ->get(route('room.invite', $room))
            ->assertRedirect(route('room.rooms'))
            ->assertSessionHas('error', 'Room is full.');

        $this->assertCount(1, $this->reloadRoom($room)->users);
    }

    public function test_invite_to_a_missing_room_goes_to_the_rooms_list_with_a_flash(): void
    {
        $joiner = User::factory()->create();

        $this
            ->actingAs($joiner)
            ->get(route('room.invite', ['roomId' => 'missing-room-id']))
            ->assertRedirect(route('room.rooms'))
            ->assertSessionHas('error', 'Room not found.');
    }

    public function test_invite_error_flash_is_shared_with_the_rooms_page(): void
    {
        $joiner = User::factory()->create();

        $this
            ->actingAs($joiner)
            ->followingRedirects()
            ->get(route('room.invite', ['roomId' => 'missing-room-id']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('room/index')
                ->where('flash.error', 'Room not found.')
            );
    }

    public function test_rooms_page_has_no_flash_by_default(): void
    {
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->get(route('room.rooms'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('flash.error', null));
    }
}
