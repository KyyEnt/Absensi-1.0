<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrNew(['email' => env('SUPERADMIN_EMAIL', 'superadmin@tappy.test')]);

        $user->forceFill([
            'name' => 'Super Admin',
            'password' => Hash::make(env('SUPERADMIN_PASSWORD', 'GantiSandiIni123!')),
            'role' => Role::SuperAdmin,
        ])->save();
    }
}