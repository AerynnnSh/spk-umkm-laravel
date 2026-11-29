<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * 2 akun demo. Hash bcrypt format $2y$ (PHP password_hash).
     * WAJIB $2y$: Laravel BcryptHasher menolak hash $2b$ saat login
     * ("This password does not use the Bcrypt algorithm") karena
     * PHP password_get_info() hanya mengenali $2y$ sebagai bcrypt.
     *
     * - admin@spk.local / admin123 (Admin)
     * - manager@spk.local / manager123 (Manager)
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@spk.local'],
            [
                'name' => 'Administrator',
                'password' => '$2y$12$pskipsmKgiwyNMM9monn1eLxgZhc7xrg2qJL/lqRpr88fdowr9bW2',
                'role' => 'admin',
                'email_verified_at' => now(),
                'remember_token' => null,
            ]
        );

        User::updateOrCreate(
            ['email' => 'manager@spk.local'],
            [
                'name' => 'Manager',
                'password' => '$2y$12$IU6ogNdvpadeg4JskC2UDe17FvUKrnmHjtpeRxQbPSXJnHb5b9bPi',
                'role' => 'manager',
                'email_verified_at' => now(),
                'remember_token' => null,
            ]
        );
    }
}
