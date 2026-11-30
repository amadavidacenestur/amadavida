<?php

namespace App\Http\Controllers;

use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\AccountInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StaffAccountController extends Controller
{
    use ProfileValidationRules;

    public function create(Request $request): Response
    {
        return Inertia::render('StaffAccount', [
            'allowedRoles' => $this->allowedRoles($request),
            'status' => $request->session()->get('staff_status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $details = $request->validate([
            ...$this->profileRules(),
            'role' => ['required', Rule::in($this->allowedRoles($request))],
        ], [
            'name.required' => 'Ingresa el nombre completo.',
            'name.max' => 'El nombre no puede superar los 255 caracteres.',
            'email.required' => 'Ingresa el correo electrónico.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.max' => 'El correo no puede superar los 255 caracteres.',
            'email.unique' => 'Ya existe una cuenta con ese correo.',
            'role.required' => 'Selecciona el tipo de cuenta.',
            'role.in' => 'Tu perfil no permite crear ese tipo de cuenta.',
        ]);

        $role = UserRole::from($details['role']);

        DB::transaction(function () use ($details, $role): void {
            $user = new User(['name' => $details['name'], 'email' => $details['email']]);
            $user->role = $role;
            $user->password = Str::random(64);
            $user->save();

            $user->notify(new AccountInvitation);
        });

        return to_route('staff.create')->with('staff_status', 'Cuenta creada. Se envió una invitación para activarla.');
    }

    /** @return list<string> */
    private function allowedRoles(Request $request): array
    {
        return match ($request->user()?->role) {
            UserRole::Administrator => [UserRole::Assistant->value],
            UserRole::Assistant => [UserRole::Professional->value, UserRole::Applicant->value],
            default => abort(403),
        };
    }
}
