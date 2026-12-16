<?php

namespace App\Http\Controllers;

use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\PatientIdentification;
use App\Services\PatientNextAppointment;
use App\Services\StaffAccounts;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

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

    public function showClient(Request $request, User $user): HttpResponse
    {
        abort_unless($user->role === UserRole::Applicant, 404);
        Inertia::encryptHistory();

        $response = Inertia::render('AccountDetails', [
            'nextAppointment' => PatientNextAppointment::find($user->id),
            'account' => $this->present($user),
            'accountRole' => UserRole::Applicant->value,
            'identificationFields' => PatientIdentification::FIELDS,
            'identificationOptions' => PatientIdentification::OPTIONS,
            'identification' => PatientIdentification::values($user),
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function updateClientIdentification(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === UserRole::Applicant, 404);
        $data = $request->validate([
            ...PatientIdentification::rules($user),
            'name' => ['required', 'string', 'max:255'],
        ], [...PatientIdentification::MESSAGES, 'name.required' => 'Ingresa los nombres y apellidos.']);

        try {
            $identification = array_replace(PatientIdentification::values($user), $data['identification']);
            $user->forceFill(['name' => $data['name'], ...PatientIdentification::attributes($identification)])->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['identification.identity_number' => 'Esta cédula ya está registrada.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Identificación actualizada.']);

        return to_route('staff.showClient', $user);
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
            'sourceProfessional' => $this->sourceProfessional($request, $directory)?->only(['id', 'name']),
            'status' => $request->session()->get('staff_status'),
        ]);
    }

    public function store(Request $request, StaffAccounts $accounts): RedirectResponse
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
        $professional = $this->sourceProfessional($request, $directory);

        DB::transaction(function () use ($accounts, $details, $role, $professional): void {
            $account = $accounts->create($details['name'], $details['email'], $role);
            if ($professional !== null) {
                $account->forceFill(['assigned_professional_id' => $professional->id])->save();
            }
        });

        if ($professional !== null) {
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Perfil creado. Se envió una invitación para activarlo.']);

            return to_route('staff.showProfessional', $professional);
        }

        $destination = match ($directory) {
            UserRole::Applicant => 'staff.clients',
            UserRole::Professional => 'staff.professionals',
            default => 'staff.create',
        };

        return to_route($destination)->with('staff_status', 'Cuenta creada. Se envió una invitación para activarla.');
    }

    private function sourceProfessional(Request $request, ?UserRole $directory): ?User
    {
        if (! $request->query->has('professional_id')) {
            return null;
        }

        abort_unless($directory === UserRole::Applicant, 403);
        $id = $request->query('professional_id');
        abort_unless(is_string($id) && ctype_digit($id), 404);

        return User::query()->where('role', UserRole::Professional->value)->findOrFail($id);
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
            UserRole::Administrator => [UserRole::Assistant->value, UserRole::Professional->value],
            UserRole::Assistant => [UserRole::Professional->value, UserRole::Applicant->value],
            default => abort(403),
        };
    }
}
