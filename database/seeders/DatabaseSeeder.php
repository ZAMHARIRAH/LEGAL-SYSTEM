<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = env('LEGAL2U_ADMIN_EMAIL') ?: 'testmailsystem0@gmail.com';

        User::updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Legal Admin',
                'password' => Hash::make('Password123!'),
                'role' => 'admin',
                'department' => 'Legal Department',
                'phone' => null,
            ]
        );

        User::updateOrCreate(
            ['email' => 'ayamgorengsos93@gmail.com'],
            [
                'name' => 'Dummy Client Mail Test',
                'password' => Hash::make('Password123!'),
                'role' => 'client',
                'department' => 'Business Department',
                'phone' => null,
            ]
        );

        // Public holidays are managed by admin under Settings > Public Holidays.
    }
}
