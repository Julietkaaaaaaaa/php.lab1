<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@travel.test'],
            [
                'first_name' => 'Адмін',
                'last_name' => 'Системи',
                'phone' => '+380500000001',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );
    }
}
