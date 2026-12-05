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
        $admin = User::query()->firstOrNew(['email' => 'admin@ukay.test']);
        $admin->forceFill([
            'name' => 'Store Administrator',
            'phone' => '09171234567',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ])->save();

        $staff = User::query()->firstOrNew(['email' => 'staff@ukay.test']);
        $staff->forceFill([
            'name' => 'Store Staff',
            'phone' => '09181234567',
            'password' => Hash::make('password'),
            'role' => UserRole::Staff,
            'email_verified_at' => now(),
        ])->save();

        $customer = User::query()->firstOrNew(['email' => 'customer@ukay.test']);
        $customer->forceFill([
            'name' => 'Juan Dela Cruz',
            'phone' => '09191234567',
            'password' => Hash::make('password'),
            'role' => UserRole::Customer,
            'email_verified_at' => now(),
        ])->save();
    }
}
