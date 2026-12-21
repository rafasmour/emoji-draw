<?php

namespace App\DataObjects;

/**
 * A read-only snapshot of the running app for the admin overview page.
 */
readonly class AdminOverview
{
    /**
     * @param  list<AdminRoom>  $rooms  live rooms, games in progress first
     * @param  int  $players_in_rooms  seats taken across all rooms (seats of lapsed connections are pruned)
     * @param  int  $new_accounts_this_week  registered (non-guest) users created in the last 7 days
     * @param  UserStats  $stats  lifetime counters summed over every player; `games` counts player-games
     * @param  list<TopPlayer>  $top_by_games
     * @param  list<TopPlayer>  $top_by_correct
     * @param  array<string, int>  $terms_by_difficulty  every Term::DIFFICULTIES value, in order, zero-filled
     * @param  array<string, int>  $terms_by_category  every Term::CATEGORIES value, in order, zero-filled
     */
    public function __construct(
        public array $rooms,
        public int $rooms_in_game,
        public int $players_in_rooms,
        public int $registered_users,
        public int $guest_users,
        public int $new_accounts_this_week,
        public UserStats $stats,
        public array $top_by_games,
        public array $top_by_correct,
        public int $terms_total,
        public array $terms_by_difficulty,
        public array $terms_by_category,
        public string $generated_at,
    ) {}
}
