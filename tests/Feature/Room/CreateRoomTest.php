<?php

namespace Tests\Feature\Room;

use App\DataObjects\RoomSettings;
use App\DataObjects\RoomStatus;
use App\Events\Leave;
use App\Http\Contracts\RoomEntranceServiceInterface;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class CreateRoomTest extends TestCase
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

    private function makeRoom(User $owner, array $extraUsers = []): Room
    {
        $users = collect([$owner, ...$extraUsers])->map(fn (User $user) => [
            'id' => $user->id,
            'name' => $user->name,
            'score' => 0,
            'guesses' => 0,
            'correct_guesses' => 0,
            'guessed' => false,
            'room_token' => null,
        ])->all();

        return Room::create([
            'name' => "Test Room {$owner->id}",
            'owner' => $owner->id,
            'users' => $users,
            'settings' => new RoomSettings(difficulty: 'easy', public: true, cap: 8, rounds: 3, categories: [], language: 'en', timeLimit: 60),
            'chat' => [],
            'canvas' => [],
            'kicked_users' => [],
            'status' => new RoomStatus(started: false, round: 0, time: '0', term: '', guesses: 0),
        ]);
    }

    private function roomNamed(string $name): ?Room
    {
        return Room::query()->get()->firstWhere('name', $name);
    }

    public function test_user_can_create_a_room(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('room.create'), ['name' => 'Sneaky Owls 42']);

        $room = $this->roomNamed('Sneaky Owls 42');
        $this->assertNotNull($room);
        $response->assertRedirect(route('room.lobby', $room));
        $this->assertSame($user->id, $room->owner);
        $this->assertTrue($room->users->contains('id', $user->id));
    }

    public function test_creating_a_room_leaves_the_current_room(): void
    {
        Event::fake([Leave::class]);
        $owner = User::factory()->create();
        $creator = User::factory()->create();
        $oldRoom = $this->makeRoom($owner, [$creator]);

        $this->actingAs($creator)
            ->post(route('room.create'), ['name' => 'Brand New Room'])
            ->assertRedirect();

        $oldRoom = $this->roomNamed($oldRoom->name);
        $newRoom = $this->roomNamed('Brand New Room');

        $this->assertFalse($oldRoom->users->contains('id', $creator->id));
        $this->assertSame('Left the Room!', $oldRoom->chat->last()->message);
        $this->assertCount(1, $newRoom->users);
        $this->assertSame($creator->id, $newRoom->users->first()->id);
        Event::assertDispatched(Leave::class, fn (Leave $event) => $event->user_id === $creator->id);
        $this->assertSame(1, Room::query()->where('users.id', $creator->id)->count());
    }

    public function test_creating_a_room_as_the_last_player_deletes_the_previous_room(): void
    {
        $creator = User::factory()->create();
        $oldRoom = $this->makeRoom($creator);

        $this->actingAs($creator)
            ->post(route('room.create'), ['name' => 'Fresh Start'])
            ->assertRedirect();

        $this->assertNull(Room::find($oldRoom->id));
        $this->assertNotNull($this->roomNamed('Fresh Start'));
    }

    public function test_failed_validation_does_not_leave_the_current_room(): void
    {
        $owner = User::factory()->create();
        $creator = User::factory()->create();
        $oldRoom = $this->makeRoom($owner, [$creator]);

        $this->actingAs($creator)
            ->postJson(route('room.create'), ['name' => ''])
            ->assertUnprocessable();

        $this->assertTrue($this->roomNamed($oldRoom->name)->users->contains('id', $creator->id));
    }

    public function test_leave_current_room_is_a_no_op_when_user_is_in_no_room(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $room = $this->makeRoom($other);

        app(RoomEntranceServiceInterface::class)->leaveCurrentRoom($user);

        $this->assertCount(1, $this->roomNamed($room->name)->users);
    }
}
