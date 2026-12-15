<?php

use App\Http\Controllers\Room\ChatController;
use App\Http\Controllers\Room\CreateRoomController;
use App\Http\Controllers\Room\DestroyRoomController;
use App\Http\Controllers\Room\GameActionController;
use App\Http\Controllers\Room\GameStateController;
use App\Http\Controllers\Room\GameViewController;
use App\Http\Controllers\Room\GetRoomsController;
use App\Http\Controllers\Room\RoomConnectionHeartbeatController;
use App\Http\Controllers\Room\RoomEntranceController;
use App\Http\Controllers\Room\RoomLobbyController;
use App\Http\Controllers\Room\RoomOwnerController;
use App\Http\Controllers\Room\RoomResultsController;
use App\Http\Controllers\Room\RoomSettingsController;
use App\Http\Middleware\EnsureUserInRoom;
use App\Models\Room;
use Illuminate\Support\Facades\Route;

Route::bind('room', fn (string $roomId): ?Room => Room::query()->find($roomId));

Route::prefix('room')->middleware('ensure.authenticated')->group(function () {
    Route::get('/', [GetRoomsController::class, 'index'])->name('room.rooms');
    Route::post('create', [CreateRoomController::class, 'index'])->name('room.create');
    Route::post('join', [RoomEntranceController::class, 'join'])->name('room.join');
    // Not behind EnsureUserInRoom: following the link is how you get into the room.
    // Takes the raw id (no {room} binding) so a missing room can redirect with a flash.
    Route::get('{roomId}/invite', [RoomEntranceController::class, 'invite'])->name('room.invite');
    // TODO: ->middleware('room-auth') using room specific token
    Route::prefix('{room}')->middleware(EnsureUserInRoom::class)->group(function () {
        Route::get('/', [RoomLobbyController::class, 'index'])->name('room.lobby');
        Route::delete('/', [DestroyRoomController::class, 'destroy'])->name('room.destroy');
        Route::get('game', [GameViewController::class, 'index'])->name('room.game');
        Route::get('results', [RoomResultsController::class, 'index'])->name('room.results');
        Route::post('leave', [RoomEntranceController::class, 'leave'])->name('room.leave');
        Route::post('connection/heartbeat', [RoomConnectionHeartbeatController::class, 'store'])->name('room.connection.heartbeat');
        Route::get('messages', [ChatController::class, 'getMessages'])->name('room.messages');
        Route::post('messages', [ChatController::class, 'sendMessage'])->name('room.send.message');
        Route::get('settings', [RoomSettingsController::class, 'settings'])->name('room.settings');
        Route::patch('settings', [RoomSettingsController::class, 'updateSettings'])->name('room.update.settings');
        Route::patch('change-owner', [RoomOwnerController::class, 'changeOwner'])->name('room.change.owner');
        Route::get('canvas', [GameActionController::class, 'canvas'])->name('room.canvas');
        Route::post('canvas', [GameActionController::class, 'stroke'])->name('room.stroke');
        Route::post('guess', [GameActionController::class, 'guess'])->name('room.guess');
        Route::post('start', [GameStateController::class, 'start'])->name('room.start');
        Route::post('stop', [GameStateController::class, 'stop'])->name('room.stop');
        Route::post('kick', [RoomEntranceController::class, 'kick'])->name('room.kick');
    });

});
