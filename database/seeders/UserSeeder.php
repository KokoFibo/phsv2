<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Idempotent: running the seeder twice never duplicates or resets other accounts.
        User::updateOrCreate(
            ['email' => 'kokonacci@gmail.com'],
            [
                'name' => 'Anton Phan',
                'password' => '12345678', // hashed by the model cast
                'role' => Role::Developer,
                'locale' => 'id',
                'theme' => 'light',
            ],
        );
    }
}
