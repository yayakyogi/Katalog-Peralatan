<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'Administrator', 'email' => 'admin@example.com', 'role' => UserRole::Admin],
            ['name' => 'Viewer', 'email' => 'viewer@example.com', 'role' => UserRole::Viewer],
        ];

        foreach ($accounts as $account) {
            // role & email_verified_at tidak fillable, jadi diisi dengan forceFill.
            User::firstOrNew(['email' => $account['email']])
                ->forceFill([
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'password' => 'password',
                    'email_verified_at' => now(),
                ])
                ->save();
        }
    }
}
