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
                'password' => 'password',
                'email' => 'demo.user@microblog.com',
                'email_verified_at' => now(),
            ]
        );

        User::factory(5)->hasPosts(2)->create();
    }
}
