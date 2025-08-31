<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ClientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Create test clients
        $clients = [
            [
                'first_name' => 'أحمد',
                'last_name' => 'محمد',
                'email' => 'ahmed@example.com',
                'phone' => '01234567890',
                'country' => 'مصر',
                'password' => Hash::make('password123'),
                'gender' => 'male',
                'is_active' => true,
            ],
            [
                'first_name' => 'سارة',
                'last_name' => 'أحمد',
                'email' => 'sara@example.com',
                'phone' => '01234567891',
                'country' => 'السعودية',
                'password' => Hash::make('password123'),
                'gender' => 'female',
                'is_active' => true,
            ],
            [
                'first_name' => 'محمد',
                'last_name' => 'علي',
                'email' => 'mohamed@example.com',
                'phone' => '01234567892',
                'country' => 'الإمارات',
                'password' => Hash::make('password123'),
                'gender' => 'male',
                'is_active' => false,
            ],
        ];

        foreach ($clients as $client) {
            Client::create($client);
        }
    }
}
