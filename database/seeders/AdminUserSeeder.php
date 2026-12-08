<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'cwnetia@gmail.com'],
            [
                'name' => 'Cyrus Netia',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'phone' => '0720705815',
                'email_verified_at' => now(),
            ]
        );
    }
}
