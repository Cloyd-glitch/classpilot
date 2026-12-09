<?php

return [

    /*
    |--------------------------------------------------------------------------
    | School Subscription Plan
    |--------------------------------------------------------------------------
    |
    | Every school is billed on a single Stripe subscription ("default" type)
    | against this price. Billing is warn-only for now: schools keep full
    | access while their subscription is missing or past due.
    |
    */

    'price_id' => env('STRIPE_PRICE_ID'),

    'plan_name' => env('STRIPE_PLAN_NAME', 'ClassPilot School Plan'),

];
