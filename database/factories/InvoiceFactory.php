<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InvoiceDirection;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $total = fake()->numberBetween(1000, 500000);

        return [
            'tenant_id' => Tenant::factory(),
            'direction' => InvoiceDirection::Receivable,
            'counterparty_name' => fake()->company(),
            'total_amount_minor_units' => $total,
            'outstanding_amount_minor_units' => $total,
            'status' => InvoiceStatus::Outstanding,
        ];
    }
}
