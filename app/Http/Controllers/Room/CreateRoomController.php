<?php

namespace App\Http\Controllers\Room;

use App\Contracts\RoomServiceInterface;
use App\Http\Contracts\RoomEntranceServiceInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CreateRoomController extends Controller
{
    public function __construct(
        private RoomServiceInterface $roomService,
        private RoomEntranceServiceInterface $roomEntranceService,
    ) {}

    public function index(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:255', 'unique:rooms,name'],
        ]);

        $this->roomEntranceService->leaveCurrentRoom($request->user());
        $room = $this->roomService->create($request->user(), $validated['name']);

        return redirect()->route('room.lobby', $room);
    }
}
