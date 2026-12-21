<?php

namespace Tests\Feature\Room;

use App\DataObjects\RoomSettings;
use App\DataObjects\RoomStatus;
use App\Events\ChatMessage;
use App\Events\RoomSettingsUpdated;
use App\Http\Contracts\RoomEntranceServiceInterface;
use App\Http\Contracts\RoomSettingsServiceInterface;
use App\Http\Requests\Room\UpdateRoomSettingsRequest;
use App\Models\Room;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RoomSettingsTest extends TestCase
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

    private function makeRoom(User $owner, array $extraUsers = [], bool $started = false): Room
    {
        $users = [[
            'id' => $owner->id,
            'name' => $owner->name,
            'score' => 0,
            'guesses' => 0,
            'correct_guesses' => 0,
            'guessed' => false,
            'room_token' => null,
        ]];

        foreach ($extraUsers as $user) {
            $users[] = [
                'id' => $user->id,
                'name' => $user->name,
                'score' => 0,
                'guesses' => 0,
                'correct_guesses' => 0,
                'guessed' => false,
                'room_token' => null,
            ];
        }

        return Room::create([
            'name' => 'Settings Room',
            'owner' => $owner->id,
            'users' => $users,
            'settings' => new RoomSettings(difficulty: 'easy', public: true, cap: 8, rounds: 3, categories: [], language: 'en', timeLimit: 60),
            'chat' => [],
            'canvas' => [],
            'kicked_users' => [],
            'status' => new RoomStatus(started: $started, round: 0, time: '0', term: '', guesses: 0),
        ]);
    }

    private function reloadRoom(): Room
    {
        return Room::query()->get()->firstWhere('name', 'Settings Room')
            ?? throw new \RuntimeException('Room not found.');
    }

    public function test_owner_can_update_room_settings(): void
    {
        $owner = User::factory()->create();
        $room = $this->makeRoom($owner);

        $settings = app(RoomSettingsServiceInterface::class)->update($owner, $room, [
            'cap' => 6,
            'public' => false,
            'timeLimit' => 120,
            'difficulty' => 'medium',
            'rounds' => 5,
        ]);

        $this->assertSame(6, $settings->cap);
        $this->assertFalse($settings->public);
        $this->assertSame(120, $settings->timeLimit);
        $this->assertSame('medium', $settings->difficulty);
        $this->assertSame(5, $settings->rounds);
    }

    public function test_non_owner_cannot_update_room_settings(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $room = $this->makeRoom($owner, [$other]);

        try {
            app(RoomSettingsServiceInterface::class)->update($other, $room, ['cap' => 6]);
            $this->fail('Expected unauthorized room settings update to throw.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_partial_updates_preserve_existing_settings(): void
    {
        $owner = User::factory()->create();
        $room = $this->makeRoom($owner);

        $settings = app(RoomSettingsServiceInterface::class)->update($owner, $room, ['cap' => 12]);

        $this->assertSame(12, $settings->cap);
        $this->assertTrue($settings->public);
        $this->assertSame(60, $settings->timeLimit);
        $this->assertSame('easy', $settings->difficulty);
    }

    public function test_time_limit_must_be_an_allowed_value(): void
    {
        $validator = Validator::make(['timeLimit' => 45], (new UpdateRoomSettingsRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('timeLimit', $validator->errors()->toArray());
    }

    public function test_difficulty_must_be_a_string(): void
    {
        $validator = Validator::make(['difficulty' => ['easy']], (new UpdateRoomSettingsRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('difficulty', $validator->errors()->toArray());
    }

    public function test_difficulty_must_be_an_allowed_value(): void
    {
        $validator = Validator::make(['difficulty' => 'expert'], (new UpdateRoomSettingsRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('difficulty', $validator->errors()->toArray());
    }

    public function test_cap_and_rounds_still_validate_bounds(): void
    {
        $validator = Validator::make([
            'cap' => 0,
            'rounds' => 11,
        ], (new UpdateRoomSettingsRequest)->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('cap', $validator->errors()->toArray());
        $this->assertArrayHasKey('rounds', $validator->errors()->toArray());
    }

    public function test_settings_cannot_change_during_a_game(): void
    {
        Event::fake([RoomSettingsUpdated::class, ChatMessage::class]);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $room = $this->makeRoom($owner, [$other], started: true);

        try {
            app(RoomSettingsServiceInterface::class)->update($owner, $room, ['timeLimit' => 120]);
            $this->fail('Expected settings update during a game to throw.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }

        $this->assertSame(60, $this->reloadRoom()->settings->timeLimit);
        Event::assertNotDispatched(RoomSettingsUpdated::class);
    }

    public function test_settings_endpoint_returns_json_error_during_a_game(): void
    {
        Event::fake([RoomSettingsUpdated::class, ChatMessage::class]);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $room = $this->makeRoom($owner, [$other], started: true);

        $this->actingAs($owner)
            ->patchJson(route('room.update.settings', $room), ['rounds' => 4])
            ->assertUnprocessable()
            ->assertJson(['message' => "Settings can't be changed during a game."]);
    }

    public function test_cap_cannot_go_below_the_current_player_count(): void
    {
        Event::fake([RoomSettingsUpdated::class, ChatMessage::class]);
        $owner = User::factory()->create();
        $room = $this->makeRoom($owner, User::factory()->count(2)->create()->all());

        try {
            app(RoomSettingsServiceInterface::class)->update($owner, $room, ['cap' => 2]);
            $this->fail('Expected cap below player count to throw.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }

        $this->assertSame(8, $this->reloadRoom()->settings->cap);
    }

    public function test_cap_can_equal_the_current_player_count(): void
    {
        Event::fake([RoomSettingsUpdated::class, ChatMessage::class]);
        $owner = User::factory()->create();
        $room = $this->makeRoom($owner, User::factory()->count(2)->create()->all());

        $settings = app(RoomSettingsServiceInterface::class)->update($owner, $room, ['cap' => 3]);

        $this->assertSame(3, $settings->cap);
        $this->assertSame(3, $this->reloadRoom()->settings->cap);
    }

    public function test_settings_update_from_a_stale_model_keeps_a_concurrent_join(): void
    {
        Event::fake([RoomSettingsUpdated::class, ChatMessage::class]);
        $owner = User::factory()->create();
        $ben = User::factory()->create();
        $room = $this->makeRoom($owner);
        $staleForOwner = Room::query()->findOrFail($room->id);

        app(RoomEntranceServiceInterface::class)->join($ben, Room::query()->findOrFail($room->id));
        app(RoomSettingsServiceInterface::class)->update($owner, $staleForOwner, ['rounds' => 5]);

        $room = $this->reloadRoom();
        $this->assertSame(5, $room->settings->rounds);
        $this->assertTrue($room->users->contains('id', $ben->id));
        $this->assertCount(2, $room->chat);
    }

    public function test_settings_update_persists_a_chat_message_and_broadcasts_the_new_settings(): void
    {
        Event::fake([RoomSettingsUpdated::class, ChatMessage::class]);
        $owner = User::factory()->create();
        $room = $this->makeRoom($owner);

        app(RoomSettingsServiceInterface::class)->update($owner, $room, ['rounds' => 5, 'public' => false]);

        $room = $this->reloadRoom();
        $this->assertCount(1, $room->chat);
        $this->assertSame($owner->id, $room->chat->last()->user_id);
        $this->assertSame('Changed the settings: 5 rounds, private room', $room->chat->last()->message);
        Event::assertDispatched(
            RoomSettingsUpdated::class,
            fn (RoomSettingsUpdated $event) => $event->settings->rounds === 5 && $event->settings->public === false,
        );
        Event::assertDispatched(ChatMessage::class);
    }

    public function test_settings_chat_message_uses_singular_for_one(): void
    {
        Event::fake([RoomSettingsUpdated::class, ChatMessage::class]);
        $owner = User::factory()->create();
        $room = $this->makeRoom($owner);

        app(RoomSettingsServiceInterface::class)->update($owner, $room, ['rounds' => 1, 'cap' => 1]);

        $this->assertSame('Changed the settings: 1 round, up to 1 player', $this->reloadRoom()->chat->last()->message);
    }

    public function test_unchanged_settings_do_not_post_a_chat_message(): void
    {
        Event::fake([RoomSettingsUpdated::class, ChatMessage::class]);
        $owner = User::factory()->create();
        $room = $this->makeRoom($owner);

        $settings = app(RoomSettingsServiceInterface::class)->update($owner, $room, ['cap' => 8, 'public' => true]);

        $this->assertSame(8, $settings->cap);
        $this->assertCount(0, $this->reloadRoom()->chat);
        Event::assertNotDispatched(RoomSettingsUpdated::class);
        Event::assertNotDispatched(ChatMessage::class);
    }

    public function test_owner_can_update_settings_through_the_endpoint(): void
    {
        Event::fake([RoomSettingsUpdated::class, ChatMessage::class]);
        $owner = User::factory()->create();
        $room = $this->makeRoom($owner);

        $this->actingAs($owner)
            ->patchJson(route('room.update.settings', $room), ['timeLimit' => 30, 'difficulty' => 'hard'])
            ->assertOk()
            ->assertJsonPath('settings.timeLimit', 30)
            ->assertJsonPath('settings.difficulty', 'hard');

        $settings = $this->reloadRoom()->settings;
        $this->assertSame(30, $settings->timeLimit);
        $this->assertSame('hard', $settings->difficulty);
    }

    public function test_non_owner_gets_a_json_error_from_the_endpoint(): void
    {
        Event::fake([RoomSettingsUpdated::class, ChatMessage::class]);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $room = $this->makeRoom($owner, [$other]);

        $this->actingAs($other)
            ->patchJson(route('room.update.settings', $room), ['rounds' => 7])
            ->assertForbidden()
            ->assertJson(['message' => 'Unauthorized.']);

        $this->assertSame(3, $this->reloadRoom()->settings->rounds);
    }

    public function test_invalid_settings_return_a_json_message_for_the_toast(): void
    {
        $owner = User::factory()->create();
        $room = $this->makeRoom($owner);

        $this->actingAs($owner)
            ->patchJson(route('room.update.settings', $room), ['timeLimit' => 45])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['timeLimit']]);
    }

    public function test_room_settings_updated_event_carries_full_settings_on_room_channel(): void
    {
        $owner = User::factory()->create();
        $room = $this->makeRoom($owner);

        $event = new RoomSettingsUpdated($room);
        $channels = $event->broadcastOn();

        $this->assertSame('RoomSettingsUpdated', $event->event);
        $this->assertEquals($room->settings, $event->settings);
        $this->assertCount(1, $channels);
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
        $this->assertSame("private-room.{$room->id}", $channels[0]->name);
    }
}
