<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Line of a vendor claim (table: vendor_claim_order_details). */
// GRK AFRIDI
class VendorClaimOrderDetails extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'vendor_claim_order_details';

    public function childProduct(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'item_id');
    }

    public function vendorClaimOrder(): BelongsTo
    {
        return $this->belongsTo(VendorClaimOrder::class, 'vendor_claim_order_id');
    }
}
