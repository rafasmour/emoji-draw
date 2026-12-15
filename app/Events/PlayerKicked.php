<?php

namespace App\Events;

use App\Models\Room;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PlayerKicked implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public string $event = 'PlayerKicked';

    public string $user_id;

    public string $message;

    /** Turns in the current round once the kicked player is unqueued; null when no game is running. */
    public ?int $turns_in_round;

    public function __construct(
        User $userKicked,
        private Room $room,
        string $message,
    ) {
        $this->user_id = $userKicked->getKey();
        $this->message = $message;
        $this->turns_in_round = $room->status->started ? $room->status->turnsInRound() : null;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("room.{$this->room->getKey()}"),
        ];
    }
}
