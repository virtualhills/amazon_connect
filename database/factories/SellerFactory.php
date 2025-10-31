<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\BrokerApplication;
use App\Models\Seller;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Seller>
 */
class SellerFactory extends Factory
{
    protected $model = Seller::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'app_id' => BrokerApplication::factory(),
            'selling_partner_id' => 'SP-' . $this->faker->bothify('##########'),
            'marketplace_ids' => [$this->faker->bothify('ATVPDKIKX0DER')],
        ];
    }
}
