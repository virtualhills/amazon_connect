<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LwaCredential extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'app_id',
        'refresh_token_enc',
        'refresh_token_nonce',
        'revoked_at',
    ];

    protected $casts = [
        'revoked_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function app(): BelongsTo
    {
        return $this->belongsTo(BrokerApplication::class, 'app_id');
    }
}
