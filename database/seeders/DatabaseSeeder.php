<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'demo.user@microblog.com'],
            [
                'name' => 'Demo User',
                'username' => 'demo.user',
                'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
                'email' => 'demo.user@microblog.com',
                'email_verified_at' => now(),
            ]
        );

        User::factory(5)->hasPosts(2)->create();
    }
}
