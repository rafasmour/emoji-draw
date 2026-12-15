<?php

namespace App\Events;

use App\DataObjects\RoomUser;
use App\Models\Room;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class Join implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public string $event = 'Join';

    public RoomUser $user;

    /** Turns in the current round once the joiner is queued; null when no game is running. */
    public ?int $turns_in_round;

    public function __construct(
        User $user,
        private Room $room,
    ) {
        $this->user = $this->room->users->firstWhere('id', $user->getKey());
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
            new PrivateChannel("room.{$this->room->id}"),
        ];
    }
}
