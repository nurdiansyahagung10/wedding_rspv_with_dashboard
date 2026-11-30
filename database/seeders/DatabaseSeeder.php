<?php

namespace Database\Seeders;

use App\Models\User;
use Hash;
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
        // User::factory(10)->create();
        User::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            ['name' => 'Admin', 'password' => Hash::make('admin321'), 'role' => 'admin'],
        );
        User::updateOrCreate(
            ['email' => 'staff@gmail.com'],
            ['name' => 'Staff', 'password' => Hash::make('wordpss213'), 'role' => 'staff'],
        );
    }
}
