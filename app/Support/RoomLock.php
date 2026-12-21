<?php

namespace App\Support;

use App\Models\Room;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Serializes read-modify-save on a room document so concurrent requests can't overwrite each other.
 *
 * The room is refreshed once the lock is held, so do every check and change inside the callback.
 * Re-entrant within a process: a service that already holds the room's lock (leave → stop,
 * RoundHandler → changeRound) runs nested callbacks straight away, without refreshing.
 */
class RoomLock
{
    /** Seconds before an abandoned lock (crashed holder) expires. */
    private const HOLD_SECONDS = 10;

    /** @var array<string, true> rooms whose lock this process holds */
    private static array $held = [];

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function run(Room $room, callable $callback): mixed
    {
        $key = (string) $room->getKey();

        if (isset(self::$held[$key])) {
            return $callback();
        }

        try {
            return Cache::lock("room:{$key}", self::HOLD_SECONDS)->block(
                (int) config('room.lock_wait_seconds'),
                function () use ($room, $key, $callback) {
                    self::$held[$key] = true;

                    try {
                        try {
                            $room->refresh();
                        } catch (ModelNotFoundException) {
                            throw new HttpException(404, 'Room not found.');
                        }

                        return $callback();
                    } finally {
                        unset(self::$held[$key]);
                    }
                },
            );
        } catch (LockTimeoutException) {
            throw new HttpException(409, 'The room is busy, try again.');
        }
    }
}
