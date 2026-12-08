<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

/*
 * Hashids configuration — copied unchanged from the legacy application.
 * The salt and length MUST stay identical: every hashed ID in URLs, bookmarks
 * and the mobile app is derived from them.
 */

return [

    'default' => 'main',

    'connections' => [

        'main' => [
            'salt' => md5('lJ}o@}RHJOsju=]{y[!nfsWQ+w![Hb++M4`p~K N3wE4-1m=2ulia#:,t@{tdSLH'),
            'length' => 25,
        ],

        'alternative' => [
            'salt' => md5('C.}fb)D&IA*dQQ]5|+;KEWjHKD}iCnJDCS0i|8_e:z/2r,.UVxU7_d<:]CDTe_ Q'),
            'length' => 25,
        ],

    ],

];
