<?php

namespace Database\Seeders;

use App\Models\AdminModule;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $users = [
            [
                'name' => 'Test Admin',
                'email' => 'admin@test.com',
                'password' => bcrypt('test'),
                'is_admin' => true,
                'email_verified_at' => now(),
                'avatar_preset' => 1, // Standard
            ],
            [
                'name' => 'Test User',
                'email' => 'user@test.com',
                'password' => bcrypt('test'),
                'is_admin' => false,
                'email_verified_at' => now(),
                'avatar_preset' => 8, // Neutral
            ],
            [
                'name' => 'Inactive User',
                'email' => 'inactive@test.com',
                'password' => bcrypt('test'),
                'is_admin' => false,
                'email_verified_at' => now(),
                'avatar_preset' => 6, // Brille
            ],
            [
                'name' => 'Unverified User',
                'email' => 'unverified@test.com',
                'password' => bcrypt('test'),
                'is_admin' => false,
                'email_verified_at' => null,
                'avatar_preset' => 5, // Dreitagebart
            ]
        ];

        foreach ($users as $user) {
            $createdUser = \App\Models\User::create($user);

            if ($createdUser->is_admin) {
                $createdUser->adminModules()->sync(AdminModule::all());
            }
        }
    }
}
