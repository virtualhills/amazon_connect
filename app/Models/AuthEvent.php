<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'auth_session_id',
        'type',
        'payload_json',
    ];

    protected $casts = [
        'payload_json' => 'array',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(AuthSession::class, 'auth_session_id');
    }
}
