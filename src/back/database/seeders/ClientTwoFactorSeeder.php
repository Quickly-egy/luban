<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ClientTwoFactorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Create clients with Arabic names
        $clients = [
            [
                'first_name' => 'أحمد',
                'last_name' => 'محمد',
                'email' => 'ahmed@test.com',
                'phone' => '201234567890',
                'country' => 'مصر',
                'password' => Hash::make('password123'),
                'gender' => 'male',
                'is_active' => true,
                'two_factor_enabled' => false,
            ],
            [
                'first_name' => 'فاطمة',
                'last_name' => 'علي',
                'email' => 'fatima@test.com',
                'phone' => '201234567891',
                'country' => 'مصر',
                'password' => Hash::make('password123'),
                'gender' => 'female',
                'is_active' => true,
                'two_factor_enabled' => true, // Client with 2FA enabled
            ],
            [
                'first_name' => 'محمد',
                'last_name' => 'أحمد',
                'email' => 'mohamed@test.com',
                'phone' => '201234567892',
                'country' => 'السعودية',
                'password' => Hash::make('password123'),
                'gender' => 'male',
                'is_active' => true,
                'two_factor_enabled' => true, // Client with 2FA enabled
            ],
            [
                'first_name' => 'عائشة',
                'last_name' => 'حسن',
                'email' => 'aisha@test.com',
                'phone' => '201234567893',
                'country' => 'الإمارات',
                'password' => Hash::make('password123'),
                'gender' => 'female',
                'is_active' => true,
                'two_factor_enabled' => false,
            ],
            [
                'first_name' => 'يوسف',
                'last_name' => 'إبراهيم',
                'email' => 'youssef@test.com',
                'phone' => '201234567894',
                'country' => 'الكويت',
                'password' => Hash::make('password123'),
                'gender' => 'male',
                'is_active' => false, // Inactive client
                'two_factor_enabled' => false,
            ],
        ];

        foreach ($clients as $clientData) {
            Client::create($clientData);
        }

        $this->command->info('✅ تم إنشاء ' . count($clients) . ' عميل تجريبي بنجاح!');
        $this->command->info('📱 العملاء المفعل لهم المصادقة الثنائية: fatima@test.com, mohamed@test.com');
        $this->command->info('🔑 كلمة المرور لجميع العملاء: password123');
    }
}
