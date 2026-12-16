<?php

use App\Enums\UserRole;
use App\Models\ActivityBatch;
use App\Models\TherapeuticActivity;
use App\Models\TherapeuticActivityTemplate;
use App\Models\User;
use App\Notifications\TherapeuticActivityAssigned;
use Carbon\CarbonImmutable;
use Database\Seeders\ClinicalActivityCatalogSeeder;
use Database\Seeders\DefaultActivityCatalogSeeder;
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

test('a professional can prepare a private catalog activity and later assign its original material', function () {
    Storage::fake('local');
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $outsider = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $catalog = route('therapeuticActivityCatalog.index');

    $this->actingAs($assistant)->get($catalog)->assertForbidden();
    $this->actingAs($patient)->get($catalog)->assertForbidden();
    $this->actingAs($professional)->post(route('therapeuticActivityCatalog.store'), [
        'title' => 'Actividad ficticia de catálogo',
        'instructions' => 'Lee el material antes de la próxima cita ficticia.',
        'attachments' => [UploadedFile::fake()->create('guia.pdf', 2, 'application/pdf')],
    ])->assertRedirect($catalog);
    $this->assertDatabaseCount('therapeutic_activities', 0);
    $template = TherapeuticActivityTemplate::query()->sole();
    $file = $template->files()->sole();
    $detail = route('therapeuticActivityCatalog.index', ['template' => $template->id]);
    $download = route('therapeuticActivityCatalog.download', [$template, $file]);

    $this->get($detail)->assertHeader('Cache-Control', 'no-store, private')->assertInertia(fn (Assert $page) => $page
        ->where('templates.0.fileCount', 1)
        ->where('selected.attachments.0.name', 'guia.pdf')
        ->where('patients.0.id', $patient->id));
    $this->get($download)->assertDownload('guia.pdf');
    $this->actingAs($outsider)->get($detail)->assertNotFound();
    $this->get($download)->assertNotFound();
    $this->get($catalog)->assertInertia(fn (Assert $page) => $page->has('templates', 0));

    $this->actingAs($professional)
        ->get(route('therapeuticActivities.patient', ['patient' => $patient, 'template' => $template->id]))
        ->assertInertia(fn (Assert $page) => $page->where('assignmentTemplateId', $template->id));
    $this->post(route('therapeuticActivities.store', $patient), ['template_id' => $template->id])->assertRedirect();

    $activity = TherapeuticActivity::query()->sole();
    $copy = $activity->files()->sole();
    expect($copy->path)->toBe($file->path)
        ->and(Storage::disk('local')->allFiles('therapeutic-activities'))->toBe([$file->path]);
    $this->actingAs($patient)->get(route('therapeuticActivities.download', [$activity, $copy]))->assertDownload('guia.pdf');
    $this->get($download)->assertForbidden();
});

