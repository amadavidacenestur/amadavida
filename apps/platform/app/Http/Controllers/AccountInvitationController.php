<?php

namespace App\Http\Controllers;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AccountInvitationController extends Controller
{
    use PasswordValidationRules;

    public function show(Request $request, User $user): Response
    {
        $this->ensureUsable($request, $user);

        return Inertia::render('auth/ActivateAccount', [
            'activationUrl' => $request->fullUrl(),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        $this->ensureUsable($request, $user);

        $credentials = $request->validate([
            'password' => $this->passwordRules(),
        ], [
            'password.required' => 'Ingresa una contraseña.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
        ]);

        $updated = User::query()
            ->whereKey($user->getKey())
            ->where('email', $user->email)
            ->whereNull('email_verified_at')
            ->update([
                'password' => Hash::make($credentials['password']),
                'email_verified_at' => now(),
                'remember_token' => Str::random(60),
            ]);

        abort_unless($updated === 1, 403, 'La invitación ya no está disponible.');

        event(new Verified($user->refresh()));

        return to_route('login')->with('status', 'Tu cuenta está activada y tu correo fue confirmado. Ya puedes iniciar sesión.');
    }

    private function ensureUsable(Request $request, User $user): void
    {
        abort_unless(
            ! $user->hasVerifiedEmail()
                && hash_equals(hash('sha256', $user->email), $request->string('email_hash')->toString()),
            403,
            'La invitación ya no está disponible.',
        );
    }
}
