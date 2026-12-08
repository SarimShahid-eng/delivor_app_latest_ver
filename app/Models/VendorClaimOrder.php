<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Claim sent to a company for lifted expiry stock (table: vendor_claim_orders). */
// GRK AFRIDI
class VendorClaimOrder extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'vendor_claim_orders';

    public function childCompany(): BelongsTo
    {
        return $this->belongsTo(Companies::class, 'company_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(VendorClaimOrderDetails::class, 'vendor_claim_order_id');
    }
}
