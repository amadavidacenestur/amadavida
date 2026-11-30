<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class AdministratorSeeder extends Seeder
{
    public function run(): void
    {
        $email = 'soporte@amadavida.com';
        $existing = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($existing !== null) {
            if ($existing->role !== UserRole::Administrator) {
                throw new RuntimeException('The support email is already used by an account without the administrator role.');
            }

            return;
        }

        $user = new User([
            'name' => 'Soporte Amada Vida',
            'email' => $email,
            'password' => Str::random(64),
        ]);
        $user->role = UserRole::Administrator;
        $user->save();
    }
}
