<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * Base controller. Extends the routing controller so the legacy
 * $this->middleware(...) calls in constructors keep working.
 */
// GRK AFRIDI
abstract class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;
}
