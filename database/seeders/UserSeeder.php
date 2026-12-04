<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment(['local', 'testing'])) {
            User::updateOrCreate(
                ['email' => 'admin@gmail.com'],
                [
                    'name' => 'Viewer Admin',
                    'password' => bcrypt('Admin'),
                ]
            );
        }
    }
}
