<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'customer@lowkey.test'],
            [
                'name' => 'Rizky',
                'password' => Hash::make('password'),
                'role' => 'customer',
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin@lowkey.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        User::firstOrCreate(
            ['email' => 'keuangan@lowkey.test'],
            [
                'name' => 'Staff Keuangan',
                'password' => Hash::make('password'),
                'role' => 'keuangan',
            ]
        );
    }
}
