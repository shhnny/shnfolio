<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Portfolio Owner
    |--------------------------------------------------------------------------
    |
    | The single account allowed to manage projects. The owner is identified by
    | email, so nothing personal is hard-coded in the source code.
    |
    */

    'owner' => [
        'name' => env('PORTFOLIO_OWNER_NAME', 'Portfolio Owner'),
        'email' => env('PORTFOLIO_OWNER_EMAIL'),
    ],

    'image_disk' => env('PORTFOLIO_IMAGE_DISK', 'public'),

];
