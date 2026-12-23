<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'admin123', 'role' => 'admin'],
            ['name' => 'Operator', 'email' => 'operator@example.com', 'password' => 'operator123', 'role' => 'operator'],
            ['name' => 'User', 'email' => 'user@example.com', 'password' => 'user123', 'role' => 'user'],
        ];

        foreach ($users as $attributes) {
            $user = User::updateOrCreate(
                ['email' => $attributes['email']],
                [
                    'name' => $attributes['name'],
                    'password' => $attributes['password'],
                ]
            );

            $user->role = $attributes['role'];
            $user->save();
        }
    }
}
