<?php

namespace App\Http\Contracts;

use App\DataObjects\TopPlayer;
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

    /**
     * Lifetime counters summed over every player, aggregated in the database. `games` counts
     * player-games: a finished four-player game adds 4.
     */
    public function totals(): UserStats;

    /**
     * Players with the most games (`games`) or correct guesses (`correct`), best first. Players
     * with none of that are left out.
     *
     * @return list<TopPlayer>
     */
    public function topPlayers(string $by = 'games', int $limit = 10): array;
}
