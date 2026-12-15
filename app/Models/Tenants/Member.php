<?php

namespace App\Models\Tenants;

use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @mixin IdeHelperMember
 */
class Member extends Authenticatable
{
    use BelongsToCompany, HasApiTokens, HasFactory, Notifiable;

    protected $guarded = ['id'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function receivables(): HasMany
    {
        return $this->hasMany(Receivable::class);
    }

    public function sellings(): HasMany
    {
        return $this->hasMany(Selling::class);
    }
}
