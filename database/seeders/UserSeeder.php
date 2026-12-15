<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@kos.test'], [
            'name'     => 'Pemilik Kos',
            'password' => Hash::make('admin12345'),
            'role'     => Role::ADMIN,
        ]);

        User::updateOrCreate(['email' => 'budi@kos.test'], [
            'name'     => 'Budi',
            'password' => Hash::make('penghuni123'),
            'role'     => Role::PENGHUNI,
        ]);

        User::updateOrCreate(['email' => 'ani@kos.test'], [
            'name'     => 'Ani',
            'password' => Hash::make('penghuni123'),
            'role'     => Role::PENGHUNI,
        ]);
    }
}