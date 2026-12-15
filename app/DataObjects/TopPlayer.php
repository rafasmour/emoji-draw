<?php

namespace App\DataObjects;

/**
 * One row of a leaderboard: who the player is plus their lifetime stats.
 */
readonly class TopPlayer
{
    public function __construct(
        public string $id,
        public string $name,
        public bool $is_guest,
        public UserStats $stats,
        public ?string $avatar = null,
    ) {}
}
