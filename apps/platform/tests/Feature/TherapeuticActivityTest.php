<?php

use App\Enums\UserRole;
use App\Models\TherapeuticActivity;
use App\Models\TherapeuticActivityTemplate;
use App\Models\User;
use App\Notifications\TherapeuticActivityAssigned;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('the assigned professional assigns a private activity and the patient records progress and completion', function () {
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $otherProfessional = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $otherPatient = User::factory()->create();
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $data = ['title' => 'Actividad ficticia', 'instructions' => 'Instrucciones ficticias reservadas'];

    $this->actingAs($assistant)->postJson(route('therapeuticActivities.store', $patient), $data)->assertForbidden();
    $this->actingAs($otherProfessional)->postJson(route('therapeuticActivities.store', $patient), $data)->assertNotFound();
    $this->actingAs($professional)->post(route('therapeuticActivities.store', $patient), $data)
        ->assertRedirect(route('therapeuticActivities.patient', $patient));

    $activity = TherapeuticActivity::query()->sole();
    expect(DB::table('therapeutic_activities')->value('instructions'))->not->toContain($data['instructions']);
    $notice = $patient->notifications()->where('type', TherapeuticActivityAssigned::TYPE)->sole();
    $update = route('therapeuticActivities.update', $activity);
    $review = route('therapeuticActivities.review', [$patient, $activity]);
    $this->patchJson($review)->assertNotFound();
    $this->actingAs($otherPatient)->patchJson($update, ['progress_note' => 'Otro avance', 'completed' => true])->assertNotFound();
    $this->get(route('therapeuticActivities.own'))->assertInertia(fn (Assert $page) => $page->has('activities', 0));

    $this->actingAs($patient)->patch(route('notifications.open', $notice->id))->assertRedirect(route('therapeuticActivities.own'));
    $this->get(route('therapeuticActivities.own'))->assertHeader('Cache-Control', 'no-store, private')
        ->assertInertia(fn (Assert $page) => $page->where('activities.0.id', $activity->id)->where('activities.0.instructions', $data['instructions']));
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->has('clientDashboard.pendingActivities', 1)
        ->where('clientDashboard.pendingActivities.0.id', $activity->id)
        ->missing('clientDashboard.pendingActivities.0.instructions'));
    $this->patch($update, ['progress_note' => 'Avance ficticio', 'completed' => false])->assertRedirect();
    $this->patch($update, ['progress_note' => 'Actividad terminada', 'completed' => true])->assertRedirect();
    $this->patchJson($update, ['progress_note' => 'Cambio posterior', 'completed' => false])
        ->assertUnprocessable()->assertJsonValidationErrors('progress_note');

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->has('clientDashboard.pendingActivities', 0));

    $this->actingAs($professional)->get(route('therapeuticActivities.patient', $patient))
        ->assertInertia(fn (Assert $page) => $page
            ->where('activities.0.progress', 'Actividad terminada')
            ->whereType('activities.0.assignedOn', 'string')
            ->whereType('activities.0.completedOn', 'string')
            ->where('activities.0.reviewedOn', null));

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('professionalDashboard.completedActivities.0.patientId', $patient->id)
        ->where('professionalDashboard.completedActivities.0.pending', 1));
    $this->actingAs($otherProfessional)->patchJson($review)->assertNotFound();
    $this->actingAs($patient)->patchJson($review)->assertForbidden();
    $this->actingAs($professional)->patch($review)->assertRedirect();
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('professionalDashboard.completedActivities.0.completed', 1)
        ->where('professionalDashboard.completedActivities.0.pending', 0));
    expect($activity->refresh()->reviewed_at)->not->toBeNull();
});

test('private templates reuse their material without sharing another patient’s progress or files', function () {
    Storage::fake('local');
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $outsider = User::factory()->create(['role' => UserRole::Professional]);
    $first = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $second = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $other = User::factory()->create(['assigned_professional_id' => $outsider->id]);

    $this->actingAs($professional)->post(route('therapeuticActivities.store', $first), [
        'template_id' => '',
        'title' => 'Material ficticio reutilizable',
        'instructions' => 'Instrucciones ficticias',
        'save_template' => true,
        'attachments' => [UploadedFile::fake()->create('material.pdf', 2, 'application/pdf')],
    ])->assertRedirect();
    $this->postJson(route('therapeuticActivities.store', $first), ['template_id' => ''])
        ->assertUnprocessable()->assertJsonValidationErrors(['title', 'instructions']);
    $template = TherapeuticActivityTemplate::query()->sole();
    $original = TherapeuticActivity::query()->where('patient_id', $first->id)->sole();
    $material = $original->files()->sole();

    $this->actingAs($first)->post(route('therapeuticActivities.update', $original), [
        '_method' => 'PATCH',
        'completed' => false,
        'progress_note' => 'Comentario del primer paciente',
        'attachments' => [UploadedFile::fake()->create('avance.pdf', 1, 'application/pdf')],
    ])->assertRedirect();

    $this->actingAs($professional)->post(route('therapeuticActivities.store', $second), ['template_id' => $template->id])->assertRedirect();
    $copy = TherapeuticActivity::query()->where('patient_id', $second->id)->sole();
    $copyMaterial = $copy->files()->sole();
    expect($copy->title)->toBe($original->title)->and($copy->progress)->toBeNull()
        ->and($copyMaterial->path)->toBe($material->path);

    $this->actingAs($second)->get(route('therapeuticActivities.own'))
        ->assertInertia(fn (Assert $page) => $page->where('activities.0.attachments.0.name', 'material.pdf'));
    $this->actingAs($second)->get(route('therapeuticActivities.download', [$copy, $copyMaterial]))
        ->assertDownload('material.pdf');
    $this->get(route('therapeuticActivities.download', [$copy, $material]))->assertNotFound();
    $this->get(route('therapeuticActivities.download', [$original, $material]))->assertNotFound();
    $this->actingAs($outsider)->postJson(route('therapeuticActivities.store', $other), ['template_id' => $template->id])->assertNotFound();
});
