<?php

namespace App\Http\Contracts;

use App\Models\Room;
use App\Models\User;

interface GameServiceInterface
{
    public function start(User $user, Room $room): void;

    public function stop(User $user, Room $room, bool $systemStop = false): void;

    public function finish(Room $room): void;

    public function changeRound(Room $room): void;

    /**
     * End the current turn now when the artist is gone or every remaining guesser has guessed.
     */
    public function endTurnIfOver(Room $room): void;
}