test('a professional can assign a selection or a category without including another professional’s activities', function () {
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $outsider = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $templates = TherapeuticActivityTemplate::query();
    $details = ['professional_id' => $professional->id, 'instructions' => 'Material ficticio', 'category' => 'Bienestar'];
    $first = $templates->create($details + ['title' => 'Primera actividad ficticia']);
    $second = $templates->create($details + ['title' => 'Segunda actividad ficticia']);
    $third = $templates->create(array_replace($details, ['title' => 'Otra actividad ficticia', 'category' => null]));
    $foreign = $templates->create(array_replace($details, ['title' => 'Actividad privada ajena', 'professional_id' => $outsider->id]));
    $file = $first->files()->create(['name' => 'guia.pdf', 'path' => 'therapeutic-activities/guia.pdf', 'kind' => 'material']);
    $batch = route('therapeuticActivities.storeBatch', $patient);

    $this->actingAs($professional)
        ->get(route('therapeuticActivityCatalog.index', ['batch' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('ActivityAssignment')->where('initialSelection', [])
            ->has('templates', 3)
            ->has('patients', 1)
            ->where('patients.0.id', $patient->id));
    $this->get(route('therapeuticActivityCatalog.index', ['template' => $first->id, 'assign' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('ActivityAssignment')
            ->where('assignmentTemplateId', $first->id));
    $this->actingAs($professional)->postJson($batch, ['template_ids' => [$first->id, $foreign->id]])
        ->assertUnprocessable()->assertJsonValidationErrors('template_ids');
    $this->assertDatabaseCount('therapeutic_activities', 0);
    $this->patch(route('therapeuticActivityCatalog.updateCategory', $third), ['category' => 'Hábitos'])->assertRedirect();
    $updatedThird = TherapeuticActivityTemplate::query()->where('revision_root_id', $third->id)->sole();
    expect($third->refresh()->category)->toBeNull()
        ->and($updatedThird->category)->toBe('Hábitos');

    $dueOn = now('America/Guayaquil')->addDay()->toDateString();
    $this->post($batch, ['category' => 'Bienestar', 'due_on' => $dueOn])
        ->assertRedirect(route('therapeuticActivities.patient', $patient));
    $firstAssignment = TherapeuticActivity::query()->oldest('id')->firstOrFail();
    expect($firstAssignment->files()->sole()->path)->toBe($file->path)
        ->and($firstAssignment->due_on?->toDateString())->toBe($dueOn);
    $this->assertDatabaseCount('therapeutic_activities', 2);
    expect($patient->notifications()->where('type', TherapeuticActivityAssigned::TYPE)->sole()->data['count'])->toBe(2);

    $this->post($batch, ['template_ids' => [$second->id, $updatedThird->id]])->assertRedirect();
    $this->get(route('clinicalRecords.show', $patient))->assertInertia(fn (Assert $page) => $page
        ->where('assignedActivityCount', 4));
});

test('editing catalog content creates a revision and preserves assigned activities and original files', function () {
    Storage::fake('local');
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $this->actingAs($professional)->post(route('therapeuticActivityCatalog.store'), [
        'title' => 'Actividad original ficticia',
        'instructions' => 'Instrucciones originales.',
        'attachments' => [UploadedFile::fake()->create('original.pdf', 2, 'application/pdf')],
    ])->assertRedirect();
    $original = TherapeuticActivityTemplate::query()->sole();
    $originalFile = $original->files()->sole();
    $assign = route('therapeuticActivities.store', $patient);
    $this->post($assign, ['template_id' => $original->id])->assertRedirect();
    $activity = TherapeuticActivity::query()->sole();

    $edit = route('therapeuticActivityCatalog.update', $original);
    $this->post($edit, [
        '_method' => 'PATCH',
        'title' => 'Actividad revisada ficticia',
        'instructions' => 'Instrucciones nuevas.',
        'attachments' => [UploadedFile::fake()->create('nuevo.pdf', 2, 'application/pdf')],
    ])->assertRedirect();

    $current = TherapeuticActivityTemplate::query()->current()->sole();
    expect($current->version)->toBe(2)
        ->and($current->revision_root_id)->toBe($original->id)
        ->and($current->files()->sole()->name)->toBe('nuevo.pdf')
        ->and($activity->refresh()->instructions)->toBe('Instrucciones originales.')
        ->and($activity->template_id)->toBe($original->id)
        ->and($activity->files()->sole()->path)->toBe($originalFile->path);
    Storage::disk('local')->assertExists($originalFile->path);

    $this->patchJson($edit, ['title' => 'Versión desde pestaña anterior', 'instructions' => 'Texto ficticio.'])
        ->assertUnprocessable()->assertJsonValidationErrors('version');
    $this->postJson($assign, ['template_id' => $original->id])->assertNotFound();
    $this->post($assign, ['template_id' => $current->id])->assertRedirect();
    $this->get(route('therapeuticActivityCatalog.index', ['template' => $original->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('selected.current', false)
            ->where('versions.0.id', $current->id)
            ->where('versions.1.id', $original->id)
            ->has('templates', 1));
});

test('the seeded catalog is shared and versioned by administrators and patients receive only their instructions', function () {
    $this->seed(ClinicalActivityCatalogSeeder::class);
    $this->seed(ClinicalActivityCatalogSeeder::class);
    $this->assertDatabaseCount('therapeutic_activity_templates', 18);

    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $catalog = route('therapeuticActivityCatalog.index');
    $original = TherapeuticActivityTemplate::query()->where('code', 'ACT-PSI-001')->sole();
    $payload = $original->clinicalSchema();
    $payload['title'] = 'Entrenamiento en respiración diafragmática para regulación del ritmo respiratorio';
    $payload['patient_instructions'] = ['Ensaya una respiración cómoda durante un momento.'];
    $edit = route('therapeuticActivityCatalog.update', $original);
    $assign = route('therapeuticActivities.store', $patient);

    $this->actingAs($professional)->get($catalog)->assertInertia(fn (Assert $page) => $page
        ->has('templates', 18)->where('templates.0.scope', 'system')->where('templates.0.editable', false));
    $this->postJson(route('therapeuticActivityCatalog.store'), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('scope');
    $this->patchJson($edit, $payload)->assertNotFound();
    $this->post($assign, ['template_id' => $original->id])->assertRedirect();

    $this->actingAs($administrator)->patch($edit, $payload)->assertRedirect();
    $current = TherapeuticActivityTemplate::query()->current()->where('code', 'ACT-PSI-001')->sole();
    expect($current->version)->toBe(2)->and($current->professional_id)->toBeNull();
    $this->seed(ClinicalActivityCatalogSeeder::class);
    $this->assertDatabaseCount('therapeutic_activity_templates', 19);

    $assignment = TherapeuticActivity::query()->sole();
    $this->actingAs($patient)->get(route('therapeuticActivities.own', ['activity' => $assignment->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('activities.0.title', $original->title)
            ->where('activities.0.templateVersion', 1)
            ->missing('activities.0.clinical'));
    expect($assignment->instructions)->toContain('Siéntate con apoyo')
        ->not->toContain('Modelar una respiración');
});

test('a professional can create a structured private activity only with catalog taxonomy values', function () {
    $this->seed(ClinicalActivityCatalogSeeder::class);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $other = User::factory()->create(['role' => UserRole::Professional]);
    $system = TherapeuticActivityTemplate::query()->where('code', 'ACT-PSI-001')->sole();
    $payload = $system->clinicalSchema();
    unset($payload['code']);
    $payload['scope'] = 'custom';
    $route = route('therapeuticActivityCatalog.store');

    $this->actingAs($professional)->postJson($route, array_replace($payload, [
        'category_slug' => 'categoria-inventada',
        'age_groups' => ['animales'],
        'difficulty_level' => 4,
    ]))->assertUnprocessable()->assertJsonValidationErrors(['category_slug', 'age_groups.0', 'difficulty_level']);
    $this->post($route, $payload)->assertRedirect();
    $custom = TherapeuticActivityTemplate::query()->where('scope', 'custom')->sole();
    expect($custom->professional_id)->toBe($professional->id)
        ->and($custom->code)->toStartWith('ACT-PSI-');

    $this->actingAs($other)->get(route('therapeuticActivityCatalog.index', ['template' => $custom->id]))->assertNotFound();
});

test('a professional assigns only the selected current activities in a category', function () {
    $this->seed(DefaultActivityCatalogSeeder::class);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $selected = TherapeuticActivityTemplate::query()->where('code', 'ACT-PSI-001')->sole();
    $outside = TherapeuticActivityTemplate::query()->where('code', 'ACT-PSI-005')->sole();
    $url = route('therapeuticActivities.storeBatch', $patient);
    $payload = ['mode' => 'category', 'category' => 'regulacion_emocional', 'template_ids' => [$selected->id]];

    $this->actingAs($professional)->postJson($url, [...$payload, 'template_ids' => [$selected->id, $outside->id]])
        ->assertUnprocessable()->assertJsonValidationErrors('template_ids');
    $this->assertDatabaseCount('therapeutic_activities', 0);
    $this->postJson($url, $payload)->assertRedirect(route('therapeuticActivities.patient', $patient));

    expect(TherapeuticActivity::query()->sole()->template_id)->toBe($selected->id);
});

test('a protocol assigns its pinned versions in order and activates progress by week', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-14 09:00:00', 'America/Guayaquil'));
    $this->seed(DefaultActivityCatalogSeeder::class);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $batch = ActivityBatch::query()->where('code', 'LOT-PSI-001')->sole();
    $url = route('therapeuticActivities.storeBatch', $patient);
    $payload = ['mode' => 'protocol', 'batch_id' => $batch->id, 'starts_on' => '2026-12-14'];

    $this->actingAs($professional)->postJson($url, [...$payload, 'starts_on' => null])
        ->assertUnprocessable()->assertJsonValidationErrors('starts_on');
    $this->post($url, $payload)->assertRedirect(route('therapeuticActivities.patient', $patient));
    $assigned = TherapeuticActivity::query()->orderBy('id')->get();

    expect($assigned->pluck('template_id')->all())->toBe($batch->items->pluck('template_id')->all())
        ->and($assigned->pluck('starts_on')->map->toDateString()->all())
        ->toBe(['2026-12-14', '2026-12-21', '2026-12-28', '2027-01-04'])
        ->and($assigned[0]->due_on?->toDateString())->toBe('2026-12-20');
    expect($patient->notifications()->where('type', TherapeuticActivityAssigned::TYPE)->count())->toBe(1);

    $update = route('therapeuticActivities.update', $assigned[1]);
    $this->actingAs($patient)->patchJson($update, ['completed' => true])
        ->assertUnprocessable()->assertJsonValidationErrors('progress_note');
    $this->travel(7)->days();
    $this->patch($update, ['completed' => true])->assertRedirect();
});

test('individual activity scheduling validates the dates and exposes the assigned frequency and instructions to the patient', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-14 09:00:00', 'America/Guayaquil'));
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $payload = [
        'title' => 'Ensayo de planificación para organizar una tarea',
        'instructions' => 'Selecciona una tarea sencilla.',
        'starts_on' => '2026-12-15',
        'due_on' => '2026-12-17',
        'frequency' => 'Dos veces',
        'assignment_notes' => 'Usa una tarea que conozcas.',
    ];
    $url = route('therapeuticActivities.store', $patient);

    $this->actingAs($professional)->postJson($url, [...$payload, 'due_on' => '2026-12-14'])
        ->assertUnprocessable()->assertJsonValidationErrors('due_on');
    $this->post($url, $payload)->assertRedirect(route('therapeuticActivities.patient', $patient));
    $this->actingAs($patient)->get(route('therapeuticActivities.own'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('activities.0.startsOn', '2026-12-15')
            ->where('activities.0.frequency', 'Dos veces')
            ->where('activities.0.assignmentNotes', 'Usa una tarea que conozcas.')
            ->where('activities.0.canReport', false));
});

test('a protocol containing a private activity is hidden and cannot create partial assignments', function () {
    $this->seed(DefaultActivityCatalogSeeder::class);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $another = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $private = TherapeuticActivityTemplate::query()->create([
        'professional_id' => $another->id,
        'title' => 'Actividad privada',
        'instructions' => 'Instrucciones privadas',
    ]);
    $batch = ActivityBatch::query()->where('code', 'LOT-PSI-001')->sole();
    $batch->items()->where('order', 2)->update(['template_id' => $private->id]);

    $this->actingAs($professional)->get(route('therapeuticActivities.patient', $patient))
        ->assertInertia(fn (Assert $page) => $page
            ->has('protocols', 1)->where('protocols.0.name', 'Protocolo inicial de organización de tareas cotidianas'));
    $this->postJson(route('therapeuticActivities.storeBatch', $patient), [
        'mode' => 'protocol',
        'batch_id' => $batch->id,
        'starts_on' => CarbonImmutable::now('America/Guayaquil')->toDateString(),
    ])->assertUnprocessable()->assertJsonValidationErrors('batch_id');
    $this->assertDatabaseCount('therapeutic_activities', 0);
});

test('catalog pages use encrypted search, combined facets and server-side sorting', function () {
    $this->seed(DefaultActivityCatalogSeeder::class);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $url = route('therapeuticActivityCatalog.index');

    $this->actingAs($professional)->get($url.'?per_page=10&page=2&sort=title&direction=asc')
        ->assertInertia(fn (Assert $page) => $page->has('templates', 8)
            ->where('pagination.page', 2)->where('pagination.total', 18));
    $this->get($url.'?q=respiracion&area[]=psicologia&difficulty[]=1&difficulty[]=2')
        ->assertInertia(fn (Assert $page) => $page->has('templates', 1)
            ->where('templates.0.code', 'ACT-PSI-001')
            ->missing('templates.0.clinical')
            ->where('facets.area.psicologia', 1)
            ->where('facets.category.regulacion_emocional', 1));
    $this->get($url.'?area[]=psicologia&category[]=rehabilitacion_neuropsicologica')
        ->assertInertia(fn (Assert $page) => $page->has('templates', 0)
            ->where('facets.area.psicorehabilitacion', 4)
            ->where('facets.category.regulacion_emocional', 3));
});

test('a professional can duplicate a standard activity and archive only their copy without losing assigned instructions', function () {
    $this->seed(DefaultActivityCatalogSeeder::class);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $other = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $source = TherapeuticActivityTemplate::query()->where('code', 'ACT-PSI-001')->sole();

    $this->actingAs($professional)->getJson(route('therapeuticActivityCatalog.preview', $source))
        ->assertOk()->assertJsonStructure(['objective', 'clinicalInstructions', 'patientInstructions', 'contraindications']);
    $this->deleteJson(route('therapeuticActivityCatalog.destroy', $source))->assertNotFound();
    $this->post(route('therapeuticActivityCatalog.duplicate', $source))->assertRedirect();

    $copy = TherapeuticActivityTemplate::query()->where('professional_id', $professional->id)->sole();
    expect($copy->scope)->toBe('custom')->and($copy->title)->toBe($source->title)
        ->and($copy->code)->not->toBe($source->code);
    $this->actingAs($other)->getJson(route('therapeuticActivityCatalog.preview', $copy))->assertNotFound();
    $this->postJson(route('therapeuticActivityCatalog.duplicate', $copy))->assertNotFound();
    $this->actingAs($professional)->post(route('therapeuticActivities.store', $patient), ['template_id' => $copy->id])->assertRedirect();
    $this->delete(route('therapeuticActivityCatalog.destroy', $copy))->assertRedirect();
    expect(TherapeuticActivityTemplate::query()->current()->whereKey($copy->id)->exists())->toBeFalse()
        ->and(TherapeuticActivity::query()->sole()->instructions)->toBe($source->instructions);
});

test('a protocol saved from a selection is reusable only by its professional owner', function () {
    $this->seed(DefaultActivityCatalogSeeder::class);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $other = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $otherPatient = User::factory()->create(['assigned_professional_id' => $other->id]);
    $private = TherapeuticActivityTemplate::query()->create([
        'professional_id' => $professional->id, 'title' => 'Ensayo privado',
        'instructions' => 'Sigue los pasos del ensayo.',
    ]);
    $payload = [
        'name' => 'Práctica de prueba', 'description' => 'Descripción del protocolo',
        'area' => 'psicologia', 'category' => 'regulacion_emocional',
        'items' => [['template_id' => $private->id, 'suggested_week' => 2]],
    ];
    $store = route('therapeuticActivityCatalog.storeProtocol');
    $this->actingAs($other)->postJson($store, $payload)->assertUnprocessable()->assertJsonValidationErrors('items');
    $this->actingAs($professional)->post($store, $payload)->assertRedirect();
    $batch = ActivityBatch::query()->where('professional_id', $professional->id)->sole();
    expect($batch->items()->sole()->suggested_week)->toBe(2);

    $assignment = ['mode' => 'protocol', 'batch_id' => $batch->id, 'starts_on' => CarbonImmutable::now('America/Guayaquil')->toDateString()];
    $this->actingAs($other)->get(route('therapeuticActivities.patient', $otherPatient))
        ->assertInertia(fn (Assert $page) => $page->has('protocols', 2));
    $this->postJson(route('therapeuticActivities.storeBatch', $otherPatient), $assignment)
        ->assertUnprocessable()->assertJsonValidationErrors('batch_id');
    $this->actingAs($professional)->get(route('therapeuticActivities.patient', $patient))
        ->assertInertia(fn (Assert $page) => $page->has('protocols', 3));
    $this->post(route('therapeuticActivities.storeBatch', $patient), $assignment)->assertRedirect();
    expect(TherapeuticActivity::query()->sole()->template_id)->toBe($private->id);
});

test('a batch assignment applies common values and keeps each activity customization private to the patient', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-14 09:00:00', 'America/Guayaquil'));
    $this->seed(DefaultActivityCatalogSeeder::class);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $otherPatient = User::factory()->create();
    $first = TherapeuticActivityTemplate::query()->where('code', 'ACT-PSI-001')->sole();
    $second = TherapeuticActivityTemplate::query()->where('code', 'ACT-PSI-002')->sole();
    $outside = TherapeuticActivityTemplate::query()->where('code', 'ACT-PSI-003')->sole();
    $page = route('therapeuticActivities.assign', ['patient' => $patient, 'selection' => [$first->id, $second->id]]);
    $store = route('therapeuticActivities.storeBatch', $patient);
    $payload = [
        'template_ids' => [$first->id, $second->id],
        'starts_on' => '2026-12-14',
        'due_on' => '2026-12-18',
        'frequency' => 'Una vez',
        'assignment_notes' => 'Busca un momento tranquilo.',
    ];
    $this->actingAs($professional)->get($page)->assertInertia(fn (Assert $page) => $page
        ->component('ActivityAssignment')
        ->where('returnUrl', route('therapeuticActivities.patient', $patient))
        ->where('initialSelection', [$first->id, $second->id]));
    $this->get(route('therapeuticActivities.assign', $otherPatient))->assertNotFound();
    $this->postJson($store, [...$payload, 'overrides' => [['id' => $outside->id, 'frequency' => 'Diaria']]])
        ->assertUnprocessable()->assertJsonValidationErrors('overrides');
    $this->postJson($store, [...$payload, 'overrides' => [['id' => $second->id, 'starts_on' => '2026-12-19']]])
        ->assertUnprocessable()->assertJsonValidationErrors('overrides.0.due_on');
    $this->assertDatabaseCount('therapeutic_activities', 0);

    $this->post($store, [...$payload, 'overrides' => [[
        'id' => $second->id, 'starts_on' => '2026-12-16', 'due_on' => '2026-12-20',
        'frequency' => 'Dos veces', 'assignment_notes' => 'Practica después del desayuno.',
    ]]])->assertRedirect(route('therapeuticActivities.patient', $patient));

    $assignments = TherapeuticActivity::query()->get()->keyBy('template_id');
    expect($assignments[$first->id]->frequency)->toBe('Una vez')
        ->and($assignments[$first->id]->assignment_notes)->toBe('Busca un momento tranquilo.')
        ->and($assignments[$second->id]->frequency)->toBe('Dos veces')
        ->and($assignments[$second->id]->starts_on?->toDateString())->toBe('2026-12-16')
        ->and($assignments[$second->id]->due_on?->toDateString())->toBe('2026-12-20')
        ->and($assignments[$second->id]->assignment_notes)->toBe("Busca un momento tranquilo.\n\nPractica después del desayuno.");
    $this->actingAs($patient)->get(route('therapeuticActivities.own', ['activity' => $assignments[$second->id]->id]))
        ->assertInertia(fn (Assert $page) => $page->where('activities.0.code', $second->code)
            ->where('activities.0.frequency', 'Dos veces')->missing('activities.0.clinical'));
});

test('a protocol activity can change its start without changing the rest of the sequence', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-14 09:00:00', 'America/Guayaquil'));
    $this->seed(DefaultActivityCatalogSeeder::class);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $batch = ActivityBatch::query()->where('code', 'LOT-PSI-001')->sole();
    $item = $batch->items()->where('order', 2)->sole();

    $this->actingAs($professional)->post(route('therapeuticActivities.storeBatch', $patient), [
        'mode' => 'protocol', 'batch_id' => $batch->id, 'starts_on' => '2026-12-14',
        'overrides' => [['id' => $item->id, 'starts_on' => '2026-12-23']],
    ])->assertRedirect();
    $assignments = TherapeuticActivity::query()->orderBy('id')->get();
    expect($assignments[1]->activity_batch_item_id)->toBe($item->id)
        ->and($assignments[1]->starts_on?->toDateString())->toBe('2026-12-23')
        ->and($assignments[1]->due_on?->toDateString())->toBe('2026-12-29')
        ->and($assignments[2]->starts_on?->toDateString())->toBe('2026-12-28');
});
