<?php

namespace App\Http\Service;

use App\Contracts\RoomServiceInterface;
use App\DataObjects\RoomUser;
use App\Events\Join;
use App\Events\Leave;
use App\Events\OwnerLeave;
use App\Events\PlayerKicked;
use App\Events\RoomDestroyed;
use App\Http\Contracts\ChatServiceInterface;
use App\Http\Contracts\GameServiceInterface;
use App\Http\Contracts\RoomConnectionLeaseServiceInterface;
use App\Http\Contracts\RoomEntranceServiceInterface;
use App\Models\Room;
use App\Models\User;
use App\Support\RoomLock;
use App\UserInRoom;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RoomEntranceService implements RoomEntranceServiceInterface
{
    use UserInRoom;

    public function __construct(
        private ChatServiceInterface $chatService,
        private GameServiceInterface $gameService,
        private RoomServiceInterface $roomService,
        private RoomConnectionLeaseServiceInterface $roomConnectionLeaseService,
    ) {}

    public function join(User $user, ?Room $room): void
    {
        if ($room === null) {
            throw new HttpException(404, 'Room not found.');
        }

        $currentRoom = $this->roomService->findRoomWithUser($user->getKey());

        if ($currentRoom !== null && $currentRoom->getKey() === $room->getKey()) {
            return;
        }

        $this->ensureCanJoin($user, $room);
        // Leave other rooms before locking this one, so two players swapping rooms can't deadlock.
        $this->kickFromOtherRooms($user, $room);

        RoomLock::run($room, function () use ($user, $room) {
            if ($this->userInRoom($user->id, $room)) {
                return;
            }

            $this->ensureCanJoin($user, $room);

            $room->users = $room->users->push(new RoomUser(
                id: $user->id,
                name: $user->name,
                score: 0,
                guesses: 0,
                correct_guesses: 0,
                guessed: false,
                avatar: $user->avatar_url,
            ));

            // A late joiner still gets a turn this round, unless they already drew in it before leaving.
            if ($room->status->started && ! $room->status->hasTurnThisRound($user->id)) {
                $room->status = $room->status->with(queue: [...$room->status->queue, $user->id]);
            }

            $message = [
                'user_id' => $user->id,
                'user' => $user->name,
                'message' => 'Joined the Room!',
            ];
            $roomChat = $room->chat ?? [];
            $roomChat[] = $message;
            $room->chat = $roomChat;
            $room->save();

            broadcast(new Join($user, $room))->toOthers();
            $this->chatService->broadcastMessage($room, $message);
        });
    }

    private function ensureCanJoin(User $user, Room $room): void
    {
        if (in_array($user->id, $room->kicked_users ?? [], true)) {
            throw new HttpException(403, "You can't enter this room. You were kicked by the owner and can't rejoin.");
        }

        if (count($room->users) >= $room->settings->cap) {
            throw new HttpException(422, 'Room is full.');
        }
    }

    public function leaveCurrentRoom(User $user): void
    {
        $this->kickFromOtherRooms($user);
    }

    private function kickFromOtherRooms(User $user, ?Room $room = null): void
    {
        $otherRooms = Room::where('users.id', $user->id)
            ->when($room !== null, fn ($query) => $query->where('_id', '!=', $room->id))
            ->get();
        foreach ($otherRooms as $otherRoom) {
            $this->leave($user, $otherRoom);
        }
    }

    public function leave(User $user, Room $room): void
    {
        $this->roomConnectionLeaseService->clearUser($room, $user->getKey());

        $roomRemains = RoomLock::run($room, function () use ($user, $room) {
            $newUsers = $room->users->filter(fn (RoomUser $roomUser) => $roomUser->id !== $user->id)->values();

            if (count($newUsers) === count($room->users)) {
                throw new HttpException(404, 'User not found in room.');
            }

            if (count($newUsers) <= 0) {
                if ($room->status->started) {
                    $this->gameService->stop($user, $room, systemStop: true);
                }

                $room->users = $newUsers;
                $this->roomConnectionLeaseService->clearRoom($room);
                broadcast(new RoomDestroyed($room));
                $room->delete();

                return false;
            }

            $room->users = $newUsers;
            $this->removeFromTurnQueue($room, $user->id);

            if ($newUsers->count() === 1 && $room->status->started) {
                $this->gameService->stop($user, $room, systemStop: true);
            }

            $message = [
                'user_id' => $user->id,
                'user' => $user->name,
                'message' => 'Left the Room!',
            ];
            $roomChat = $room->chat ?? [];
            $roomChat[] = $message;
            $room->chat = $roomChat;
            $room->save();

            if ($user->getKey() === $room->owner) {
                event(new OwnerLeave($user, $room));
            }

            broadcast(new Leave($user, $room))->toOthers();
            $this->chatService->broadcastMessage($room, $message);

            return true;
        });

        if ($roomRemains) {
            $this->gameService->endTurnIfOver($room);
        }
    }

    public function kick(User $owner, Room $room, string $targetUserId): void
    {
        RoomLock::run($room, function () use ($owner, $room, $targetUserId) {
            if ($owner->getKey() !== $room->owner) {
                throw new HttpException(403, 'Unauthorized.');
            }

            if ($owner->getKey() === $targetUserId || ! $this->userInRoom($targetUserId, $room)) {
                throw new HttpException(422, "Can't kick user.");
            }

            $newUsers = $room->users->filter(fn (RoomUser $roomUser) => $roomUser->id !== $targetUserId)->values();

            if (count($newUsers) === count($room->users)) {
                throw new HttpException(404, 'User not found in room.');
            }

            $playerKicked = User::where('id', $targetUserId)->first();
            $room->users = $newUsers;
            $this->removeFromTurnQueue($room, $targetUserId);
            $this->roomConnectionLeaseService->clearUser($room, $targetUserId);

            if ($newUsers->count() === 1 && $room->status->started) {
                $this->gameService->stop($owner, $room);
            }

            $room->kicked_users = array_merge($room->kicked_users ?? [], [$targetUserId]);
            $kickedMessage = "You were kicked by {$owner->name}. You can't rejoin this room.";

            $message = [
                'user_id' => $owner->id,
                'user' => $owner->name,
                'message' => "{$owner->name} kicked {$playerKicked->name}!",
            ];
            $roomChat = $room->chat ?? [];
            $roomChat[] = $message;
            $room->chat = $roomChat;
            $room->save();

            broadcast(new PlayerKicked($playerKicked, $room, $kickedMessage));
            $this->chatService->broadcastMessage($room, $message);
        });

        $this->gameService->endTurnIfOver($room);
    }

    private function removeFromTurnQueue(Room $room, string $userId): void
    {
        if ($room->status->started && in_array($userId, $room->status->queue, true)) {
            $room->status = $room->status->with(queue: array_values(array_diff($room->status->queue, [$userId])));
        }
    }
}
