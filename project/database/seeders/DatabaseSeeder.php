<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Admin;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Auto-create default super admin if admins table is empty
        if (Admin::count() === 0) {
            // Use DB::table to insert directly and avoid double-hashing from model cast
            DB::table('admins')->insert([
                'name' => 'Super Admin',
                'email' => 'admin@admin.com',
                'phone' => null,
                'password' => Hash::make('12345678'), // Explicitly hashed as requested
                'super_admin' => 1,
                'role_id' => 1000,
                'status' => 1,
                'created_by_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->command->info('Default super admin created successfully!');
            $this->command->info('Email: admin@admin.com');
            $this->command->info('Password: 12345678');
        } else {
            $this->command->info('Admins table already contains data. Skipping default admin creation.');
        }
    }
}
