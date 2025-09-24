<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Admin user
        $admin = User::firstOrCreate(
            ['email' => 'admin@forest-conservation.com'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('admin123'),
                'employee_id' => 'ADM001',
                'department' => 'IT',
                'position' => 'System Administrator',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $admin->assignRole('Admin');

        // Create Researcher user
        $researcher = User::firstOrCreate(
            ['email' => 'researcher@forest-conservation.com'],
            [
                'name' => 'Forest Researcher',
                'password' => Hash::make('researcher123'),
                'employee_id' => 'RES001',
                'department' => 'Research',
                'position' => 'Senior Researcher',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $researcher->assignRole('Researcher');

        // Create Auditor user
        $auditor = User::firstOrCreate(
            ['email' => 'auditor@forest-conservation.com'],
            [
                'name' => 'System Auditor',
                'password' => Hash::make('auditor123'),
                'employee_id' => 'AUD001',
                'department' => 'Audit',
                'position' => 'Senior Auditor',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $auditor->assignRole('Auditor');

        $this->command->info('Default users created successfully!');
        $this->command->info('Admin: admin@forest-conservation.com / admin123');
        $this->command->info('Researcher: researcher@forest-conservation.com / researcher123');
        $this->command->info('Auditor: auditor@forest-conservation.com / auditor123');
    }
}
