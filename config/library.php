<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Library Contact Details
    |--------------------------------------------------------------------------
    |
    | Shown to visitors in the site footer and in the login page help text.
    | Leave a value empty to hide it.
    |
    */

    'phone' => env('LIBRARY_PHONE'),

    'address' => env('LIBRARY_ADDRESS'),

    'opening_hours' => env('LIBRARY_OPENING_HOURS'),

    /*
    |--------------------------------------------------------------------------
    | Reservations
    |--------------------------------------------------------------------------
    |
    | How many books a member may hold at once: active reservations (pending
    | or ready for pick-up) plus the books in their cart.
    |
    */

    'max_active_reservations' => (int) env('LIBRARY_MAX_RESERVATIONS', 5),

];
