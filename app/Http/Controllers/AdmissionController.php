<?php

namespace App\Http\Controllers;

use App\Enums\AdmissionDocumentType;
use App\Enums\AdmissionStatus;
use App\Events\CampusPortalRealtimeUpdated;
use App\Http\Requests\CheckAdmissionIdentityRequest;
use App\Http\Requests\StoreAdmissionDocumentRequest;
use App\Http\Requests\StoreAdmissionRequest;
use App\Mail\AdmissionReceived;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\Campus;
use App\Models\Career;
use App\Models\CareerOffering;
use App\Models\HighSchool;
use App\Models\Municipality;
use App\Models\Parish;
use App\Models\State;
use App\Services\AdminBadgeService;
use App\Services\AdmissionRecordService;
use App\Services\AuditLogger;
use App\Services\OperationalDocumentStorage;
use App\Support\AdmissionRecordStorage;
use App\Support\AdmissionTimeline;
use App\Support\AdmissionWindow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdmissionController extends Controller
{
    public function __construct(
        private AdmissionWindow $window,
        private AdmissionRecordService $records,
        private AuditLogger $audit,
        private OperationalDocumentStorage $documents,
    ) {}

    /**
     * Shows the public pre-enrollment form.
     *
     * Muestra el formulario público de preinscripción.
     *
     * The campus chosen on the landing is read from the cookie and sent as
     * `initialCampusId`; the form still lets the applicant change it freely.
     *
     * La sede elegida en la landing se lee de la cookie y se envía como
     * `initialCampusId`; el formulario permite cambiarla libremente.
     */
    public function create(Request $request): Response
    {
        if (! $this->window->isOpen()) {
            $closure = $this->window->closureContext();

            return Inertia::render('admissions/closed', [
                'opensAt' => $closure['opens_at'],
                'closesAt' => $closure['closes_at'],
                'reason' => $closure['reason'],
                'remainingDays' => $this->window->daysUntilOpen(),
                'periodYear' => $this->window->periodYear(),
            ]);
        }

        return Inertia::render('admissions/apply', [
            'initialCampusId' => $this->selectedCampusId($request),
            'campuses' => Campus::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'full_name', 'code', 'state_id', 'municipality_id', 'parish_id', 'address'])
                ->map(static fn (Campus $campus): array => [
                    'id' => $campus->id,
                    'name' => $campus->name,
                    'full_name' => $campus->full_name,
                    'code' => $campus->code,
                    'state_id' => $campus->state_id,
                    'municipality_id' => $campus->municipality_id,
                    'parish_id' => $campus->parish_id,
                    'address' => $campus->address,
                ])
                ->values(),
            'states' => State::query()->orderBy('name')->get(['id', 'name', 'code'])->values(),
            'municipalities' => Municipality::query()->orderBy('name')->get(['id', 'state_id', 'name', 'code'])->values(),
            'parishes' => Parish::query()->orderBy('name')->get(['id', 'municipality_id', 'name', 'code'])->values(),
            'careers' => Career::query()
                ->withoutGlobalScope('campus')
                ->where('is_active', true)
                ->whereHas('offerings', static fn ($query) => $query->where('is_active', true))
                ->with(['offerings' => static fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('modality')
                    ->orderBy('schedule')
                    ->orderBy('shift')])
                ->orderBy('name')
                ->get()
                ->map(static fn (Career $career): array => [
                    'id' => $career->id,
                    'campus_id' => $career->campus_id,
                    'name' => $career->name,
                    'code' => $career->code,
                    'modality' => $career->modality,
                    'modality_label' => $career->modalityLabel(),
                    'duration_periods' => $career->duration_periods,
                    'offerings' => $career->offerings
                        ->map(static fn (CareerOffering $offering): array => [
                            'modality' => $offering->modality,
                            'modality_label' => $offering->modalityLabel(),
                            'schedule' => $offering->schedule,
                            'schedule_label' => $offering->scheduleLabel(),
                            'shift' => $offering->shift,
                            'shift_label' => $offering->shiftLabel(),
                        ])
                        ->values()
                        ->all(),
                ])
                ->values(),
            'periodYear' => $this->window->periodYear(),
            'documentTypes' => AdmissionDocumentType::options(),
            'highSchools' => HighSchool::query()
                ->orderBy('name')
                ->pluck('name')
                ->values(),
            'opensAt' => $this->window->opensAt()->toIso8601String(),
        ]);
    }

    /**
     * EN: Campus previously selected on the landing, limited to active
     * non-master campuses.
     * ES: Sede elegida previamente en la landing, limitada a sedes activas no
     * maestras.
     */
    private function selectedCampusId(Request $request): ?int
    {
        $stored = $request->cookie('upel_selected_campus');

        if (! is_string($stored) || ! ctype_digit($stored)) {
            return null;
        }

        $campusId = Campus::query()
            ->whereKey((int) $stored)
            ->where('is_active', true)
            ->where('is_master', false)
            ->value('id');

        return $campusId === null ? null : (int) $campusId;
    }

    /**
     * Comprueba que la cédula y el correo estén disponibles antes de avanzar el formulario.
     */
    public function checkIdentity(CheckAdmissionIdentityRequest $request): JsonResponse
    {
        abort_unless(
            $this->window->isOpen(),
            403,
            'La preinscripción todavía no está abierta.',
        );

        return response()->json([], 200);
    }

    /**
     * Registra la solicitud y envía el correo de confirmación.
     */
    public function store(StoreAdmissionRequest $request): RedirectResponse
    {
        abort_unless(
            $this->window->isOpen(),
            403,
            'La preinscripción todavía no está abierta.',
        );

        // `address` is composed in StoreAdmissionRequest; these fields only validate, they are not persisted.
        // `address` se compone en StoreAdmissionRequest; estos campos solo validan, no se persisten.
        $data = Arr::except($request->validated(), [
            'terms',
            'address_detail',
            'state_id',
            'municipality_id',
            'parish_id',
        ]);
        $periodYear = $this->window->periodYear();

        $admission = DB::transaction(function () use ($data, $periodYear): Admission {
            HighSchool::query()->firstOrCreate([
                'name' => $data['high_school'],
            ]);

            $admission = Admission::query()->create([
                ...$data,
                'code' => Admission::nextCode($periodYear),
                'period_year' => $periodYear,
                'status' => AdmissionStatus::Recibida->value,
                'submitted_at' => now(),
            ]);

            // EN: Create the admission folder on local write disks only; S3/B2 prefixes are virtual.
            // ES: Crea la carpeta de admisión solo en discos locales de escritura; los prefijos S3/B2 son virtuales.
            $this->documents->makeDirectory($admission->documentsDirectoryPath());

            $admission->statusHistories()->create([
                'from_status' => null,
                'to_status' => AdmissionStatus::Recibida->value,
                'note' => 'Solicitud recibida desde el formulario público.',
                'changed_by' => null,
            ]);

            return $admission;
        });

        Mail::to($admission->email)->queue(new AdmissionReceived($admission));

        // EN: Real-time push so the campus admin portal refreshes admission badges.
        // ES: Empuje en tiempo real para que el portal admin de la sede refresque
        // las insignias de admisiones.
        // EN: New pending admission; refresh the cached admin badges.
        // ES: Nueva admisión pendiente; refresca las insignias administrativas cacheadas.
        AdminBadgeService::flush();
        if ($admission->campus_id !== null) {
            CampusPortalRealtimeUpdated::dispatch((int) $admission->campus_id);
        }

        return redirect()
            ->to($admission->trackingUrl((int) config('admissions.tracking_days')))
            ->with('success', '¡Solicitud recibida! Guarda tu código de aspirante para consultar el estado.');
    }

    /**
     * Muestra el estado de una solicitud a través del enlace firmado.
     */
    public function show(Admission $admission): Response
    {
        $admission->load([
            'career',
            'campus',
            'documents' => static fn ($query) => $query->orderBy('type'),
            'documents.reviewer',
            'statusHistories.changedBy',
            'convertedUser.studentProfile',
        ]);

        return Inertia::render('admissions/status', [
            'admission' => $this->present($admission),
            'documentTypes' => AdmissionDocumentType::options(),
        ]);
    }

    /**
     * Show the admission certificate inline.
     * Muestra la constancia de admisión en el navegador.
     */
    public function certificatePreview(Admission $admission): StreamedResponse
    {
        return $this->certificateResponse($admission, false);
    }

    /**
     * Download the admission certificate.
     * Descarga la constancia de admisión.
     */
    public function certificateDownload(Admission $admission): StreamedResponse
    {
        return $this->certificateResponse($admission, true);
    }

    /**
     * Stream the current certificate, regenerating it with the latest layout.
     * Transmite la constancia actual, regenerándola con el diseño más reciente.
     */
    private function certificateResponse(Admission $admission, bool $download): StreamedResponse
    {
        abort_unless(
            in_array($admission->statusEnum(), [AdmissionStatus::Aprobada, AdmissionStatus::Convertida], true),
            404,
            'La constancia de admisión aún no está disponible.',
        );

        $document = $this->records->storeAdmissionCertificate($admission);

        if (! $this->documents->exists($document->path)) {
            abort(404, 'La constancia de admisión no está disponible.');
        }

        return $download
            ? $this->documents->download($document->path, $document->original_name)
            : $this->documents->response($document->path, $document->original_name, [
                'Content-Disposition' => 'inline; filename="'.$document->original_name.'"',
                'Cache-Control' => 'private, max-age=60',
            ]);
    }

    /**
     * Genera un enlace de acceso al campus para el aspirante ya convertido.
     */
    /**
     * Carga o reemplaza un documento del expediente.
     */
    public function storeDocument(StoreAdmissionDocumentRequest $request, Admission $admission): RedirectResponse
    {
        $type = AdmissionDocumentType::from($request->string('type')->toString());
        abort_unless($type->isUploadableByApplicant(), 422, 'Este documento no puede cargarse manualmente.');

        $file = $request->file('document');

        abort_if($file === null, 422, 'No se recibió ningún archivo.');

        $extension = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin'));
        $fileName = AdmissionRecordStorage::admissionFileName($admission, $type, $extension);
        $directory = $admission->documentsDirectoryPath();

        // EN: Store through the operational storage service so B2/local/both modes map paths correctly.
        // ES: Guarda mediante el servicio de almacenamiento operativo para que los modos B2/local/ambos mapeen rutas correctamente.
        $path = $this->documents->putFile($directory, $file, $fileName);

        $existing = $admission->documents()->withTrashed()->where('type', $type->value)->first();

        $payload = [
            'status' => 'pendiente',
            'original_name' => $fileName,
            'path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'notes' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'review_requested_at' => null,
        ];

        if ($existing !== null) {
            $existing->fill($payload);
            $existing->deleted_at = null;
            $existing->save();
        } else {
            $admission->documents()->create(['type' => $type->value, ...$payload]);
        }

        if ($existing !== null && $existing->path !== $path) {
            $this->documents->delete($existing->path);
        }

        // EN: New pending document; refresh the cached admin badges.
        // ES: Nuevo documento pendiente; refresca las insignias administrativas cacheadas.
        AdminBadgeService::flush();

        return back()->with('success', 'Documento cargado correctamente. Queda pendiente de revisión.');
    }

    /**
     * Elimina un documento mientras la solicitud esté abierta.
     */
    public function destroyDocument(Admission $admission, AdmissionDocument $document): RedirectResponse
    {
        abort_unless($document->admission_id === $admission->id, 404);

        abort_unless(
            $admission->statusEnum()->allowsDocumentUpload(),
            403,
            'Esta solicitud ya no admite cambios en los documentos.',
        );

        // EN: Tolerate already-deleted records (stale link / double click).
        // ES: Tolera registros ya eliminados (enlace viejo / doble clic).
        if (! $document->trashed()) {
            $this->documents->delete($document->path);

            // EN: The signed tracking link has no authenticated user; record it explicitly.
            // ES: El enlace firmado de seguimiento no tiene usuario autenticado; se registra explícitamente.
            $this->audit->log('Documento de admisión/estudiante eliminado de inmediato', [
                'actor' => 'Aspirante (enlace de seguimiento)',
                'actor_id' => null,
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

            $document->delete();
        }

        return back()->with('success', 'Documento eliminado. Puedes subir uno nuevo.');
    }

    /**
     * Estructura la solicitud para la página de seguimiento.
     *
     * @return array<string, mixed>
     */
    private function present(Admission $admission): array
    {
        $trackingDays = (int) config('admissions.tracking_days');

        return [
            'code' => $admission->code,
            'status' => $admission->status,
            'status_label' => $admission->statusLabel(),
            'status_tone' => $admission->statusTone(),
            'status_description' => $admission->statusEnum()->description(),
            'full_name' => $admission->fullName(),
            'id_number' => $admission->formattedIdNumber(),
            'email' => $admission->email,
            'phone' => $admission->phone,
            'birth_date' => $admission->birth_date->format('d/m/Y'),
            'career' => $admission->career?->name,
            'career_code' => $admission->career?->code,
            'campus' => [
                'name' => $admission->campus?->name,
                'contact_email' => $admission->campus?->contact_email,
                'phone' => $admission->campus?->phone,
                'address' => $admission->campus?->address,
            ],
            'modality' => $admission->modalityLabel(),
            'schedule' => $admission->scheduleLabel(),
            'shift' => $admission->shiftLabel(),
            'high_school' => $admission->high_school,
            'high_school_year' => $admission->high_school_year,
            'high_school_average' => number_format((float) $admission->high_school_average, 2, ',', '.'),
            'period_year' => $admission->period_year,
            'submitted_at' => $admission->submitted_at?->format('d/m/Y h:i A'),
            'review_notes' => $admission->review_notes,
            'can_upload' => $admission->statusEnum()->allowsDocumentUpload(),
            'certificate' => $this->certificateAccess($admission),
            'missing_documents' => array_map(
                static fn (AdmissionDocumentType $type): string => $type->label(),
                $admission->missingRequiredDocuments(),
            ),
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
                    'notes' => $document->notes,
                    'uploaded_at' => $document->updated_at?->format('d/m/Y'),
                    'delete_url' => URL::temporarySignedRoute(
                        'admissions.documents.destroy',
                        now()->addDays($trackingDays),
                        ['admission' => $admission->code, 'document' => $document->id],
                    ),
                ],
            )->values(),
            'history' => AdmissionTimeline::present($admission->statusHistories),
            'upload_url' => URL::temporarySignedRoute(
                'admissions.documents.store',
                now()->addDays($trackingDays),
                ['admission' => $admission->code],
            ),
            'student' => $this->studentAccess($admission),
        ];
    }

    /**
     * Certificate links available for approved or converted admissions.
     * Enlaces de la constancia disponibles para solicitudes aprobadas o convertidas.
     *
     * @return array{preview_url: string, download_url: string, file_name: string|null}|null
     */
    private function certificateAccess(Admission $admission): ?array
    {
        if (! in_array($admission->statusEnum(), [AdmissionStatus::Aprobada, AdmissionStatus::Convertida], true)) {
            return null;
        }

        $days = (int) config('admissions.tracking_days');
        $document = $admission->documents->firstWhere('type', AdmissionDocumentType::ConstanciaAdmision->value);

        return [
            'preview_url' => URL::temporarySignedRoute(
                'admissions.certificate.preview',
                now()->addDays($days),
                ['admission' => $admission->code],
            ),
            'download_url' => URL::temporarySignedRoute(
                'admissions.certificate.download',
                now()->addDays($days),
                ['admission' => $admission->code],
            ),
            'file_name' => $document?->original_name,
        ];
    }

    /**
     * Datos de acceso del estudiante cuando la solicitud ya fue convertida.
     *
     * @return array<string, mixed>|null
     */
    private function studentAccess(Admission $admission): ?array
    {
        if ($admission->statusEnum() !== AdmissionStatus::Convertida || $admission->convertedUser === null) {
            return null;
        }

        $user = $admission->convertedUser;

        return [
            'name' => $user->name,
            'email' => $user->email,
            'student_code' => $user->studentProfile?->student_code,
            'career' => $admission->career?->name,
            'period_year' => $admission->period_year,
            'converted_at' => $admission->converted_at?->format('d/m/Y h:i A'),
            'login_url' => route('login'),
        ];
    }
}
