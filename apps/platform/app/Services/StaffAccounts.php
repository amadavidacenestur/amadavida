<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\AccountInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StaffAccounts
{
    public function create(string $name, string $email, UserRole $role): User
    {
        $user = new User(['name' => $name, 'email' => $email]);
        $user->role = $role;
        $user->password = Str::random(64);
        $user->save();

        DB::afterCommit(fn () => $user->notify(new AccountInvitation));

        return $user;
    }
}
