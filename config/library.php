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
    | Library Timezone
    |--------------------------------------------------------------------------
    |
    | Dates are stored in UTC. Calendar days (the last pick-up day, the
    | reservation date filters, "today" on the overview) follow the library's
    | own clock.
    |
    */

    'timezone' => env('LIBRARY_TIMEZONE', 'Europe/Sofia'),

    /*
    |--------------------------------------------------------------------------
    | Reservations
    |--------------------------------------------------------------------------
    |
    | How many books a member may hold at once: the books in their active
    | reservations (pending or ready for pick-up) plus the books in their cart.
    | And how many days a ready reservation waits at the front desk.
    |
    */

    'max_active_reservations' => (int) env('LIBRARY_MAX_RESERVATIONS', 5),

    'pickup_days' => (int) env('LIBRARY_PICKUP_DAYS', 3),

    /*
    |--------------------------------------------------------------------------
    | Loans
    |--------------------------------------------------------------------------
    |
    | How many open loans (with a book still out) a member may have at once.
    | Each loan holds up to five books (Loan::MAX_BOOKS).
    |
    */

    'max_loans' => (int) env('LIBRARY_MAX_LOANS', 5),

];
