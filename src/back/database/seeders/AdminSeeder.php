<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        \App\Models\Admin::create([
            'name' => 'مدير النظام',
            'email' => 'admin@luban-elgazal.com',
            'password' => bcrypt('Admin@123456'),
            'phone' => '01234567890',
            'country' => 'مصر',
            'status' => 'active',
            'permission_id' => 1
        ]);
    }
}
