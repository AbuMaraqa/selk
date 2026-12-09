<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolesAndPermissionsSeeder::class, ShippingMethodSeeder::class, CatalogSeeder::class, WholesalePriceSeeder::class, CustomerSeeder::class, OrderSeeder::class]);

        $email = (string) env('ADMIN_EMAIL', 'admin@selk.test');

        // Owner's decision (2026-12-09): ADMIN_PASSWORD if set, otherwise 123456789 in every environment.
        $password = (string) (env('ADMIN_PASSWORD') ?: '123456789');

        // updateOrCreate: re-running the seeder also resets the existing admin's password.
        // The model's `hashed` cast hashes the plain password.
        User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => 'مدير النظام', 'password' => $password, 'is_active' => true, 'email_verified_at' => now()],
        )->assignRole('super-admin');

        $this->command?->warn("Super admin: {$email} / {$password}");
    }
}
