<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AuthEvent;
use App\Models\AuthSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuthEvent>
 */
class AuthEventFactory extends Factory
{
    protected $model = AuthEvent::class;

    public function definition(): array
    {
        return [
            'auth_session_id' => AuthSession::factory(),
            'type' => 'test',
            'payload_json' => ['foo' => 'bar'],
        ];
    }
}
