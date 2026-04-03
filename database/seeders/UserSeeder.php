<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //  Admin
        User::updateOrCreate(
            ['email' => 'admin@marketplace.test'],
            [
                'name'     => 'Marketplace Admin',
                'password' => Hash::make('password'),
                'role'     => 'admin',
            ]
        );

        //  Sample Customers
        $customers = [
            ['name' => 'Alice Johnson', 'email' => 'alice@example.test'],
            ['name' => 'Bob Smith',     'email' => 'bob@example.test'],
            ['name' => 'Carol Davis',   'email' => 'carol@example.test'],
        ];

        foreach ($customers as $customer) {
            User::updateOrCreate(
                ['email' => $customer['email']],
                [
                    'name'     => $customer['name'],
                    'password' => Hash::make('password'),
                    'role'     => 'customer',
                ]
            );
        }

        //  Extra random customers
        User::factory(10)->create();

        $this->command->info('✔ Users seeded.');
    }
}
