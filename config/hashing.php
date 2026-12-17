<?php

declare(strict_types=1);

use Illuminate\Support\Env;

/*
| The bcrypt cost is a deployment secret: it is supplied only by the
| environment (never committed) and the app does not boot without it.
*/
return [

    'driver' => 'bcrypt',

    'bcrypt' => [
        'rounds' => (int) Env::getOrFail('BCRYPT_ROUNDS'),
        'verify' => true,
        'limit' => null,
    ],

    'rehash_on_login' => true,

];
