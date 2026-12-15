<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin key
    |--------------------------------------------------------------------------
    |
    | Unlocks the read-only admin overview at /admin. There is no admin user:
    | whoever enters this key gets an admin session. Leave it empty to turn
    | the admin pages off entirely (every admin route returns 404).
    |
    */

    'key' => env('ADMIN_KEY'),

];
