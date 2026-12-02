<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminUserController extends Controller
{
    public function index(): Response
    {
        Inertia::encryptHistory();

        return Inertia::render('AdminUsers', [
            'users' => User::query()->withCount('passkeys')->orderBy('name')->get()->map($this->present(...)),
        ]);
    }

    public function show(User $user): Response
    {
        Inertia::encryptHistory();

        return Inertia::render('AdminUserDetails', [
            'account' => $this->present($user->loadCount('passkeys')),
            'canResetAuthentication' => $user->role !== UserRole::Administrator,
            'status' => session('status'),
        ]);
    }

    public function resetAuthentication(Request $request, User $user): RedirectResponse
    {
        $details = $request->validate([
            'method' => ['required', Rule::in(['two-factor', 'passkeys'])],
            'password' => ['required', 'current_password:web'],
        ], ['password.required' => 'Ingresa tu contraseña.', 'password.current_password' => 'La contraseña no es correcta.']);

        $changed = DB::transaction(function () use ($user, $details): bool {
            $account = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_if($account->role === UserRole::Administrator, 403);

            if ($details['method'] === 'passkeys') {
                return $account->passkeys()->delete() > 0;
            }

            if ($account->two_factor_secret === null && $account->two_factor_recovery_codes === null && $account->two_factor_confirmed_at === null) {
                return false;
            }

            $account->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();

            return true;
        });

        if ($changed) {
            Log::notice('Administrator reset account authentication', [
                'administrator_id' => $request->user()?->id,
                'account_id' => $user->id,
                'method' => $details['method'],
            ]);
        }

        return to_route('admin.users.show', $user)
            ->with('status', $changed ? 'Se restableció el método de acceso.' : 'El método de acceso ya estaba desactivado.');
    }

    /** @return array{id: int, name: string, email: string, role: string, active: bool, lastLoginAt: ?string, twoFactor: bool, passkeyCount: int} */
    private function present(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'active' => $user->hasVerifiedEmail(),
            'lastLoginAt' => $user->last_login_at?->toISOString(),
            'twoFactor' => $user->two_factor_secret !== null,
            'passkeyCount' => (int) $user->getAttribute('passkeys_count'),
        ];
    }
}
