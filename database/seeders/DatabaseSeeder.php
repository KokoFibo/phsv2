<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UserSeeder::class);
        // Sample cities/viharas/members for trying the UI:  php artisan db:seed --class=DemoSeeder
    }
}
