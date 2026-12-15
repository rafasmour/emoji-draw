<?php

namespace App\DataObjects;

/**
 * A player's guessing record across all finished games. Percentages and averages are null until
 * there is something to divide by.
 */
readonly class GuessingStats
{
    /** Correct guesses out of all guesses, in %. */
    public ?float $accuracy_percent;

    /** Correct guesses where this player was first, in %. */
    public ?float $first_guess_percent;

    /** Seconds from the start of a turn to a correct guess, on average. */
    public ?float $average_seconds;

    /**
     * @param  int  $guesses  guess attempts, right or wrong
     * @param  int  $correct  correct guesses
     * @param  int  $first  correct guesses that were the first of their turn
     * @param  int  $seconds  total seconds from turn start to each correct guess
     */
    public function __construct(
        public int $guesses = 0,
        public int $correct = 0,
        public int $first = 0,
        public int $seconds = 0,
    ) {
        $this->accuracy_percent = $guesses > 0 ? round($correct / $guesses * 100, 1) : null;
        $this->first_guess_percent = $correct > 0 ? round($first / $correct * 100, 1) : null;
        $this->average_seconds = $correct > 0 ? round($seconds / $correct, 1) : null;
    }

    /** @param  array<string, mixed>|null  $data  the stored `stats.guessing` document */
    public static function fromArray(?array $data): self
    {
        return new self(
            guesses: (int) ($data['guesses'] ?? 0),
            correct: (int) ($data['correct'] ?? 0),
            first: (int) ($data['first'] ?? 0),
            seconds: (int) ($data['seconds'] ?? 0),
        );
    }
}
