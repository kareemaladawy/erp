<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\StockItem;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockItem>
 */
class StockItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'code' => strtoupper(fake()->unique()->bothify('SKU-####')),
            'description' => fake()->words(3, true),
            'unit_of_measure' => 'each',
            'low_stock_threshold' => null,
            'is_active' => true,
        ];
    }
}
