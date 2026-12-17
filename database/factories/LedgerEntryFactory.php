<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Account;
use App\Models\LedgerEntry;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LedgerEntry>
 */
class LedgerEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'account_id' => Account::factory(),
            'amount_minor_units' => fake()->numberBetween(-10000, 10000),
            'reference_type' => 'manual',
            'reference_id' => 0,
        ];
    }
}
