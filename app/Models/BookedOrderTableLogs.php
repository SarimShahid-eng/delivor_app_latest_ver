<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

/** Names of TXT files already imported into booked_orders (table: booked_order_table_logs). */
// GRK AFRIDI
class BookedOrderTableLogs extends LegacyModel
{
    protected $table = 'booked_order_table_logs';
}
