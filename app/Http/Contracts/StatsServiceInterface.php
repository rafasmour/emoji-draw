<?php

namespace App\Http\Contracts;

use App\DataObjects\UserStats;
use App\Models\Room;
use App\Models\User;

interface StatsServiceInterface
{
    /**
     * Add this game's counters to the lifetime stats of every player still seated when it ends.
     */
    public function recordGame(Room $room): void;

    /**
     * Lifetime stats with derived percentages and averages, read fresh from the database.
     */
    public function forUser(User $user): UserStats;
}
