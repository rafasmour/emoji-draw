<?php

namespace App\Http\Service;

use App\Contracts\RoomServiceInterface;
use App\Contracts\UserServiceInterface;
use App\DataObjects\RoomUser;
use App\Events\PlayerRenamed;
use App\Models\Room;
use App\Models\User;
use App\Support\RoomLock;

class UserService implements UserServiceInterface
{
    public function __construct(
        private RoomServiceInterface $roomService,
    ) {}

    public function findCurrentRoom(User $user): ?Room
    {
        return $this->roomService->findRoomWithUser($user->id);
    }

    public function register(array $attributes, ?User $current): User
    {
        if ($current?->is_guest) {
            return $this->updateProfile($current, [...$attributes, 'is_guest' => false]);
        }

        return User::create([
            ...$attributes,
            'preferences' => [
                'volume' => 100,
                'mute' => false,
            ],
        ]);
    }

    public function updateProfile(User $user, array $attributes): User
    {
        $user->fill($attributes)->save();

        if ($user->wasChanged('name')) {
            $this->renameSeat($user);
        }

        return $user;
    }

    private function renameSeat(User $user): void
    {
        $room = $this->findCurrentRoom($user);

        if (! $room) {
            return;
        }

        RoomLock::run($room, function () use ($user, $room) {
            $room->users = $room->users->map(fn (RoomUser $seat) => $seat->id === $user->id
                ? $seat->with(name: $user->name)
                : $seat);
            $room->save();

            broadcast(new PlayerRenamed($user, $room));
        });
    }
}
