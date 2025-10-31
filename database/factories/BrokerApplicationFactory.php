<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BrokerApplication;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BrokerApplication>
 */
class BrokerApplicationFactory extends Factory
{
    protected $model = BrokerApplication::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => $this->faker->domainWord(),
            'webhook_url' => $this->faker->url(),
            'webhook_hmac_secret' => Str::random(40),
            'init_hmac_secret' => Str::random(40),
            'allowed_return_url_pattern' => '^https:\/\/' . $this->faker->domainWord() . '\\.example\.com\/.*',
        ];
    }
}
