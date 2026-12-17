<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed baseline demo data so quickstart.md's manual walkthrough is
     * runnable immediately after `php artisan db:seed`.
     */
    public function run(): void
    {
        $tenant = Tenant::create([
            'name' => 'Demo Co',
            'status' => 'active',
        ]);

        $admin = User::factory()->create([
            'name' => 'Demo Admin',
            'email' => 'admin@demo.test',
            'password' => Hash::make('password'),
        ]);

        TenantMembership::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $admin->id,
            'role' => 'admin',
            'is_active' => true,
        ]);
    }
}
