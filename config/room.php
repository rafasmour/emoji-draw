<?php

return [
    'disconnect_grace_seconds' => (int) env('ROOM_DISCONNECT_GRACE_SECONDS', 30),
    'heartbeat_interval_seconds' => (int) env('ROOM_HEARTBEAT_INTERVAL_SECONDS', 10),
    // Get-ready window before each turn so the artist can read the phrase.
    'turn_intro_seconds' => (int) env('ROOM_TURN_INTRO_SECONDS', 5),
    // How long a request waits for another one to finish changing the same room.
    'lock_wait_seconds' => (int) env('ROOM_LOCK_WAIT_SECONDS', 5),
];
