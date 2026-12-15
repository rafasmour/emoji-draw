<?php

namespace App\Http\Service;

use App\Events\ChatMessage;
use App\Http\Contracts\ChatServiceInterface;
use App\Models\Room;
use App\Models\User;
use App\Support\RoomLock;
use HTMLPurifier;
use HTMLPurifier_Config;

class ChatService implements ChatServiceInterface
{
    public function sendMessage(User $user, Room $room, string $message): void
    {
        $config = HTMLPurifier_Config::createDefault();
        $purifier = new HTMLPurifier($config);
        $clean = $purifier->purify($message);

        $entry = [
            'user_id' => $user->getKey(),
            'user' => $user->name,
            'message' => $clean,
        ];

        RoomLock::run($room, function () use ($room, $entry) {
            $roomChat = $room->chat ?? [];
            $roomChat[] = $entry;
            $room->chat = $roomChat;
            $room->save();
        });

        $this->broadcastMessage($room, $entry);
    }

    public function broadcastMessage(Room $room, array $message): void
    {
        broadcast(new ChatMessage($room, $message));
    }
}
