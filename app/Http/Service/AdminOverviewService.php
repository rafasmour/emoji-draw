<?php

namespace App\Http\Service;

use App\DataObjects\AdminOverview;
use App\DataObjects\AdminRoom;
use App\DataObjects\RoomUser;
use App\Http\Contracts\AdminOverviewServiceInterface;
use App\Http\Contracts\StatsServiceInterface;
use App\Models\Room;
use App\Models\Term;
use App\Models\User;
use MongoDB\Collection;

class AdminOverviewService implements AdminOverviewServiceInterface
{
    private const TOP_PLAYERS = 10;

    public function __construct(
        private StatsServiceInterface $statsService,
    ) {}

    public function overview(): AdminOverview
    {
        $rooms = Room::query()->get()
            ->map(fn (Room $room) => $this->room($room))
            ->sortBy([['in_game', 'desc'], ['players', 'desc'], ['name', 'asc']])
            ->values();

        $registered = User::query()->where('is_guest', '!=', true);

        return new AdminOverview(
            rooms: $rooms->all(),
            rooms_in_game: $rooms->where('in_game', true)->count(),
            players_in_rooms: $rooms->sum('players'),
            registered_users: (clone $registered)->count(),
            guest_users: User::query()->where('is_guest', true)->count(),
            new_accounts_this_week: (clone $registered)->where('created_at', '>=', now()->subDays(7))->count(),
            stats: $this->statsService->totals(),
            top_by_games: $this->statsService->topPlayers('games', self::TOP_PLAYERS),
            top_by_correct: $this->statsService->topPlayers('correct', self::TOP_PLAYERS),
            terms_total: Term::query()->count(),
            terms_by_difficulty: $this->countTermsBy('difficulty', Term::DIFFICULTIES),
            terms_by_category: $this->countTermsBy('category', Term::CATEGORIES),
            generated_at: now()->toIso8601String(),
        );
    }

    private function room(Room $room): AdminRoom
    {
        $status = $room->status;
        $inGame = (bool) $status?->started;
        $owner = $room->users->first(fn (RoomUser $seat) => $seat->id === $room->owner);

        return new AdminRoom(
            id: (string) $room->getKey(),
            name: (string) $room->name,
            owner: $owner?->name,
            players: $room->users->count(),
            cap: (int) $room->settings?->cap,
            public: (bool) $room->settings?->public,
            in_game: $inGame,
            round: $inGame ? $status->round + 1 : null,
            rounds: (int) $room->settings?->rounds,
            turn_in_round: $inGame ? $status->turnInRound + 1 : null,
            turns_in_round: $inGame ? $status->turnsInRound() : null,
            created_at: $room->created_at?->toIso8601String(),
        );
    }

    /**
     * Term counts by the given field: every known value in its usual order (zero when there are
     * none), then any other stored value alphabetically.
     *
     * @param  list<string>  $known
     * @return array<string, int>
     */
    private function countTermsBy(string $field, array $known): array
    {
        $groups = Term::query()->toBase()->raw(fn (Collection $terms) => $terms->aggregate(
            [
                ['$group' => ['_id' => '$'.$field, 'count' => ['$sum' => 1]]],
                ['$sort' => ['_id' => 1]],
            ],
            ['typeMap' => ['root' => 'array', 'document' => 'array']],
        ));

        $counts = array_fill_keys($known, 0);
        foreach ($groups as $group) {
            $value = (string) ($group['_id'] ?? '') ?: 'none';
            $counts[$value] = ($counts[$value] ?? 0) + (int) $group['count'];
        }

        return $counts;
    }
}
