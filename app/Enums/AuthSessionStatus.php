<?php

declare(strict_types=1);

namespace App\Enums;

enum AuthSessionStatus: string
{
    case INITIATED = 'initiated';
    case AUTHORIZED = 'authorized';
    case WEBHOOK_PENDING = 'webhook_pending';
    case DELIVERED = 'delivered';
    case FAILED = 'failed';
}
