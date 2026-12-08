<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // akun admin untuk login di Tahap 5 (data contoh)
        User::updateOrCreate(
            ['email' => 'admin@spk.test'],
            [
                'name'     => 'Administrator',
                'password' => Hash::make('admin12345'),
            ]
        );
    }
}
