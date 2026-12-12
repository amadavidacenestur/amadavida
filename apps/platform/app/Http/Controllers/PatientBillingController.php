<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\PatientAccountBalance;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class PatientBillingController extends Controller
{
    public function own(Request $request): Response
    {
        $patient = $request->user();
        abort_unless($patient->role === UserRole::Applicant, 403);

        return $this->show($request, $patient, false);
    }

    public function forPatient(Request $request, User $patient): Response
    {
        abort_unless($request->user()->role === UserRole::Assistant, 403);
        abort_unless($patient->role === UserRole::Applicant, 404);

        return $this->show($request, $patient, true);
    }

    private function show(Request $request, User $patient, bool $internal): Response
    {
        Inertia::encryptHistory();
        $response = Inertia::render('PatientBilling', [
            'balance' => PatientAccountBalance::forPatient($patient->id),
            'patient' => $internal ? $patient->only(['id', 'name']) : null,
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
