<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BrokerApplication extends Model
{
    use HasFactory;

    protected $table = 'apps';

    protected $fillable = [
        'tenant_id',
        'name',
        'webhook_url',
        'webhook_hmac_secret',
        'init_hmac_secret',
        'allowed_return_url_pattern',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(AuthSession::class, 'app_id');
    }
}
