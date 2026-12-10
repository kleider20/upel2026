<?php

namespace App\Http\Controllers;

use App\Enums\AdmissionDocumentType;
use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Requests\ApplyDocumentRequest;
use App\Http\Requests\CorrectNationalIdRequest;
use App\Http\Requests\DiscardDocumentRequest;
use App\Http\Requests\MoveAdmissionCampusRequest;
use App\Http\Requests\MoveDocumentRequest;
use App\Http\Requests\MoveDocumentsRequest;
use App\Http\Requests\RejectDocumentRevisionRequest;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\AdmissionDocumentRevision;
use App\Models\Campus;
use App\Models\User;
use App\Services\DocumentDirectoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Directorio documental de admisiones, con operaciones auditadas sobre carpetas.
 */
class AdminDocumentDirectoryController extends Controller
{
    public function __construct(private readonly DocumentDirectoryService $directory) {}

    /**
     * Expedientes y sus documentos, siempre desde la BD y filtrados por núcleo.
     */
    public function index(Request $request): Response
    {
        $actor = $request->user();
        abort_unless($actor?->can(Permission::DocumentsDirectoryManage->value), 403);

        $isSuperAdmin = $actor->hasRole(Role::SuperAdmin->value);
        $canMoveCampus = $actor->can(Permission::DocumentsDirectoryManage->value)
            && $actor->can(Permission::AdmissionsMoveCampus->value)
            && $actor->can(Permission::UsersMoveCampus->value)
            && $actor->can(Permission::UsersManage->value);
        $search = trim($request->string('search')->toString());
        $nucleoFilter = $request->integer('campus_id') ?: null;

        /** @var array<string, string> $sortable */
        $sortable = [
            'code' => 'code',
            'applicant' => 'first_name',
            'id_number' => 'id_number',
            'campus' => 'campus_id',
            'documents' => 'documents_count',
            'created_at' => 'created_at',
        ];

        $sort = $request->string('sort')->toString();
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';

        if (! array_key_exists($sort, $sortable)) {
            $sort = 'created_at';
            $direction = 'desc';
        }

        $query = Admission::query()
            ->with([
                'campus:id,code,name',
                'documents' => static fn ($query) => $query->orderBy('type'),
                'revisions' => static fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'),
            ])
            ->withCount('documents');

        if (! $isSuperAdmin) {
            abort_if($actor->campus_id === null, 403, 'Tu cuenta no tiene un núcleo asignado.');
            $query->where('campus_id', $actor->campus_id);
        } else {
            // El superadministrador ve todos los núcleos, no solo el activo.
            $query->withoutGlobalScope('campus');

            if ($nucleoFilter !== null) {
                $query->where('campus_id', $nucleoFilter);
            }
        }

        $query->when($search !== '', static fn ($query) => $query->where(static function ($query) use ($search): void {
            $query->where('code', 'like', "%{$search}%")
                ->orWhere('id_number', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%");
        }));

        $query->orderBy($sortable[$sort], $direction);

        if ($sort === 'applicant') {
            $query->orderBy('last_name', $direction);
        }

        $query->orderBy('id', $direction);

        $duplicatedFormatted = Admission::query()
            ->withoutGlobalScope('campus')
            ->whereNull('deleted_at')
            ->get(['nationality', 'id_number'])
            ->map(static fn (Admission $admission): string => $admission->formattedIdNumber())
            ->countBy(static fn (string $formatted): string => $formatted)
            ->filter(static fn (int $count): bool => $count > 1)
            ->keys()
            ->all();

        $admissions = $query
            ->paginate(50)
            ->withQueryString()
            ->through(function (Admission $admission) use ($duplicatedFormatted): array {
                return [
                    'id' => $admission->id,
                    'code' => $admission->code,
                    'applicant' => $admission->fullName(),
                    'id_number' => $admission->id_number,
                    'formatted_id_number' => $admission->formattedIdNumber(),
                    'is_duplicated' => in_array($admission->formattedIdNumber(), $duplicatedFormatted, true),
                    'campus' => $admission->campus
                        ? $admission->campus->code.' · '.$admission->campus->name
                        : '—',
                    'campus_id' => (int) $admission->campus_id,
                    'documents_count' => (int) $admission->documents_count,
                    'folders' => ($folders = $this->directory->recordFolders($admission)),
                    'physical_files_count' => collect($folders)->sum(static fn (array $folder): int => count($folder['files'])),
                    'documents' => $admission->documents->map(fn ($document): array => [
                        'id' => $document->id,
                        'type' => $document->type,
                        'type_label' => AdmissionDocumentType::tryFrom($document->type)?->label() ?? $document->type,
                        'original_name' => $document->original_name,
                        'path' => $document->path,
                        'size' => $document->humanSize(),
                        'status' => $document->status,
                        'is_previewable' => $document->isPreviewable(),
                        'preview_url' => $this->previewUrl($document->path),
                        'download_url' => route('admin.admissions.documents.download', [
                            'admission' => $admission->code,
                            'document' => $document->id,
                        ]),
                    ])->values()->all(),
                    'folders' => $this->directory->recordFolders($admission),
                    'revisions' => $admission->revisions->map(fn (AdmissionDocumentRevision $revision): array => [
                        'id' => $revision->id,
                        'type' => $revision->type,
                        'type_label' => $revision->typeLabel(),
                        'original_name' => $revision->original_name,
                        'path' => $revision->path,
                        'size' => $revision->humanSize(),
                        'status' => $revision->status,
                        'status_label' => $revision->statusLabel(),
                        'notes' => $revision->notes,
                        'reviewed_at' => $revision->reviewed_at?->format('d/m/Y H:i'),
                        'is_previewable' => $revision->isPreviewable(),
                        'preview_url' => $this->previewUrl($revision->path),
                        'approve_url' => route('admin.document-directory.revisions.approve', ['revision' => $revision->id]),
                        'reject_url' => route('admin.document-directory.revisions.reject', ['revision' => $revision->id]),
                        'retry_url' => route('admin.document-directory.revisions.retry', ['revision' => $revision->id]),
                    ])->values()->all(),
                    'move_campus_url' => route('admin.document-directory.move-campus', ['admission' => $admission->id]),
                    'correct_url' => route('admin.document-directory.correct-national-id', ['admission' => $admission->id]),
                    'trash_url' => route('admin.document-directory.trash', ['admission' => $admission->id]),
                ];
            });

        return Inertia::render('admin/document-directory/index', [
            'admissions' => $admissions,
            'filters' => [
                'search' => $search,
                'campus_id' => $nucleoFilter,
                'sort' => $sort,
                'direction' => $direction,
            ],
            'campuses' => ($isSuperAdmin || $canMoveCampus)
                ? Campus::query()->orderBy('code')->get()->map(static fn (Campus $campus): array => [
                    'id' => $campus->id,
                    'label' => $campus->code.' · '.$campus->name,
                ])->values()->all()
                : [],
            'can_view_all' => $isSuperAdmin,
            'can_move_campus' => $canMoveCampus,
            'can_manage' => true,
            'types' => AdmissionDocumentType::options(),
            'move_url' => route('admin.document-directory.move'),
            'move_document_url' => route('admin.document-directory.move-document'),
            'destinations_url' => route('admin.document-directory.destinations'),
            'papelera_url' => route('admin.document-directory.trash.index'),
            'storage_roots' => $this->directory->storageRoots(),
            'orphans_url' => $isSuperAdmin
                ? route('admin.document-directory.orphans')
                : null,
        ]);
    }

    /**
     * Carpetas/archivos sin registro en la BD, solo para superadministrador.
     */
    public function orphans(): Response
    {
        abort_unless(auth()->user()?->hasRole(Role::SuperAdmin->value), 403);

        return Inertia::render('admin/document-directory/orphans', [
            'files' => $this->directory->orphans(null),
            'admissions' => Admission::query()
                ->orderBy('code')
                ->get()
                ->map(static fn (Admission $admission): array => [
                    'id' => $admission->id,
                    'label' => $admission->code.' · '.$admission->formattedIdNumber().' · '.$admission->fullName(),
                ])
                ->values()
                ->all(),
            'types' => AdmissionDocumentType::options(),
            'discard_url' => route('admin.document-directory.discard'),
            'apply_url' => route('admin.document-directory.apply'),
            'preview_url_base' => route('admin.document-directory.preview', [], false),
        ]);
    }

    /**
     * Corrige la cédula en la BD y en la carpeta física.
     */
    public function correctNationalId(CorrectNationalIdRequest $request, Admission $admission)
    {
        $this->authorizeAdmission($request, $admission);

        $this->directory->correctNationalId(
            $admission,
            $request->string('id_number')->toString(),
            $request->user(),
        );

        return back()->with('success', 'La cédula del expediente y su carpeta fueron corregidas.');
    }

    /**
     * Mueve el contenido de un expediente a otro; las colisiones van a cuarentena.
     */
    public function move(MoveDocumentsRequest $request)
    {
        $actor = $request->user();
        $source = Admission::query()->findOrFail($request->integer('source_id'));
        $target = Admission::query()->findOrFail($request->integer('target_id'));

        $this->authorizeAdmission($request, $source);
        $this->authorizeAdmission($request, $target);

        $targetDigits = preg_replace('/\D+/', '', $request->string('target_cedula')->toString()) ?? '';
        abort_if(
            $targetDigits !== preg_replace('/\D+/', '', $target->id_number),
            422,
            'La cédula destino no coincide con el expediente seleccionado.',
        );

        $counts = $this->directory->moveContents($source, $target, $actor);

        return back()->with(
            'success',
            sprintf(
                'Se movieron %d archivo(s). %d archivo(s) en colisión quedaron en revisión.',
                $counts['moved'],
                $counts['quarantined'],
            ),
        );
    }

    /**
     * Búsqueda server-side de expedientes destino para mover documentos.
     */
    public function destinations(Request $request): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor?->can(Permission::DocumentsDirectoryManage->value), 403);

