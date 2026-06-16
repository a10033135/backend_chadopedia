<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 後台（Filament）初始管理者帳號，登入後請立即修改密碼。
        User::firstOrCreate(
            ['email' => 'a10033135@gmail.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('fvAGWsMEPcPAArQ'),
            ]
        );

        $this->call([
            CategorySeeder::class,
            ContentSeeder::class,
        ]);
    }
}
