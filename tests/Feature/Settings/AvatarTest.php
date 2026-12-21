<?php

namespace Tests\Feature\Settings;

use App\Contracts\RoomServiceInterface;
use App\DataObjects\RoomSettings;
use App\DataObjects\RoomStatus;
use App\DataObjects\RoomUser;
use App\Events\PlayerUpdated;
use App\Http\Contracts\GameServiceInterface;
use App\Http\Contracts\RoomEntranceServiceInterface;
use App\Models\Room;
use App\Models\Term;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Room::query()->delete();
        User::query()->delete();
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        Room::query()->delete();
        User::query()->delete();
        parent::tearDown();
    }

    private function makeRoom(User $owner, array $extraUsers = []): Room
    {
        $users = [];
        foreach ([$owner, ...$extraUsers] as $user) {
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

    /**
     * A real (grey) PNG built by hand, so the tests don't need the GD extension.
     */
    private function png(int $width, int $height): UploadedFile
    {
        $chunk = fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
        $pixels = str_repeat("\0".str_repeat("\x80", $width), $height);

        return UploadedFile::fake()->createWithContent('me.png', "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 0, 0, 0, 0))
            .$chunk('IDAT', gzcompress($pixels))
            .$chunk('IEND', ''));
    }

    private function upload(User $user, UploadedFile $file)
    {
        return $this->actingAs($user)->post(route('avatar.update'), ['avatar' => $file]);
    }

    private function userWithAvatar(): User
    {
        $user = User::factory()->create();
        $this->upload($user, $this->png(128, 128))->assertSessionHasNoErrors();

        return $user->fresh();
    }

    public function test_user_can_upload_an_avatar(): void
    {
        $user = User::factory()->create();

        $this->upload($user, $this->png(128, 128))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertStringStartsWith('avatars/', $user->avatar);
        Storage::disk('public')->assertExists($user->avatar);
        $this->assertSame(Storage::disk('public')->url($user->avatar), $user->avatar_url);
    }

    public function test_user_without_avatar_has_no_avatar_url(): void
    {
        $this->assertNull(User::factory()->create()->avatar_url);
    }

    public function test_replacing_an_avatar_deletes_the_old_file(): void
    {
        $user = $this->userWithAvatar();
        $old = $user->avatar;

        $this->upload($user, $this->png(256, 256))->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertNotSame($old, $user->avatar);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($user->avatar);
    }

    public function test_user_can_remove_their_avatar(): void
    {
        $user = $this->userWithAvatar();
        $path = $user->avatar;

        $this->actingAs($user)
            ->delete(route('avatar.destroy'))
            ->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertNull($user->avatar);
        $this->assertNull($user->avatar_url);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_avatar_must_be_a_reasonably_sized_image(): void
    {
        $user = User::factory()->create();

        foreach ([
            UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->create('logo.svg', 1, 'image/svg+xml'),
            $this->png(256, 256)->size(2049),
            $this->png(32, 32),
        ] as $file) {
            $this->upload($user, $file)->assertSessionHasErrors('avatar');
        }

        $this->actingAs($user)->post(route('avatar.update'))->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->avatar);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_guests_cannot_upload_or_remove_an_avatar(): void
    {
        $guest = User::factory()->create(['is_guest' => true, 'password' => null]);

        $this->upload($guest, $this->png(128, 128))->assertRedirect(route('home'));
        $this->actingAs($guest)->delete(route('avatar.destroy'))->assertRedirect(route('home'));

        $this->assertNull($guest->fresh()->avatar);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_avatar_change_updates_the_room_seat_and_broadcasts_it(): void
    {
        Event::fake([PlayerUpdated::class]);
        $owner = User::factory()->create();
        $user = User::factory()->create();
        $room = $this->makeRoom($owner, [$user]);

        $this->upload($user, $this->png(128, 128))->assertSessionHasNoErrors();

        $url = $user->fresh()->avatar_url;
        $room->refresh();
        $this->assertSame($url, $room->users->firstWhere('id', $user->id)->avatar);
        $this->assertNull($room->users->firstWhere('id', $owner->id)->avatar);
        Event::assertDispatched(PlayerUpdated::class, fn (PlayerUpdated $e) => $e->user_id === $user->id
            && $e->avatar === $url
            && $e->name === $user->name
            && $e->broadcastOn() == [new PrivateChannel("room.{$room->id}")]);

        $this->actingAs($user)->delete(route('avatar.destroy'));

        $this->assertNull($room->fresh()->users->firstWhere('id', $user->id)->avatar);
        Event::assertDispatched(PlayerUpdated::class, fn (PlayerUpdated $e) => $e->user_id === $user->id && $e->avatar === null);
    }

    public function test_new_seats_carry_the_avatar(): void
    {
        Event::fake();
        $owner = $this->userWithAvatar();
        $joiner = $this->userWithAvatar();

        $room = app(RoomServiceInterface::class)->create($owner, 'Avatars');
        app(RoomEntranceServiceInterface::class)->join($joiner, $room);

        $room = $room->fresh();
        $this->assertSame($owner->avatar_url, $room->users->firstWhere('id', $owner->id)->avatar);
        $this->assertSame($joiner->avatar_url, $room->users->firstWhere('id', $joiner->id)->avatar);
    }

    public function test_starting_a_game_keeps_seat_avatars(): void
    {
        Queue::fake();
        Event::fake();
        Term::query()->delete();
        Term::factory()->create(['value' => 'apple']);
        $owner = $this->userWithAvatar();
        $other = User::factory()->create();
        $room = app(RoomServiceInterface::class)->create($owner, 'Avatars');
        app(RoomEntranceServiceInterface::class)->join($other, $room);

        app(GameServiceInterface::class)->start($owner, $room->fresh());

        $this->assertSame($owner->avatar_url, $room->fresh()->users->firstWhere('id', $owner->id)->avatar);
        Term::query()->delete();
    }

    public function test_stopping_a_game_keeps_seat_avatars(): void
    {
        Queue::fake();
        Event::fake();
        Term::query()->delete();
        Term::factory()->create(['value' => 'apple']);
        $owner = $this->userWithAvatar();
        $other = User::factory()->create();
        $room = app(RoomServiceInterface::class)->create($owner, 'Avatars');
        app(RoomEntranceServiceInterface::class)->join($other, $room);
        app(GameServiceInterface::class)->start($owner, $room->fresh());

        app(GameServiceInterface::class)->stop($owner, $room->fresh());

        $this->assertSame($owner->avatar_url, $room->fresh()->users->firstWhere('id', $owner->id)->avatar);
        Term::query()->delete();
    }

    public function test_seat_withers_keep_the_avatar(): void
    {
        $seat = new RoomUser(id: 'ana', name: 'Ana', score: 10, guesses: 2, correct_guesses: 1, guessed: true, avatar: '/storage/avatars/ana.png');

        $this->assertSame('/storage/avatars/ana.png', $seat->with(guessed: false)->avatar);
        $this->assertSame('/storage/avatars/ana.png', $seat->withoutGameCounters()->avatar);
    }

    public function test_deleting_the_account_deletes_the_avatar_file(): void
    {
        $user = $this->userWithAvatar();
        $path = $user->avatar;

        $this->actingAs($user)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasNoErrors();

        $this->assertNull($user->fresh());
        Storage::disk('public')->assertMissing($path);
    }
}
