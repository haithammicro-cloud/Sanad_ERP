<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Enforce Maker-Checker Principle
    |--------------------------------------------------------------------------
    |
    | When enabled, users cannot approve or disburse claims, loans, or vouchers
    | that they created themselves (separation of duties).
    |
    */
    'enforce_maker_checker' => env('SANAD_ENFORCE_MAKER_CHECKER', null),

    /*
    |--------------------------------------------------------------------------
    | Master Emergency Security PIN
    |--------------------------------------------------------------------------
    |
    | Secret PIN required to execute emergency CLI recovery tools such as
    | resetting administrator passwords directly on the server console.
    | Must be explicitly defined in .env and not left to a weak default.
    |
    */
    'emergency_pin' => env('SANAD_EMERGENCY_PIN'),
];
