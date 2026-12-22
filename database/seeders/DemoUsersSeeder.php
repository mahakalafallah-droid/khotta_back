<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['القارئ', 'reader@khotta.com', 'member'],
            ['المدير العام', 'admin@khotta.com', 'admin'],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            User::firstOrNew(['email' => $email])
                ->forceFill(['name' => $name, 'role' => $role, 'password' => Hash::make('password')])
                ->save();
        }
    }
}