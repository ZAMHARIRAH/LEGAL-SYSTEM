<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@legal2u.test'],
            ['name' => 'Legal Admin', 'password' => Hash::make('password'), 'role' => 'admin', 'department' => 'Legal Department']
        );

        User::updateOrCreate(
            ['email' => 'client@legal2u.test'],
            ['name' => 'Demo Client', 'password' => Hash::make('password'), 'role' => 'client', 'department' => 'Business Department']
        );

        // Public holidays are managed by admin under Settings > Public Holidays.

    }
}
