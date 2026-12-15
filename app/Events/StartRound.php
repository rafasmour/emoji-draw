<?php

namespace App\Events;

use App\Concerns\BuildsHint;
use App\Models\Room;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class StartRound implements ShouldBroadcastNow
{
    use BuildsHint, Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public string $event = 'StartRound';

    public string $artist_id;

    /** Seconds until the turn ends, get-ready intro included. */
    public string $time;

    /** Seconds until drawing and guessing open (the get-ready intro). */
    public float $starts_in;

    public int $round;

    /** Game-wide turn counter; pairs this event with ArtistTermAssigned. */
    public int $turn;

    /** 0-based position of this turn within the round. */
    public int $turn_in_round;

    public int $turns_in_round;

    public string $initial_hint;

    /** The phrase from the round that just ended, so clients can reveal it. */
    public ?string $previous_term;

    public function __construct(
        private Room $room,
        ?string $previousTerm = null,
    ) {
        $this->artist_id = $room->artist;
        $this->time = now()->diffInSeconds($room->status->time);
        $this->starts_in = $room->status->startsAt === ''
            ? 0
            : max(0, now()->diffInSeconds($room->status->startsAt));
        $this->round = $room->status->round;
        $this->turn = $room->status->turn;
        $this->turn_in_round = $room->status->turnInRound;
        $this->turns_in_round = $room->status->turnsInRound();
        $this->initial_hint = $this->buildHint($room->status->term, 0);
        $this->previous_term = $previousTerm;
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
