<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\BrowseActivityCatalogRequest;
use App\Models\TherapeuticActivityTemplate;
use App\Models\User;
use App\Services\AssignTherapeuticActivities;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ActivityAssignmentController extends Controller
{
    public function catalog(BrowseActivityCatalogRequest $request): Response
    {
        $professional = $request->user();
        abort_unless($professional->role === UserRole::Professional, 403);
        $fromTemplate = $request->integer('from_template') ?: ($request->boolean('assign') ? $request->integer('template') : 0);
        $returnQuery = $request->validated();
        if ($fromTemplate > 0) {
            $returnQuery['template'] = $fromTemplate;
        }

        return $this->show($request, $professional, null, route('therapeuticActivityCatalog.index', $returnQuery));
    }

    public function patient(Request $request, User $patient): Response
    {
        $professional = $request->user();
        abort_unless($professional->role === UserRole::Professional, 403);
        abort_unless($patient->role === UserRole::Applicant && $patient->assigned_professional_id === $professional->id, 404);

        return $this->show($request, $professional, $patient, route('therapeuticActivities.patient', $patient));
    }

    private function show(Request $request, User $professional, ?User $patient, string $returnUrl): Response
    {
        $templateId = $request->integer('activity') ?: $request->integer('template');
        $selection = array_values(array_unique(array_map(
            intval(...),
            array_filter(array_slice($request->array('selection'), 0, 50), fn ($id) => is_scalar($id) && ctype_digit((string) $id)),
        )));
        Inertia::encryptHistory();
        $response = Inertia::render('ActivityAssignment', [
            'patient' => $patient?->only(['id', 'name']),
            'patients' => fn () => $patient === null ? User::query()->where('role', UserRole::Applicant->value)
                ->where('assigned_professional_id', $professional->id)->orderBy('name')->get(['id', 'name']) : [],
            'assignmentTemplateId' => $templateId ?: null,
            'initialMode' => $selection !== [] ? 'selection'
                : ($templateId > 0 || (! $request->boolean('batch') && $request->query('assign') !== 'batch') ? 'individual' : 'selection'),
            'initialSelection' => $selection,
            'returnUrl' => $returnUrl,
            'templates' => fn () => TherapeuticActivityTemplate::query()->visibleTo($professional)->current()->latest('id')->get()
                ->map(fn (TherapeuticActivityTemplate $template): array => [
                    'id' => $template->id,
                    'title' => $template->title,
                    'category' => $template->category,
                    'categorySlug' => $template->category_slug,
                    'instructions' => $template->instructions,
                    'frequency' => $template->clinical_profile['suggested_frequency'] ?? null,
                ]),
            'protocols' => fn () => AssignTherapeuticActivities::protocolOptions($professional, includeInstructions: true),
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
