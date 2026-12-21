<?php

namespace App\Jobs;

use App\Http\Contracts\GameServiceInterface;
use App\Models\Room;
use App\Support\RoomLock;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;

class RoundHandler implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        private Room $room,
        private int $forTurn = -1,
        private ?string $forTurnEndsAt = null,
    ) {}

    public function handle(GameServiceInterface $gameService): void
    {
        // Check and advance under the room lock, so two handlers for one turn can't both advance it.
        RoomLock::run($this->room, fn () => $this->endTurn($gameService));
    }

    private function endTurn(GameServiceInterface $gameService): void
    {
        $status = $this->room->status;
        $roomSettings = $this->room->settings;

        if (! $status->started
            || ($this->forTurn >= 0 && $status->turn !== $this->forTurn)
            || ($this->forTurnEndsAt !== null && $status->time !== $this->forTurnEndsAt)) {
            $this->delete();

            return;
        }

        $roundOver = collect($status->queue)->intersect($this->room->users->pluck('id'))->isEmpty();

        if ($roundOver && $status->round >= $roomSettings->rounds - 1) {
            $gameService->finish($this->room);
            $this->delete();
        } else {
            $gameService->changeRound($this->room);
            RoundHandler::dispatch(
                $this->room,
                $this->room->status->turn,
                $this->room->status->time,
            )->delay(Carbon::parse($this->room->status->time));
        }
    }
}
