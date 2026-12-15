<?php

namespace App\Http\Controllers\Room;

use App\Http\Contracts\RoomEntranceServiceInterface;
use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RoomEntranceController extends Controller
{
    public function __construct(
        private RoomEntranceServiceInterface $roomEntranceService,
    ) {}

    public function join(Request $request): mixed
    {
        $validated = $request->validate([
            'room_id' => ['required', 'string'],
        ]);

        $room = Room::where('id', (string) $validated['room_id'])->first();

        try {
            $this->roomEntranceService->join($request->user(), $room);
        } catch (HttpException $e) {
            if ($e->getStatusCode() === 422) {
                return Inertia::render('room/full', []);
            }

            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }

        $destination = $this->destinationAfterJoining($room);

        if ($request->expectsJson()) {
            return response()->json(['redirect' => route($destination, $room)]);
        }

        return response()->redirectToRoute($destination, $room);
    }

    /**
     * Shareable link: joins the room (brand-new visitors get a guest account first) and opens it.
     */
    public function invite(Request $request, string $roomId): RedirectResponse
    {
        $room = Room::where('id', $roomId)->first();

        try {
            $this->roomEntranceService->join($request->user(), $room);
        } catch (HttpException $e) {
            return response()->redirectToRoute('room.rooms')->with('error', $e->getMessage());
        }

        return response()->redirectToRoute($this->destinationAfterJoining($room), $room);
    }

    /**
     * Mid-game joiners go straight into the running game.
     */
    private function destinationAfterJoining(Room $room): string
    {
        return $room->status->started ? 'room.game' : 'room.lobby';
    }

    public function leave(Request $request, Room $room): mixed
    {
        try {
            $this->roomEntranceService->leave($request->user(), $room);

            if ($request->expectsJson()) {
                return response()->json(['redirect' => route('room.rooms')]);
            }

            return response()->redirectToRoute('room.rooms');
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }
    }

    public function kick(Request $request, Room $room): mixed
    {
        $validated = $request->validate([
            'user_id' => ['required', 'string'],
        ]);

        try {
            $this->roomEntranceService->kick($request->user(), $room, $validated['user_id']);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json(['message' => 'player kicked']);
    }
}
