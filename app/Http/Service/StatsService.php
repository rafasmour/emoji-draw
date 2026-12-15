<?php

namespace App\Http\Service;

use App\DataObjects\RoomUser;
use App\DataObjects\UserStats;
use App\Http\Contracts\StatsServiceInterface;
use App\Models\Room;
use App\Models\User;

class StatsService implements StatsServiceInterface
{
    public function recordGame(Room $room): void
    {
        // Atomic $inc per player, so stats accumulate across games (and concurrent games) without overwrites.
        $room->users->each(fn (RoomUser $seat) => User::where('id', $seat->id)->update([
            '$inc' => [
                'stats.games' => 1,
                'stats.guessing.guesses' => $seat->guesses,
                'stats.guessing.correct' => $seat->correct_guesses,
                'stats.guessing.first' => $seat->first_guesses,
                'stats.guessing.seconds' => $seat->guess_seconds,
                'stats.drawing.turns' => $seat->turns_drawn,
                'stats.drawing.guessed' => $seat->turns_guessed,
                'stats.drawing.unguessed' => $seat->turns_unguessed,
                'stats.drawing.first_guess_seconds' => $seat->first_guess_seconds,
            ],
        ]));
    }

    public function forUser(User $user): UserStats
    {
        $stats = $user->fresh()?->getAttribute('stats');

        return UserStats::fromArray(is_array($stats) ? $stats : null);
    }
}
