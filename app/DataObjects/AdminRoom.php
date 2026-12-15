<?php

namespace App\DataObjects;

/**
 * A live room as the admin overview shows it. Round and turn are 1-based and null in the lobby.
 */
readonly class AdminRoom
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $owner,
        public int $players,
        public int $cap,
        public bool $public,
        public bool $in_game,
        public ?int $round,
        public int $rounds,
        public ?int $turn_in_round,
        public ?int $turns_in_round,
        public ?string $created_at,
    ) {}
}
