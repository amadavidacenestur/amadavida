<?php

namespace App\Http\Controllers\Settings;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Services\PatientIdentification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): HttpResponse
    {
        $user = $request->user();
        $patient = $user->role === UserRole::Applicant;
        Inertia::encryptHistory();
        $response = Inertia::render('settings/Profile', [
            'identificationFields' => $patient ? PatientIdentification::FIELDS : null,
            'identificationOptions' => PatientIdentification::OPTIONS,
            'identification' => $patient ? PatientIdentification::values($user) : null,
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function updateIdentification(Request $request): HttpResponse
    {
        $user = $request->user();
        abort_unless($user->role === UserRole::Applicant, 403);
        $data = $request->validate(PatientIdentification::rules($user), PatientIdentification::MESSAGES);

        try {
            $identification = array_replace(PatientIdentification::values($user), $data['identification']);
            $user->forceFill(PatientIdentification::attributes($identification))->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['identification.identity_number' => 'Esta cédula ya está registrada.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Identificación actualizada.']);

        return to_route('profile.edit');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): HttpResponse
    {
        if ($request->boolean('validate_only')) {
            return response()->noContent();
        }

        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): HttpResponse
    {
        if ($request->boolean('validate_only')) {
            return response()->noContent();
        }

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
