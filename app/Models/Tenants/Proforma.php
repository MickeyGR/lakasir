<?php

namespace App\Models\Tenants;

use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property float $grand_total_price
 */
class Proforma extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'user_id',
        'member_id',
        'number',
        'total_price',
        'tax_price',
        'discount_price',
        'total_discount_per_item',
        'tax',
        'status',
        'notes',
    ];

    protected $appends = [
        'grand_total_price',
    ];

    public function details(): HasMany
    {
        return $this->hasMany(ProformaDetail::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function grandTotalPrice(): Attribute
    {
        return Attribute::make(get: fn () => $this->total_price - $this->tax_price - $this->total_discount_per_item - $this->discount_price);
    }
}
