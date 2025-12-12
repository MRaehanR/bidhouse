<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'John Doe',
                'email' => 'user1@gmail.com',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Jane Smith',
                'email' => 'user2@gmail.com',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Bob Johnson',
                'email' => 'user3@gmail.com',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Alice Williams',
                'email' => 'user4@gmail.com',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Charlie Brown',
                'email' => 'user5@gmail.com',
                'password' => Hash::make('password123'),
            ],
        ];

        foreach ($users as $user) {
            User::create($user);
        }
    }
}
