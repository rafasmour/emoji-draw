<?php

namespace App\Http\Service;

use App\DataObjects\RoomUser;
use App\DataObjects\TopPlayer;
use App\DataObjects\UserStats;
use App\Http\Contracts\StatsServiceInterface;
use App\Models\Room;
use App\Models\User;
use InvalidArgumentException;
use MongoDB\Collection;

class StatsService implements StatsServiceInterface
{
    /** Every stored counter, by its path inside `stats`. */
    private const COUNTERS = [
        'games',
        'drawing.turns', 'drawing.guessed', 'drawing.unguessed', 'drawing.first_guess_seconds',
        'guessing.guesses', 'guessing.correct', 'guessing.first', 'guessing.seconds',
    ];

    private const LEADERBOARDS = [
        'games' => 'stats.games',
        'correct' => 'stats.guessing.correct',
    ];

    public function recordGame(Room $room): void
    {
        // Atomic $inc per player, so stats accumulate across games (and concurrent games) without overwrites.
        $room->users->each(fn (RoomUser $seat) => User::where('id', $seat->id)->update([
            '$inc' => [
                'stats.games' => 1,
                'stats.guessing.guesses' => $seat->guesses,
                'stats.guessing.correct' => $seat->correct_guesses,
                'stats.guessing.first' => $seat->first_guesses,
                'stats.guessing.seconds' => $seat->guess_seconds,
                'stats.drawing.turns' => $seat->turns_drawn,
                'stats.drawing.guessed' => $seat->turns_guessed,
                'stats.drawing.unguessed' => $seat->turns_unguessed,
                'stats.drawing.first_guess_seconds' => $seat->first_guess_seconds,
            ],
        ]));
    }

    public function forUser(User $user): UserStats
    {
        $stats = $user->fresh()?->getAttribute('stats');

        return UserStats::fromArray(is_array($stats) ? $stats : null);
    }

    public function totals(): UserStats
    {
        $group = ['_id' => null];
        foreach (self::COUNTERS as $counter) {
            $group[str_replace('.', '__', $counter)] = ['$sum' => '$stats.'.$counter];
        }

        $sums = User::query()->toBase()->raw(fn (Collection $users) => $users->aggregate(
            [['$group' => $group]],
            ['typeMap' => ['root' => 'array', 'document' => 'array']],
        ))->toArray()[0] ?? [];

        $stats = [];
        foreach (self::COUNTERS as $counter) {
            data_set($stats, $counter, (int) ($sums[str_replace('.', '__', $counter)] ?? 0));
        }

        return UserStats::fromArray($stats);
    }

    public function topPlayers(string $by = 'games', int $limit = 10): array
    {
        $field = self::LEADERBOARDS[$by] ?? throw new InvalidArgumentException("Unknown leaderboard [{$by}].");

        return User::query()
            ->where($field, '>', 0)
            ->orderByDesc($field)
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (User $user) => new TopPlayer(
                id: (string) $user->getKey(),
                name: (string) $user->name,
                is_guest: (bool) $user->is_guest,
                stats: UserStats::fromArray(is_array($user->getAttribute('stats')) ? $user->getAttribute('stats') : null),
                avatar: $user->avatar_url,
            ))
            ->values()
            ->all();
    }
}
