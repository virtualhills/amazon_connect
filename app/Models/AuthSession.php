<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AuthSessionStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuthSession extends Model
{
    use HasFactory;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'tenant_id',
        'app_id',
        'state',
        'code_verifier',
        'return_url',
        'status',
        'selling_partner_id',
        'marketplace_id',
        'error_code',
        'error_message',
    ];

    protected $casts = [
        'status' => AuthSessionStatus::class,
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function app(): BelongsTo
    {
        return $this->belongsTo(BrokerApplication::class, 'app_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(AuthEvent::class);
    }

    protected function status(): Attribute
    {
        return Attribute::make(
            get: static fn (?AuthSessionStatus $value) => $value ?? AuthSessionStatus::INITIATED,
        );
    }
}
