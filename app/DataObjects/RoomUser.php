<?php

namespace App\DataObjects;

readonly class RoomUser
{
    public function __construct(
        public string $id,
        public string $name,
        public int $score,
        public int $guesses,
        public int $correct_guesses,
        public bool $guessed,
        public ?string $room_token = null,
    ) {}

    /**
     * A copy with the given fields changed (named arguments); every other field is kept.
     */
    public function with(mixed ...$changes): self
    {
        return new self(...array_merge(get_object_vars($this), $changes));
    }
}
