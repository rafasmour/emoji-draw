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
        $secondsLeft = Carbon::now()->diffInSeconds($status->time);
        // Mirror HintHandler's schedule so players who load mid-round see the current hint.
        $timeLimit = $room->settings->timeLimit;
        $secondsElapsed = min($timeLimit, max(0, $timeLimit - $secondsLeft));
        $hintsRevealed = (int) floor($secondsElapsed / HintHandler::HINT_INTERVAL_SECONDS);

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
                    'term' => $isArtist ? $status->term : null,
                    'hint' => $isArtist ? null : $this->buildHint($status->term, $hintsRevealed),
                    'guesses' => $status->guesses,
                ],
                'artist' => $room->artist,
            ],
        ]);
    }
}
