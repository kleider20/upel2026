<?php

namespace App\Http\Controllers;

use App\Enums\AdmissionDocumentStatus;
use App\Enums\AdmissionDocumentType;
use App\Enums\AdmissionStatus;
use App\Enums\Permission;
use App\Enums\Role;
use App\Events\StudentPortalRealtimeUpdated;
use App\Http\Requests\ReviewAdmissionDocumentRequest;
use App\Http\Requests\UpdateAdmissionRequest;
use App\Http\Requests\UpdateAdmissionStatusRequest;
use App\Mail\AdmissionStatusChanged;
use App\Models\AcademicPeriod;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\Career;
use App\Models\CareerOffering;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\AdminBadgeService;
use App\Services\AdmissionRecordService;
use App\Services\AuditLogger;
use App\Services\InitialPasswordService;
use App\Services\OperationalDocumentStorage;
use App\Support\AcademicOptions;
use App\Support\AdmissionRecordStorage;
use App\Support\AdmissionTimeline;
use App\Support\StudentCodeGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminAdmissionController extends Controller
{
    public function __construct(private readonly AuditLogger $audit, private readonly OperationalDocumentStorage $documents) {}

    /**
     * Bandeja de solicitudes con filtros y resumen.
     */
    public function index(Request $request): Response
    {
        $this->authorizeView($request);

        $status = $request->string('status')->toString();
        $search = $request->string('search')->toString();

        $status = AdmissionStatus::tryFrom($status) !== null ? $status : null;
        $search = trim($search) !== '' ? $search : null;

        $admissions = Admission::query()
            ->notConverted()
            ->with('career')
            ->ofStatus($status)
            ->search($search)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Admission $admission): array => [
                'id' => $admission->id,
                'code' => $admission->code,
                'applicant' => $admission->fullName(),
                'id_number' => $admission->formattedIdNumber(),
                'email' => $admission->email,
                'career' => data_get($admission->career, 'name') ?? '—',
                'modality' => $admission->modalityLabel(),
                'average' => number_format((float) $admission->high_school_average, 2, ',', '.'),
                'status' => $admission->status,
                'status_label' => $admission->statusLabel(),
                'status_tone' => $admission->statusTone(),
                'submitted_at' => $admission->created_at?->format('d/m/Y'),
                'url' => route('admin.admissions.show', ['admission' => $admission->code]),
                'edit_url' => route('admin.admissions.edit', ['admission' => $admission->code]),
                'delete_url' => route('admin.admissions.destroy', ['admission' => $admission->code]),
                'can_edit' => $admission->converted_user_id === null
                    && ($request->user()?->can(Permission::AdmissionsEdit->value) ?? false),
                'can_delete' => $admission->converted_user_id === null
                    && ($request->user()?->can(Permission::AdmissionsDelete->value) ?? false),
            ]);

        return Inertia::render('admin/admissions/index', [
            'admissions' => $admissions,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
            'statuses' => array_map(
                static fn (AdmissionStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                array_values(array_filter(
                    AdmissionStatus::cases(),
                    static fn (AdmissionStatus $status): bool => $status !== AdmissionStatus::Convertida,
                )),
            ),
            'stats' => [
                [
                    'label' => 'Solicitudes',
                    'value' => (string) Admission::query()->notConverted()->count(),
                    'tone' => 'blue',
                ],
                [
                    'label' => 'Por revisar',
                    'value' => (string) Admission::query()
                        ->notConverted()
                        ->whereIn('status', [
                            AdmissionStatus::Recibida->value,
                            AdmissionStatus::EnRevision->value,
                        ])
                        ->count(),
                    'tone' => 'amber',
                ],
                [
                    'label' => 'Aprobadas',
                    'value' => (string) Admission::query()
                        ->notConverted()
                        ->where('status', AdmissionStatus::Aprobada->value)
                        ->count(),
                    'tone' => 'green',
                ],
                [
                    'label' => 'Observadas',
                    'value' => (string) Admission::query()
                        ->notConverted()
                        ->where('status', AdmissionStatus::Observada->value)
                        ->count(),
                    'tone' => 'gold',
                ],
            ],
        ]);
    }

    /**
     * Expediente completo de una solicitud.
     */
    public function show(Request $request, Admission $admission): Response|RedirectResponse
    {
        $this->authorizeView($request);

        $admission->load([
            'career',
            'documents' => static fn ($query) => $query->orderBy('type'),
            'documents.reviewer',
            'statusHistories.changedBy',
            'reviewer',
            'convertedUser',
        ]);

        if ($admission->statusEnum() === AdmissionStatus::Convertida) {
            abort_unless(
                $request->user()?->can(Permission::StudentsManage->value),
                403,
                'Solo el administrador puede consultar el perfil del estudiante.',
            );

            $studentCode = $admission->convertedUser?->studentProfile?->student_code;
            abort_unless($studentCode !== null, 404);

            return redirect()->route('admin.students.show', ['student' => $studentCode]);
        }

        $user = $request->user();
        $canReview = $user->can(Permission::AdmissionsManage->value)
            || $user->can(Permission::AdmissionsReview->value);

        return Inertia::render('admin/admissions/show', [
            'admission' => $this->present($admission),
            'can_edit' => $request->user()?->can(Permission::AdmissionsEdit->value) ?? false,
            'can_delete' => $request->user()?->can(Permission::AdmissionsDelete->value) ?? false,
            'can_update_status' => $canReview,
            'can_review_documents' => $canReview,
            'transitions' => array_map(
                static fn (AdmissionStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                array_values(array_filter(
                    $admission->statusEnum()->transitions(),
                    static fn (AdmissionStatus $status): bool => $status !== AdmissionStatus::Convertida,
                )),
            ),
            'documentStatuses' => [
                ['value' => AdmissionDocumentStatus::Validado->value, 'label' => AdmissionDocumentStatus::Validado->label()],
                ['value' => AdmissionDocumentStatus::Pendiente->value, 'label' => 'Pendiente / Solicitar actualización'],
                ['value' => AdmissionDocumentStatus::Rechazado->value, 'label' => AdmissionDocumentStatus::Rechazado->label()],
            ],
        ]);
    }

    /**
     * Muestra el formulario para corregir datos de una solicitud no convertida.
     */
    public function edit(Request $request, Admission $admission): Response
    {
        abort_unless($request->user()?->can(Permission::AdmissionsEdit->value), 403);
        abort_if($admission->converted_user_id !== null, 403, 'No se puede editar una solicitud convertida.');

        return Inertia::render('admin/admissions/edit', [
            'update_url' => route('admin.admissions.update', ['admission' => $admission->code]),
            'show_url' => route('admin.admissions.show', ['admission' => $admission->code]),
            'admission' => [
                'code' => $admission->code,
                'first_name' => $admission->first_name,
                'last_name' => $admission->last_name,
                'nationality' => $admission->nationality,
                'id_number' => $admission->id_number,
                'birth_date' => $admission->birth_date->format('Y-m-d'),
                'gender' => $admission->gender ?? '',
                'marital_status' => $admission->marital_status ?? '',
                'email' => $admission->email,
                'phone' => $admission->phone,
                'address' => $admission->address ?? '',
                'career_id' => (int) $admission->career_id,
                'modality' => $admission->modality,
                'schedule' => $admission->schedule ?? 'lunes_viernes',
                'shift' => $admission->shift ?? 'diurno',
                'high_school' => $admission->high_school,
                'high_school_year' => $admission->high_school_year,
                'high_school_average' => (float) $admission->high_school_average,
                'has_documents' => $admission->documents()->exists(),
            ],
            'careers' => Career::query()
                ->with('offerings')
                ->orderBy('name')
                ->get()
                ->map(fn (Career $career): array => [
                    'id' => $career->id,
                    'name' => $career->name,
                    'offerings' => $career->offerings
                        ->filter(fn (CareerOffering $offering): bool => $offering->is_active
                            || ($career->id === $admission->career_id
                                && $offering->modality === $admission->modality
                                && $offering->schedule === $admission->schedule
                                && $offering->shift === $admission->shift))
                        ->unique(static fn (CareerOffering $offering): string => $offering->modality.'|'.$offering->schedule.'|'.$offering->shift)
                        ->map(static fn (CareerOffering $offering): array => [
                            'modality' => $offering->modality,
                            'schedule' => $offering->schedule,
                            'shift' => $offering->shift,
                        ])
                        ->values(),
                ])
                ->values(),
            'modalities' => AcademicOptions::modalityOptions(),
            'schedules' => AcademicOptions::scheduleOptions(),
            'shifts' => AcademicOptions::shiftOptions(),
            'genders' => [
                ['value' => 'masculino', 'label' => 'Masculino'],
                ['value' => 'femenino', 'label' => 'Femenino'],
                ['value' => 'otro', 'label' => 'Otro'],
                ['value' => 'prefiero_no_decir', 'label' => 'Prefiero no decir'],
            ],
            'maritalStatuses' => Admission::maritalStatusOptions(),
        ]);
    }

    /**
     * Actualiza los datos de una solicitud sin modificar su estado ni documentos.
     */
    public function update(UpdateAdmissionRequest $request, Admission $admission): RedirectResponse
    {
        $validated = $request->validated();
        $admission->update($validated);

        // EN: Admission data changed; refresh the cached admin badges.
        // ES: Cambiaron datos de la solicitud; refresca las insignias administrativas cacheadas.
        AdminBadgeService::flush();

        return redirect()
            ->route('admin.admissions.show', ['admission' => $admission->code])
            ->with('success', 'Los datos de la solicitud fueron actualizados correctamente.');
    }

    /**
     * Elimina una solicitud no convertida y sus documentos privados.
     */
    public function destroy(Request $request, Admission $admission, AdmissionRecordService $records): RedirectResponse
    {
        abort_unless($request->user()?->can(Permission::AdmissionsDelete->value), 403);
        abort_if($admission->converted_user_id !== null, 403, 'No se puede eliminar una solicitud convertida.');

        foreach ($admission->documents as $document) {
            $this->audit->log('Documento de admisión/estudiante eliminado de inmediato', [
                'actor_id' => $request->user()?->id,
                'actor' => $request->user()?->name ?? 'Sistema automático',
                'admission_id' => $admission->id,
                'admission_code' => $admission->code,
                'national_id' => $admission->formattedIdNumber(),
                'applicant_name' => $admission->fullName(),
                'document_type' => $document->typeLabel(),
                'document_type_key' => $document->type,
                'original_name' => $document->original_name,
                'path' => $document->path,
                'disk' => implode(',', $this->documents->writeDisks()),
                'deleted_at' => now()->toISOString(),
            ], 'warning');

            $this->documents->delete($document->path);
        }

        // EN: Delete only the individual admission folder, preserving the campus parent folder.
        // ES: Elimina solo la carpeta individual de admisión, conservando la carpeta padre de la sede.
        $admissionDir = AdmissionRecordStorage::admissionDirectory($admission);
        $this->documents->deleteDirectory($admissionDir);

        $admission->forceDelete();

        // EN: Pending counters changed; refresh the cached admin badges.
        // ES: Los contadores pendientes cambiaron; refresca las insignias administrativas cacheadas.
        AdminBadgeService::flush();

        return redirect()
            ->route('admin.admissions.index')
            ->with('success', 'La solicitud y sus documentos fueron eliminados correctamente.');
    }

    /**
     * Cambia el estado de la solicitud y notifica al aspirante.
     */
    public function updateStatus(
        UpdateAdmissionStatusRequest $request,
        Admission $admission,
        AdmissionRecordService $records,
    ): RedirectResponse {
        $target = AdmissionStatus::from($request->string('status')->toString());
        $previous = $admission->statusEnum();
        $note = $request->string('note')->trim()->toString();

        DB::transaction(function () use ($admission, $request, $target, $previous, $note): void {
            $admission->update([
                'status' => $target->value,
                'review_notes' => $note !== '' ? $note : $admission->review_notes,
                'reviewed_by' => $request->user()?->id,
                'reviewed_at' => now(),
            ]);

            $admission->statusHistories()->create([
                'from_status' => $previous->value,
                'to_status' => $target->value,
                'note' => $note !== '' ? $note : null,
                'changed_by' => $request->user()?->id,
            ]);
        });

        // EN: On approval generate the official certificate and move files to student record.
        // ES: Al aprobar genera la constancia oficial y mueve archivos al expediente estudiantil.
        if ($target === AdmissionStatus::Aprobada) {
            $records->handleApproved($admission->refresh(), $request->user()?->id);
        }

        // EN: On rejection delete only the applicant's individual admission folder.
        // ES: Al rechazar elimina solo la carpeta individual de admisión del aspirante.
        if ($target === AdmissionStatus::Rechazada) {
            $records->handleRejected($admission->refresh(), $request->user()?->id);
        }

        Mail::to($admission->email)->queue(
            new AdmissionStatusChanged($admission->refresh(), $previous, $note !== '' ? $note : null),
        );

        // EN: The pending-admissions counter changed; refresh the cached badges.
        // ES: El contador de admisiones pendientes cambió; refresca las insignias cacheadas.
        AdminBadgeService::flush();

        return back()->with('success', 'La solicitud pasó a "'.$target->label().'".');
    }

    /**
     * Convierte al aspirante aprobado en estudiante con cuenta y perfil.
     */
    public function convert(
        Request $request,
        Admission $admission,
        StudentCodeGenerator $codes,
        InitialPasswordService $initialPasswords,
    ): RedirectResponse {
        abort_unless(
            $request->user()?->can(Permission::AdmissionsManage->value),
            403,
        );

        abort_unless(
            $admission->canBeConverted(),
            422,
            'Solo las solicitudes aprobadas y no convertidas pueden generar un estudiante.',
        );

        if (User::query()->where('email', $admission->email)->exists()) {
            return back()->withErrors([
                'conversion' => 'Ya existe una cuenta con el correo '.$admission->email.'. Revisa el expediente antes de convertir.',
            ]);
        }

        // The incoming cohort is assigned when converting the approved application,
        // using the academic period current at that moment.
        // La cohorte de ingreso se asigna al convertir la solicitud aprobada,
        // usando el período académico vigente en ese momento.
        $cohort = AcademicPeriod::query()->where('is_active', true)->value('name');

        $user = DB::transaction(function () use ($admission, $codes, $cohort): User {
            $studentDirectory = AdmissionRecordStorage::studentExpedienteDirectory($admission);
            $this->documents->makeDirectory($studentDirectory);
            $this->documents->makeDirectory(AdmissionRecordStorage::studentConstanciasDirectory($admission));

            $user = User::query()->create([
                'name' => $admission->fullName(),
                'email' => $admission->email,
                'password' => Hash::make(Str::random(32)),
                'must_change_password' => true,
            ]);

            $user->markEmailAsVerified();
            $user->assignRole(Role::Estudiante->value);

            StudentProfile::query()->create([
                'user_id' => $user->id,
                'identity_document' => $admission->id_number,
                'career_id' => $admission->career_id,
                'student_code' => $codes->generate($admission->period_year),
                'current_period' => 1,
                'status' => 'is_active',
                'phone' => $admission->phone,
                'personal_email' => $admission->email,
                'address' => $admission->address,
                'birth_date' => $admission->birth_date,
                'shift' => $admission->shiftLabel(),
                'admission_year' => $admission->period_year,
                'cohort' => $cohort,
            ]);

            $admission->update([
                'status' => AdmissionStatus::Convertida->value,
                'converted_user_id' => $user->id,
                'converted_at' => now(),
            ]);

            $admission->statusHistories()->create([
                'from_status' => AdmissionStatus::Aprobada->value,
                'to_status' => AdmissionStatus::Convertida->value,
                'note' => 'Se creó la cuenta de estudiante y su expediente académico.',
                'changed_by' => auth()->id(),
            ]);

            return $user;
        });

        $credentials = $initialPasswords->issue($user, $admission->refresh());

        return back()
            ->with('success', 'Estudiante creado con el código '.$user->studentProfile?->student_code.'. Se envió el correo de acceso.')
            ->with($this->passwordFlash($credentials, $user, $admission->code));
    }

    /**
     * Revela la contraseña inicial una sola vez al administrador.
     */
    public function revealCredentials(
        Request $request,
        Admission $admission,
        InitialPasswordService $initialPasswords,
    ): JsonResponse {
        abort_unless($request->user()?->can(Permission::AdmissionsManage->value), 403);
        abort_unless($admission->converted_user_id !== null, 404);

        $token = (string) $request->query('token', '');
        $password = $initialPasswords->reveal((int) $admission->converted_user_id, $token);

        abort_if($password === null, 404, 'La contraseña inicial ya fue consultada o expiró.');

        return response()->json([
            'email' => $admission->email,
            'password' => $password,
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Genera una nueva contraseña temporal y reenvía el correo de acceso.
     */
    public function regeneratePassword(
        Request $request,
        Admission $admission,
        InitialPasswordService $initialPasswords,
    ): RedirectResponse {
        abort_unless($request->user()?->can(Permission::AdmissionsManage->value), 403);
        abort_unless($admission->converted_user_id !== null, 404);

        $user = User::query()->findOrFail($admission->converted_user_id);
        $credentials = $initialPasswords->issue($user, $admission);

        return back()
            ->with('success', 'Se generó una nueva contraseña temporal y se envió el correo.')
            ->with($this->passwordFlash($credentials, $user, $admission->code));
    }

    /**
     * Descarga un documento del expediente.
     */
    public function downloadDocument(
        Request $request,
        Admission $admission,
        AdmissionDocument $document,
    ): StreamedResponse {
        $this->authorizeView($request);

        abort_unless($document->admission_id === $admission->id, 404);

        if (! $this->documents->exists($document->path)) {
            abort(404, 'El archivo ya no está disponible.');
        }

        return $this->documents->download($document->path, $document->original_name);
    }

    /**
     * Muestra un documento del expediente en el navegador.
     */
    public function previewDocument(
        Request $request,
        Admission $admission,
        AdmissionDocument $document,
    ): StreamedResponse {
        $this->authorizeView($request);

        abort_unless($document->admission_id === $admission->id, 404);

        abort_unless($document->isPreviewable(), 404);

        if (! $this->documents->exists($document->path)) {
            abort(404, 'El archivo ya no está disponible.');
        }

        return $this->documents->response($document->path, $document->original_name);
    }

    /**
     * Valida o rechaza un documento del expediente.
     */
    public function reviewDocument(
        ReviewAdmissionDocumentRequest $request,
        Admission $admission,
        AdmissionDocument $document,
    ): RedirectResponse {
        abort_unless($document->admission_id === $admission->id, 404);

        $status = AdmissionDocumentStatus::from($request->string('status')->toString());
        $notes = $request->string('notes')->trim()->toString();

        DB::transaction(function () use ($admission, $document, $request, $status, $notes): void {
            $document->update([
                'status' => $status->value,
                'notes' => $notes !== '' ? $notes : null,
                'reviewed_by' => $request->user()?->id,
                'reviewed_at' => now(),
                'review_requested_at' => $status === AdmissionDocumentStatus::Pendiente ? now() : null,
            ]);

            $documentReviewNote = match ($status) {
                AdmissionDocumentStatus::Validado => 'Se ha validado tu '.$document->typeLabel().'.',
                AdmissionDocumentStatus::Rechazado => 'Se ha rechazado tu '.$document->typeLabel().'. Debes cargarlo nuevamente.'.($notes !== '' ? ' Motivo: '.$notes : ''),
                AdmissionDocumentStatus::Pendiente => 'Control de Estudios solicitó una actualización de tu '.$document->typeLabel().'.'.($notes !== '' ? ' Observación: '.$notes : ' Queda pendiente de revisión.'),
            };

            $admission->statusHistories()->create([
                'from_status' => $admission->status,
                'to_status' => $admission->status,
                'note' => $documentReviewNote,
                'changed_by' => $request->user()?->id,
            ]);
        });

        // EN: Real-time push so the student portal refreshes badges/timeline.
        // ES: Empuje en tiempo real para que el portal del estudiante
        // refresque insignias/línea de tiempo.
        // EN: The pending-documents counter changed; refresh the cached badges.
        // ES: El contador de documentos pendientes cambió; refresca las insignias cacheadas.
        AdminBadgeService::flush();
        if ($admission->converted_user_id !== null) {
            StudentPortalRealtimeUpdated::dispatch((int) $admission->converted_user_id);
        }

        return back()->with(
            'success',
            'El documento "'.$document->typeLabel().'" quedó como '.$status->label().'.',
        );
    }

    /**
     * Expone al modal las URL de revelación y regeneración de la contraseña.
     *
     * @param  array{token: string, password: string}  $credentials
     * @return array<string, string>
     */
    private function passwordFlash(array $credentials, User $user, string $admissionCode): array
    {
        return [
            'initial_password_token' => $credentials['token'],
            'initial_password_email' => $user->email,
            'initial_password_subject' => $user->name,
            'initial_password_code' => $admissionCode,
            'initial_password_reveal_url' => route('admin.users.password.credentials', ['user' => $user->id]),
            'initial_password_regenerate_url' => route('admin.users.password.regenerate', ['user' => $user->id]),
        ];
    }

    /**
     * Verifica el permiso de lectura del módulo.
     */
    private function authorizeView(Request $request): void
    {
        abort_unless(
            $request->user()?->can(Permission::AdmissionsView->value),
            403,
            'No tienes permiso para acceder a las admisiones.',
        );
    }

    /**
     * Estructura el expediente para la vista administrativa.
     *
     * @return array<string, mixed>
     */
    private function present(Admission $admission): array
    {
        return [
            'id' => $admission->id,
            'code' => $admission->code,
            'status' => $admission->status,
            'status_label' => $admission->statusLabel(),
            'status_tone' => $admission->statusTone(),
            'status_description' => $admission->statusEnum()->description(),
            'full_name' => $admission->fullName(),
            'first_name' => $admission->first_name,
            'last_name' => $admission->last_name,
            'nationality' => $admission->nationality,
            'id_number' => $admission->id_number,
            'formatted_id_number' => $admission->formattedIdNumber(),
            'birth_date' => $admission->birth_date->format('d/m/Y'),
            'age' => $admission->age(),
            'gender' => $admission->gender,
            'marital_status' => $admission->maritalStatusLabel(),
            'email' => $admission->email,
            'phone' => $admission->phone,
            'address' => $admission->address,
            'career' => $admission->career?->name,
            'career_code' => $admission->career?->code,
            'modality' => $admission->modalityLabel(),
            'schedule' => $admission->scheduleLabel(),
            'shift' => $admission->shiftLabel(),
            'high_school' => $admission->high_school,
            'high_school_year' => $admission->high_school_year,
            'high_school_average' => number_format((float) $admission->high_school_average, 2, ',', '.'),
            'period_year' => $admission->period_year,
            'submitted_at' => $admission->submitted_at?->format('d/m/Y h:i A'),
            'reviewed_at' => $admission->reviewed_at?->format('d/m/Y h:i A'),
            'reviewer' => $admission->reviewer?->name,
            'review_notes' => $admission->review_notes,
            'missing_documents' => array_map(
                static fn (AdmissionDocumentType $type): string => $type->label(),
                $admission->missingRequiredDocuments(),
            ),
            'has_complete_documents' => $admission->hasCompleteDocuments(),
            'can_convert' => $admission->canBeConverted(),
            'converted_user' => $admission->convertedUser?->name,
            'converted_at' => $admission->converted_at?->format('d/m/Y h:i A'),
            'edit_url' => route('admin.admissions.edit', ['admission' => $admission->code]),
            'delete_url' => route('admin.admissions.destroy', ['admission' => $admission->code]),
            'documents' => $admission->documents->map(
                static fn (AdmissionDocument $document): array => [
                    'id' => $document->id,
                    'type' => $document->type,
                    'type_label' => $document->typeLabel(),
                    'status' => $document->status,
                    'status_label' => $document->statusLabel(),
                    'status_tone' => $document->statusTone(),
                    'original_name' => $document->original_name,
                    'size' => $document->humanSize(),
                    'mime_type' => $document->mime_type,
                    'is_previewable' => $document->isPreviewable(),
                    'notes' => $document->notes,
                    'reviewer' => $document->reviewer?->name,
                    'uploaded_at' => $document->created_at?->format('d/m/Y h:i A'),
                    'download_url' => route('admin.admissions.documents.download', [
                        'admission' => $admission->code,
                        'document' => $document->id,
                    ]),
                    'preview_url' => route('admin.admissions.documents.preview', [
                        'admission' => $admission->code,
                        'document' => $document->id,
                    ]),
                    'review_url' => route('admin.admissions.documents.review', [
                        'admission' => $admission->code,
                        'document' => $document->id,
                    ]),
                ],
            )->values(),
            'history' => AdmissionTimeline::present($admission->statusHistories),
        ];
    }
}
