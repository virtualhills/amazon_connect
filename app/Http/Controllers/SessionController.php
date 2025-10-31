<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuthSession;
use Illuminate\Http\JsonResponse;

final class SessionController extends Controller
{
    public function show(string $id): JsonResponse
    {
        $session = AuthSession::query()->findOrFail($id);

        return response()->json([
            'session_id' => $session->id,
            'tenant_id' => $session->tenant_id,
            'app_id' => $session->app_id,
            'status' => $session->status->value,
            'selling_partner_id' => $session->selling_partner_id,
            'marketplace_id' => $session->marketplace_id,
            'return_url' => $session->return_url,
            'error_code' => $session->error_code,
            'error_message' => $session->error_message,
            'updated_at' => $session->updated_at?->toIso8601String(),
        ]);
    }
}
