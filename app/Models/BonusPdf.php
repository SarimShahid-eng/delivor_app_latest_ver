<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

/** Bonus list PDFs shown in the mobile app (table: bonus_pdfs, files in public/bonus_pdf). */
// GRK AFRIDI
class BonusPdf extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'bonus_pdfs';
}
