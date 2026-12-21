<?php

namespace App\Jobs;

use App\Concerns\BuildsHint;
use App\Events\RevealHint;
use App\Models\Room;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;

class HintHandler implements ShouldQueue
{
    use BuildsHint, Queueable, SerializesModels;

    const HINT_INTERVAL_SECONDS = 10;

    public function __construct(
        private Room $room,
        private int $forTurn,
        private int $hintsRevealed = 0,
    ) {}

    public function handle(): void
    {
        $this->room->refresh();

        if (! $this->room->status->started || $this->room->status->turn !== $this->forTurn) {
            $this->delete();

            return;
        }

        $term = $this->room->status->term;
        $nextRevealed = $this->hintsRevealed + 1;
        $maxReveals = $this->maxHintReveals($term);

        if ($nextRevealed > $maxReveals) {
            $this->delete();

            return;
        }

        broadcast(new RevealHint($this->room, $this->buildHint($term, $nextRevealed)));

        if ($nextRevealed < $maxReveals) {
            HintHandler::dispatch($this->room, $this->forTurn, $nextRevealed)
                ->delay(now()->addSeconds(self::HINT_INTERVAL_SECONDS));
        }
    }
}
