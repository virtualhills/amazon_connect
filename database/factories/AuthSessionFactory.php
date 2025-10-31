<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AuthSessionStatus;
use App\Models\AuthSession;
use App\Models\BrokerApplication;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AuthSession>
 */
class AuthSessionFactory extends Factory
{
    protected $model = AuthSession::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'tenant_id' => Tenant::factory(),
            'app_id' => BrokerApplication::factory(),
            'state' => base64_encode(random_bytes(16)),
            'code_verifier' => base64_encode(random_bytes(32)),
            'return_url' => $this->faker->url(),
            'status' => AuthSessionStatus::INITIATED,
        ];
    }
}
