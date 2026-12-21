<?php

namespace App\Http\Controllers\Room;

use App\Concerns\BuildsHint;
use App\Http\Controllers\Controller;
use App\Jobs\HintHandler;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GameViewController extends Controller
{
    use BuildsHint;

    public function index(Request $request, Room $room): Response|RedirectResponse
    {
        if (! $room->status->started) {
            return redirect()->route('room.lobby', $room);
        }

        $status = $room->status;
        $isArtist = (string) $request->user()->getKey() === (string) $room->artist;
        $now = Carbon::now();
        $secondsLeft = $now->diffInSeconds($status->time);
        $timeLimit = $room->settings->timeLimit;
        $startsAt = $status->startsAt !== ''
            ? Carbon::parse($status->startsAt)
            : Carbon::parse($status->time)->subSeconds($timeLimit);
        $startsIn = max(0, $now->diffInSeconds($startsAt));
        // Mirror HintHandler's schedule, which counts from the end of the get-ready intro.
        $secondsElapsed = min($timeLimit, max(0, $startsAt->diffInSeconds($now)));
        $hintsRevealed = min(
            $this->maxHintReveals($status->term),
            (int) floor($secondsElapsed / HintHandler::HINT_INTERVAL_SECONDS),
        );

        return Inertia::render('room/game', [
            'is_artist' => $isArtist,
            'room' => [
                'id' => $room->getKey(),
                'name' => $room->name,
                'settings' => $room->settings,
                'users' => $room->users,
                'chat' => $room->chat,
                'owner' => $room->owner,
                'canvas' => $room->canvas,
                'status' => [
                    'started' => $status->started,
                    'round' => $status->round,
                    'turn' => $status->turn,
                    'turn_in_round' => $status->turnInRound,
                    'turns_in_round' => $status->turnsInRound(),
                    'time' => $secondsLeft,
                    'starts_in' => $startsIn,
                    'term' => $isArtist ? $status->term : null,
                    'hint' => $isArtist ? null : $this->buildHint($status->term, $hintsRevealed),
                    'guesses' => $status->guesses,
                ],
                'artist' => $room->artist,
            ],
        ]);
    }
}
