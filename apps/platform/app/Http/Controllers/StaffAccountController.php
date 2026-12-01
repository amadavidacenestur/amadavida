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

    public function clients(Request $request): Response
    {
        return $this->directory($request, UserRole::Applicant);
    }

    public function professionals(Request $request): Response
    {
        return $this->directory($request, UserRole::Professional);
    }

    public function showClient(User $user): Response
    {
        return $this->show($user, UserRole::Applicant);
    }

    public function showProfessional(User $user): Response
    {
        return $this->show($user, UserRole::Professional);
    }

    private function show(User $user, UserRole $role): Response
    {
        abort_unless($user->role === $role, 404);

        Inertia::encryptHistory();

        return Inertia::render('AccountDetails', [
            'account' => $this->present($user),
            'accountRole' => $role->value,
        ]);
    }

    private function directory(Request $request, UserRole $role): Response
    {
        $accounts = User::query()->where('role', $role->value)
            ->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'email', 'email_verified_at'])
            ->map($this->present(...));

        return Inertia::render('AccountDirectory', [
            'accounts' => ['data' => $accounts->all()],
            'accountRole' => $role->value,
            'status' => $request->session()->get('staff_status'),
        ]);
    }

    /** @return array{id: int, name: string, email: string, active: bool} */
    private function present(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'active' => $user->hasVerifiedEmail(),
        ];
    }

    public function create(Request $request): Response
    {
        $directory = $this->directoryRole($request);

        return Inertia::render('StaffAccount', [
            'allowedRoles' => $directory === null ? $this->allowedRoles($request) : [$directory->value],
            'directoryRole' => $directory?->value,
            'status' => $request->session()->get('staff_status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $directory = $this->directoryRole($request);
        $details = $request->validate([
            ...$this->profileRules(),
            'role' => ['required', Rule::in($directory === null ? $this->allowedRoles($request) : [$directory->value])],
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

        $destination = match ($directory) {
            UserRole::Applicant => 'staff.clients',
            UserRole::Professional => 'staff.professionals',
            default => 'staff.create',
        };

        return to_route($destination)->with('staff_status', 'Cuenta creada. Se envió una invitación para activarla.');
    }

    private function directoryRole(Request $request): ?UserRole
    {
        if ($request->user()?->role !== UserRole::Assistant) {
            return null;
        }

        return match ($request->query('directory')) {
            UserRole::Applicant->value => UserRole::Applicant,
            UserRole::Professional->value => UserRole::Professional,
            default => null,
        };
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
