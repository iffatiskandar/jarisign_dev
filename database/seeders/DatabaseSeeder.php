<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SignSeeder::class,
            ModuleSeeder::class,
            ModelRegistrySeeder::class,
        ]);

        // Admin bootstrap: only when credentials are supplied via env.
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if ($email && $password && ! User::withTrashed()->where('email', $email)->exists()) {
            User::create([
                'name' => 'Admin',
                'email' => $email,
                'password' => $password,
                'role' => Role::Admin,
            ]);
        }
    }
}
