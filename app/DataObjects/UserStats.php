<?php

namespace App\DataObjects;

/**
 * A player's lifetime stats, stored on the user as `stats: {games, drawing, guessing}` and only ever
 * changed by atomic `$inc` at the end of a game (see StatsService).
 */
readonly class UserStats
{
    public function __construct(
        public int $games = 0,
        public DrawingStats $drawing = new DrawingStats,
        public GuessingStats $guessing = new GuessingStats,
    ) {}

    /** @param  array<string, mixed>|null  $data  the stored `stats` document */
    public static function fromArray(?array $data): self
    {
        return new self(
            games: (int) ($data['games'] ?? 0),
            drawing: DrawingStats::fromArray(is_array($data['drawing'] ?? null) ? $data['drawing'] : null),
            guessing: GuessingStats::fromArray(is_array($data['guessing'] ?? null) ? $data['guessing'] : null),
        );
    }
}
