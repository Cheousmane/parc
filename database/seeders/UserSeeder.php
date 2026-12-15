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
            ['login' => 'admin'],
            [
                'name' => 'Administrateur',
                'email' => 'admin@parc.local',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        User::firstOrCreate(
            ['login' => 'ousmane'],
            [
                'name' => 'Ousmane SIDIBE',
                'email' => 'ousmane@parc.local',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        User::firstOrCreate(
            ['login' => 'technicien'],
            [
                'name' => 'Technicien Test',
                'email' => 'tech@parc.local',
                'password' => Hash::make('password'),
                'role' => 'user',
            ]
        );
    }
}
