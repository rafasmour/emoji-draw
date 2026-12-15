<?php

namespace App\Http\Service;

use App\DataObjects\RoomSettings;
use App\Events\RoomSettingsUpdated;
use App\Http\Contracts\ChatServiceInterface;
use App\Http\Contracts\RoomSettingsServiceInterface;
use App\Models\Room;
use App\Models\User;
use App\Support\RoomLock;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RoomSettingsService implements RoomSettingsServiceInterface
{
    public function __construct(
        private ChatServiceInterface $chatService,
    ) {}

    public function update(User $user, Room $room, array $settings): RoomSettings
    {
        return RoomLock::run($room, function () use ($user, $room, $settings) {
            if ($user->getKey() !== $room->owner) {
                throw new HttpException(403, 'Unauthorized.');
            }

            if ($room->status->started) {
                throw new HttpException(422, "Settings can't be changed during a game.");
            }

            $playerCount = count($room->users);

            if (isset($settings['cap']) && $settings['cap'] < $playerCount) {
                throw new HttpException(422, "The player cap can't be lower than the {$playerCount} players already in the room.");
            }

            $currentSettings = $room->settings;
            $newSettings = new RoomSettings(...[
                ...(array) $currentSettings,
                ...$settings,
            ]);
            $changes = $this->describeChanges($currentSettings, $newSettings);

            if ($changes === []) {
                return $currentSettings;
            }

            $message = [
                'user_id' => $user->id,
                'user' => $user->name,
                'message' => 'Changed the settings: '.implode(', ', $changes),
            ];
            $room->settings = $newSettings;
            $roomChat = $room->chat ?? [];
            $roomChat[] = $message;
            $room->chat = $roomChat;
            $room->save();

            broadcast(new RoomSettingsUpdated($room));
            $this->chatService->broadcastMessage($room, $message);

            return $room->settings;
        });
    }

    /**
     * @return array<int, string>
     */
    private function describeChanges(RoomSettings $old, RoomSettings $new): array
    {
        $changes = [];

        if ($old->rounds !== $new->rounds) {
            $changes[] = $new->rounds.' '.Str::plural('round', $new->rounds);
        }

        if ($old->timeLimit !== $new->timeLimit) {
            $changes[] = "{$new->timeLimit}s per turn";
        }

        if ($old->cap !== $new->cap) {
            $changes[] = "up to {$new->cap} ".Str::plural('player', $new->cap);
        }

        if ($old->difficulty !== $new->difficulty) {
            $changes[] = "{$new->difficulty} difficulty";
        }

        if ($old->public !== $new->public) {
            $changes[] = $new->public ? 'public room' : 'private room';
        }

        if ($old->categories !== $new->categories) {
            $changes[] = 'categories: '.(implode(', ', $new->categories) ?: 'any');
        }

        return $changes;
    }
}
