<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';
    protected $description = 'Create a new admin user';

    public function handle()
    {
        $email = 'admin@luban.com';
        $password = 'Admin@123456';
        
        $admin = Admin::create([
            'name' => 'Admin',
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        $this->info('Admin created successfully!');
        $this->info('Email: ' . $email);
        $this->info('Password: ' . $password);
    }
} 