        $search = trim($request->string('search')->toString());

        if (mb_strlen($search) < 2) {
            return response()->json(['results' => []]);
        }

        $crossCampus = $actor->hasRole(Role::SuperAdmin->value)
            || ($actor->can(Permission::AdmissionsMoveCampus->value)
                && $actor->can(Permission::UsersMoveCampus->value)
                && $actor->can(Permission::UsersManage->value));

        $results = $this->directory->searchDestinations(
            $search,
            $crossCampus,
            $actor->campus_id,
            $request->integer('exclude_id') ?: null,
        );

        return response()->json(['results' => $results]);
    }

    /**
     * Mueve un documento individual; si el destino ya tiene el tipo, crea revisión.
     */
    public function moveDocument(MoveDocumentRequest $request)
    {
        $actor = $request->user();
        $document = AdmissionDocument::query()->findOrFail($request->integer('document_id'));
        $source = Admission::query()->withoutGlobalScope('campus')->findOrFail($document->admission_id);
        $target = Admission::query()->withoutGlobalScope('campus')->findOrFail($request->integer('target_id'));

        $this->authorizeAdmission($request, $source);
        $this->authorizeDestination($request, $target, $actor);

        $allowCrossCampus = $source->campus_id !== $target->campus_id
            && ($actor?->can(Permission::AdmissionsMoveCampus->value) ?? false)
            && ($actor?->can(Permission::UsersMoveCampus->value) ?? false)
            && ($actor?->can(Permission::UsersManage->value) ?? false);

        $result = $this->directory->moveDocument(
            $document,
            $source,
            $target,
            $allowCrossCampus,
            $actor,
        );

        return back()->with(
            'success',
            $result['revision']
                ? 'El documento quedó como revisión pendiente en el expediente destino.'
                : 'El documento fue movido al expediente destino.',
        );
    }

    /**
     * Cambia un expediente completo de núcleo. Exclusivo del superadministrador.
     */
    public function moveCampus(MoveAdmissionCampusRequest $request)
    {
        $admission = Admission::query()
            ->withoutGlobalScope('campus')
            ->findOrFail((int) $request->route('admission'));

        $this->authorizeAdmission($request, $admission);

        $counts = $this->directory->moveAdmissionToCampus(
            $admission,
            $request->integer('campus_id'),
            $request->user(),
        );

        return back()->with(
            'success',
            sprintf(
                'El expediente cambió de núcleo. Se movieron %d archivo(s)%s.',
                $counts['moved'],
                $counts['quarantined'] > 0
                    ? sprintf(' y %d archivo(s) en colisión quedaron en revisión', $counts['quarantined'])
                    : '',
            ),
        );
    }

    /**
     * Aprueba una revisión pendiente.
     */
    public function approveRevision(Request $request, AdmissionDocumentRevision $revision)
    {
        $this->authorizeAdmission(
            $request,
            Admission::query()->withoutGlobalScope('campus')->findOrFail($revision->admission_id),
        );

        $this->directory->approveRevision($revision, $request->user());

        return back()->with('success', 'La revisión fue aprobada y ocupa el lugar del documento oficial.');
    }

    /**
     * Rechaza una revisión pendiente conservando su archivo.
     */
    public function rejectRevision(RejectDocumentRevisionRequest $request, AdmissionDocumentRevision $revision)
    {
        $this->authorizeAdmission(
            $request,
            Admission::query()->withoutGlobalScope('campus')->findOrFail($revision->admission_id),
        );

        $this->directory->rejectRevision(
            $revision,
            $request->string('notes')->toString() ?: null,
            $request->user(),
        );

        return back()->with('success', 'La revisión fue rechazada y su archivo se conserva.');
    }

    /**
     * Reintenta una revisión rechazada: se elimina y su archivo va a la papelera.
     */
    public function retryRevision(Request $request, AdmissionDocumentRevision $revision)
    {
        $this->authorizeAdmission(
            $request,
            Admission::query()->withoutGlobalScope('campus')->findOrFail($revision->admission_id),
        );

        $this->directory->retryRevision($revision, $request->user());

        return back()->with('success', 'La revisión fue eliminada y su archivo se movió a la papelera.');
    }

    /**
     * Mueve una carpeta a la papelera, sin borrado físico.
     */
    public function trashAdmission(Request $request, Admission $admission)
    {
        $this->authorizeAdmission($request, $admission);
        $this->directory->trashFolder($admission, $request->user());

        return back()->with('success', 'La carpeta fue movida a la papelera.');
    }

    /**
     * Papelera: expedientes movidos a papelera con días restantes y `missing`.
     */
    public function trash(Request $request): Response
    {
        $actor = $request->user();
        abort_unless($actor?->can(Permission::DocumentsDirectoryManage->value), 403);

        $isSuperAdmin = $actor->hasRole(Role::SuperAdmin->value);
        $nucleoFilter = $isSuperAdmin ? ($request->integer('campus_id') ?: null) : $actor->campus_id;

        if (! $isSuperAdmin) {
            abort_if($actor->campus_id === null, 403, 'Tu cuenta no tiene un núcleo asignado.');
        }

        return Inertia::render('admin/document-directory/trash', [
            'entries' => $this->directory->trashList($nucleoFilter, $isSuperAdmin),
            'history' => $this->directory->trashHistory(100),
            'retention_days' => $this->directory->trashRetentionDays(),
            'campus_id' => $nucleoFilter,
            'can_view_all' => $isSuperAdmin,
            'orphans_papelera_path' => $this->directory->orphansTrashPath(),
            'index_url' => route('admin.document-directory.index'),
            'restore_url' => route('admin.document-directory.trash.restore', ['admission' => '__ID__']),
        ]);
    }

    /**
     * Restaura un expediente desde la papelera: `admissions` +
     * `admission_documents` + `admission_document_revisions` + archivos físicos.
     */
    public function restore(Request $request, Admission $admission)
    {
        $actor = $request->user();
        abort_unless($actor?->can(Permission::DocumentsDirectoryManage->value), 403);

        if (! $actor->hasRole(Role::SuperAdmin->value)) {
            abort_if($actor->campus_id === null, 403, 'Tu cuenta no tiene un núcleo asignado.');
            abort_unless($admission->campus_id === $actor->campus_id, 403, 'El expediente no pertenece a tu núcleo.');
        }

        $result = $this->directory->restoreFolder($admission, $actor);

        $message = sprintf(
            'El expediente fue restaurado. %d documento(s), %d revisión(es) y %d archivo(s) físico(s).',
            $result['restored_documents'],
            $result['restored_revisions'],
            $result['restored_files'],
        );

        if ($result['collided'] > 0) {
            $message .= sprintf(' %d colisión(es) se conservaron en `en_revision`.', $result['collided']);
        }

        if ($result['missing'] !== []) {
            $message .= sprintf(' %d registro(s) quedaron como `missing`.', count($result['missing']));
        }

        return back()->with('success', $message);
    }

    /**
     * Elimina permanentemente un expediente en papelera (antes de los 90 días).
     */
    public function forceDeleteTrash(Request $request, Admission $admission)
    {
        $actor = $request->user();
        abort_unless($actor?->can(Permission::DocumentsDirectoryManage->value), 403);

        if (! $actor->hasRole(Role::SuperAdmin->value)) {
            abort_if($actor->campus_id === null, 403, 'Tu cuenta no tiene un núcleo asignado.');
            abort_unless($admission->campus_id === $actor->campus_id, 403, 'El expediente no pertenece a tu núcleo.');
        }

        abort_unless($admission->trashed(), 422, 'El expediente no está en papelera.');

        $this->directory->purgeAdmission($admission, $actor);

        return back()->with('success', 'El expediente fue eliminado permanentemente de la papelera.');
    }

    /**
     * Elimina permanentemente un archivo huérfano o en revisión.
     */
    public function discard(DiscardDocumentRequest $request)
    {
        $this->authorizePath($request, $request->string('path')->toString());
        $this->directory->discard($request->string('path')->toString(), $request->user());

        return back()->with('success', 'El archivo fue eliminado permanentemente del servidor.');
    }

    /**
     * Adjunta un archivo huérfano o en revisión a un expediente.
     */
    public function apply(ApplyDocumentRequest $request)
    {
        $path = $request->string('path')->toString();
        $this->authorizePath($request, $path);

        $admission = Admission::query()->findOrFail($request->integer('admission_id'));
        $this->authorizeAdmission($request, $admission);

        $this->directory->apply($path, $admission, $request->string('type')->toString(), $request->user());

        return back()->with('success', 'El documento quedó adjunto al expediente.');
    }

    /**
     * Vista previa segura de archivos del directorio.
     */
    public function preview(Request $request): StreamedResponse
    {
        $actor = $request->user();
        abort_unless($actor?->can(Permission::DocumentsDirectoryManage->value), 403);

        $path = $request->string('path')->toString();
        $this->directory->assertSafePath($path);
        $this->authorizePath($request, $path);

        $mime = $this->directory->disk()->mimeType($path);

        abort_unless(in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true), 404, 'Formato no previsualizable.');
        abort_unless($this->directory->disk()->exists($path), 404, 'El archivo ya no existe.');

        return $this->directory->disk()->response($path);
    }

    /**
     * Secure file download from the document directory.
     * Descarga segura de archivos del directorio documental.
     */
    public function download(Request $request): StreamedResponse
    {
        $actor = $request->user();
        abort_unless($actor?->can(Permission::DocumentsDirectoryManage->value), 403);

        $path = $request->string('path')->toString();
        $this->directory->assertSafePath($path);
        $this->authorizePath($request, $path);
        abort_unless($this->directory->disk()->exists($path), 404, 'El archivo ya no existe.');

        return $this->directory->disk()->download($path, basename($path));
    }

    /**
     * Verifica el permiso y el núcleo del expediente.
     */
    private function authorizeAdmission(Request $request, Admission $admission): void
    {
        $actor = $request->user();
        abort_unless($actor?->can(Permission::DocumentsDirectoryManage->value), 403);

        if ($actor->hasRole(Role::SuperAdmin->value)) {
            return;
        }

        abort_if($actor->campus_id === null, 403, 'Tu cuenta no tiene un núcleo asignado.');
        abort_unless($admission->campus_id === $actor->campus_id, 403, 'El expediente no pertenece a tu núcleo.');
    }

    /**
     * Verifica el permiso y el núcleo del expediente destino.
     *
     * Mover documentos sueltos solo cruza núcleo con `admissions.move-nucleo`
     * + `users.move-nucleo` + `users.manage`.
     */
    private function authorizeDestination(Request $request, Admission $admission, ?User $actor = null): void
    {
        $actor = $actor ?? $request->user();
        abort_unless($actor?->can(Permission::DocumentsDirectoryManage->value), 403);

        if ($actor->hasRole(Role::SuperAdmin->value)) {
            return;
        }

        if ($actor->can(Permission::AdmissionsMoveCampus->value)
            && $actor->can(Permission::UsersMoveCampus->value)
            && $actor->can(Permission::UsersManage->value)) {
            return;
        }

        abort_if($actor->campus_id === null, 403, 'Tu cuenta no tiene un núcleo asignado.');
        abort_unless($admission->campus_id === $actor->campus_id, 403, 'El expediente destino no pertenece a tu núcleo.');
    }

    /**
     * Verifica que la ruta pertenezca al núcleo del operador.
     */
    private function authorizePath(Request $request, string $path): void
    {
        $actor = $request->user();
        abort_unless($actor?->can(Permission::DocumentsDirectoryManage->value), 403);

        if ($actor->hasRole(Role::SuperAdmin->value)) {
            return;
        }

        $parts = explode('/', trim($path, '/'));

        // EN: Support cloud/private-prefixed roots. | ES: Soporta raíces cloud con prefijo private/.
        if (($parts[0] ?? '') === 'private') {
            array_shift($parts);
        }

        // EN: Public institutional files are admin-managed; access is already permission-gated.
        // ES: Archivos públicos institucionales son gestionados por admin; el acceso ya está protegido por permiso.
        if (($parts[0] ?? '') === 'public') {
            return;
        }

        $nucleoId = null;

        if (($parts[0] ?? '') === 'estudiantes' && ($parts[1] ?? '') === 'sede' && is_numeric($parts[2] ?? null)) {
            $nucleoId = (int) $parts[2];
        } elseif (($parts[0] ?? '') === 'admisiones' && ($parts[1] ?? '') === 'sede' && is_numeric($parts[2] ?? null)) {
            $nucleoId = (int) $parts[2];
        } elseif (is_numeric($parts[1] ?? null)) {
            $nucleoId = (int) $parts[1];
        }

        if ($nucleoId === null) {
            $digits = preg_replace('/\D+/', '', $parts[2] ?? $parts[1] ?? '') ?? '';
            $match = Admission::query()
                ->get(['id_number', 'campus_id'])
                ->first(static fn (Admission $admission): bool => preg_replace('/\D+/', '', $admission->id_number) === $digits);
            $nucleoId = $match?->campus_id !== null ? (int) $match->campus_id : null;
        }

        abort_unless($nucleoId === $actor->campus_id, 403, 'El archivo no pertenece a tu núcleo.');
    }

    /**
     * URL de vista previa del directorio.
     */
    private function previewUrl(string $path): string
    {
        return route('admin.document-directory.preview', ['path' => $path], false);
    }
}
