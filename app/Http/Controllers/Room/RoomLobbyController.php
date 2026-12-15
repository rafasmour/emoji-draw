<?php

namespace App\Http\Controllers\Room;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RoomLobbyController extends Controller
{
    public function index(Request $request, Room $room)
    {
        if ($room->status->started) {
            return redirect()->route('room.game', $room);
        }

        return Inertia::render('room/lobby', [
            'room' => [
                'id' => $room->getKey(),
                'name' => $room->name,
                'settings' => $room->settings,
                'users' => $room->users,
                'chat' => $room->chat,
                'owner' => $room->owner,
            ],
        ]);
    }
}
