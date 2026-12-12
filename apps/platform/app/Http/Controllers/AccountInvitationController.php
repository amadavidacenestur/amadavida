<?php

namespace App\Http\Controllers;

use App\Concerns\PasswordValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\PatientIdentification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class AccountInvitationController extends Controller
{
    use PasswordValidationRules;

    public function show(Request $request, User $user): Response
    {
        $this->ensureUsable($request, $user);

        Inertia::encryptHistory();
        $response = Inertia::render('auth/ActivateAccount', [
            'activationUrl' => $request->fullUrl(),
            'identificationFields' => $user->role === UserRole::Applicant ? PatientIdentification::FIELDS : null,
            'identificationOptions' => PatientIdentification::OPTIONS,
            'identification' => $user->role === UserRole::Applicant ? PatientIdentification::values($user) : null,
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        $this->ensureUsable($request, $user);

        $patient = $user->role === UserRole::Applicant;
        $credentials = $request->validate([
            ...($patient ? PatientIdentification::rules($user) : []),
            'password' => $this->passwordRules(),
        ], [
            ...PatientIdentification::MESSAGES,
            'password.required' => 'Ingresa una contraseña.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
        ]);

        try {
            $attributes = [];
            if ($patient) {
                $identification = PatientIdentification::attributes($credentials['identification']);
                $attributes = array_intersect_key((new User)->forceFill($identification)->getAttributes(), $identification);
            }

            $updated = User::query()
                ->whereKey($user->getKey())
                ->where('email', $user->email)
                ->whereNull('email_verified_at')
                ->update($attributes + [
                    'password' => Hash::make($credentials['password']),
                    'email_verified_at' => now(),
                    'remember_token' => Str::random(60),
                ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['identification.identity_number' => 'Esta cédula ya está registrada.']);
        }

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
