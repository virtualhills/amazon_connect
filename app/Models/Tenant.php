<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function apps(): HasMany
    {
        return $this->hasMany(BrokerApplication::class);
    }

    public function sellers(): HasMany
    {
        return $this->hasMany(Seller::class);
    }
}
