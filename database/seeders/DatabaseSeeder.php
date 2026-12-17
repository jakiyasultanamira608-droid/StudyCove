<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Seeds only the administrator and the course categories.
 *
 * Sample instructors, students and courses live in DemoDataSeeder and are
 * loaded only on request: php artisan db:seed --class=DemoDataSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Administrator (email and password come from SEED_ADMIN_EMAIL / SEED_ADMIN_PASSWORD in .env)
        $adminPassword = config('app.seed_admin.password');

        if (blank($adminPassword)) {
            throw new RuntimeException('Set SEED_ADMIN_PASSWORD in your .env file before seeding.');
        }

        $admin = new User([
            'full_name' => 'System Admin',
            'email' => config('app.seed_admin.email'),
            'password' => $adminPassword, // hashed automatically by the model cast
            'role' => 'admin',
            'is_active' => true,
        ]);
        $admin->email_verified_at = now();
        $admin->save();

        // Course categories
        foreach (['Web Development', 'Data Science', 'Design', 'Business', 'Languages'] as $name) {
            Category::create([
                'name' => $name,
                'description' => $name.' courses',
            ]);
        }
    }
}
