<?php

namespace App\Http\Service;

use App\Contracts\RoomServiceInterface;
use App\Contracts\UserServiceInterface;
use App\DataObjects\RoomUser;
use App\Events\PlayerUpdated;
use App\Models\Room;
use App\Models\User;
use App\Support\RoomLock;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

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
            $this->refreshSeat($user);
        }

        return $user;
    }

    public function updateAvatar(User $user, UploadedFile $file): User
    {
        $previous = $user->avatar;

        $user->avatar = $file->store('avatars', 'public');
        $user->save();

        if ($previous) {
            Storage::disk('public')->delete($previous);
        }

        $this->refreshSeat($user);

        return $user;
    }

    public function removeAvatar(User $user): User
    {
        if (! $user->avatar) {
            return $user;
        }

        Storage::disk('public')->delete($user->avatar);
        $user->avatar = null;
        $user->save();

        $this->refreshSeat($user);

        return $user;
    }

    /**
     * Copy the user's current name and picture onto their seat in their room.
     */
    private function refreshSeat(User $user): void
    {
        $room = $this->findCurrentRoom($user);

        if (! $room) {
            return;
        }

        RoomLock::run($room, function () use ($user, $room) {
            $room->users = $room->users->map(fn (RoomUser $seat) => $seat->id === $user->id
                ? $seat->with(name: $user->name, avatar: $user->avatar_url)
                : $seat);
            $room->save();

            broadcast(new PlayerUpdated($user, $room));
        });
    }
}
