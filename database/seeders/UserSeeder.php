<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Tài khoản demo, mật khẩu chung là "password". Chỉ dùng trên máy local.
     */
    public function run(): void
    {
        $users = [
            ['name' => 'Quản trị viên', 'email' => 'admin@example.com', 'roles' => UserRole::Admin],
            ['name' => 'Nhân viên', 'email' => 'staff@example.com', 'roles' => UserRole::Staff],
            ['name' => 'Khách hàng', 'email' => 'user@example.com', 'roles' => UserRole::User],
        ];

        foreach ($users as $user) {
            User::query()->firstOrNew(['email' => $user['email']])
                ->forceFill([
                    ...$user,
                    'password' => 'password',
                    'email_verified_at' => now(),
                ])
                ->save();
        }
    }
}
