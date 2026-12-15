<?php

namespace App\DataObjects;

/**
 * A player's drawing record across all finished games. Percentages and averages are null until
 * there is something to divide by.
 */
readonly class DrawingStats
{
    /** Turns where at least one player guessed the drawing, in %. */
    public ?float $guessed_percent;

    /** Seconds from the start of a turn until the first correct guess, on average. */
    public ?float $average_seconds_to_first_guess;

    /**
     * @param  int  $turns  turns drawn to the end
     * @param  int  $guessed  turns where someone guessed the drawing
     * @param  int  $unguessed  turns where nobody did
     * @param  int  $first_guess_seconds  total seconds until the first correct guess, over guessed turns
     */
    public function __construct(
        public int $turns = 0,
        public int $guessed = 0,
        public int $unguessed = 0,
        public int $first_guess_seconds = 0,
    ) {
        $this->guessed_percent = $turns > 0 ? round($guessed / $turns * 100, 1) : null;
        $this->average_seconds_to_first_guess = $guessed > 0 ? round($first_guess_seconds / $guessed, 1) : null;
    }

    /** @param  array<string, mixed>|null  $data  the stored `stats.drawing` document */
    public static function fromArray(?array $data): self
    {
        return new self(
            turns: (int) ($data['turns'] ?? 0),
            guessed: (int) ($data['guessed'] ?? 0),
            unguessed: (int) ($data['unguessed'] ?? 0),
            first_guess_seconds: (int) ($data['first_guess_seconds'] ?? 0),
        );
    }
}
