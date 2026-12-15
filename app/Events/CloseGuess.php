<?php

namespace App\Events;

use App\Models\Room;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A wrong guess so close to the answer that it isn't shown in chat; only the guesser is told.
 */
class CloseGuess implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $event = 'CloseGuess';

    public string $guess;

    public function __construct(
        private Room $room,
        private string $userId,
        string $guess,
    ) {
        $this->guess = $guess;
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("room.{$this->room->getKey()}.user.{$this->userId}");
    }
}
