<?php

namespace App\DataObjects;

readonly class RoomStatus
{
    /**
     * @param  int  $round  0-based round; a round ends once everyone has drawn
     * @param  int  $turn  0-based turn counter for the whole game, never reused (stale-job guard)
     * @param  array<int, string>  $queue  ids of the players still to draw this round, in order
     * @param  int  $turnInRound  0-based position of the current turn within the round
     * @param  array<int, string>  $drawn  ids of the players who drew (or are drawing) this round
     * @param  string  $startsAt  when drawing and guessing open, after the get-ready intro; `time` is when the turn ends
     * @param  array<int, string>  $usedTerms  terms played so far this game, the current one included (no repeats)
     */
    public function __construct(
        public bool $started,
        public int $round,
        public string $time,
        public string $term,
        public int $guesses,
        public int $turn = 0,
        public array $queue = [],
        public int $turnInRound = 0,
        public array $drawn = [],
        public string $startsAt = '',
        public array $usedTerms = [],
    ) {}

    /**
     * A copy with the given fields changed (named arguments); every other field is kept.
     */
    public function with(mixed ...$changes): self
    {
        return new self(...array_merge(get_object_vars($this), $changes));
    }

    public function turnsInRound(): int
    {
        return $this->turnInRound + 1 + count($this->queue);
    }

    /**
     * Whether the player already drew this round or is still queued to.
     */
    public function hasTurnThisRound(string $userId): bool
    {
        return in_array($userId, $this->drawn, true) || in_array($userId, $this->queue, true);
    }
}
