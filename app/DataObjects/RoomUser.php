<?php

namespace App\DataObjects;

readonly class RoomUser
{
    /**
     * `guesses`, `correct_guesses` and the counters after `room_token` cover the current game only;
     * StatsService adds them to the player's lifetime stats when the game finishes.
     *
     * @param  int  $first_guesses  correct guesses that were the first of their turn
     * @param  int  $guess_seconds  total seconds from turn start to each correct guess
     * @param  int  $turns_drawn  turns drawn to the end
     * @param  int  $turns_guessed  drawn turns where someone guessed
     * @param  int  $turns_unguessed  drawn turns where nobody guessed
     * @param  int  $first_guess_seconds  total seconds until the first correct guess on this player's drawings
     */
    public function __construct(
        public string $id,
        public string $name,
        public int $score,
        public int $guesses,
        public int $correct_guesses,
        public bool $guessed,
        public ?string $room_token = null,
        public int $first_guesses = 0,
        public int $guess_seconds = 0,
        public int $turns_drawn = 0,
        public int $turns_guessed = 0,
        public int $turns_unguessed = 0,
        public int $first_guess_seconds = 0,
        public ?string $avatar = null,
    ) {}

    /**
     * A copy with the given fields changed (named arguments); every other field is kept.
     */
    public function with(mixed ...$changes): self
    {
        return new self(...array_merge(get_object_vars($this), $changes));
    }

    /**
     * A copy with this game's counters and guessed flag cleared; the score is kept.
     */
    public function withoutGameCounters(): self
    {
        return $this->with(
            guesses: 0,
            correct_guesses: 0,
            guessed: false,
            first_guesses: 0,
            guess_seconds: 0,
            turns_drawn: 0,
            turns_guessed: 0,
            turns_unguessed: 0,
            first_guess_seconds: 0,
        );
    }
}
