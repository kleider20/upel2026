<?php

namespace App\Http\Controllers;

use App\Enums\AdmissionDocumentType;
use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Requests\ApplyDocumentRequest;
use App\Http\Requests\CorrectCedulaRequest;
use App\Http\Requests\DiscardDocumentRequest;
use App\Http\Requests\MoveDocumentsRequest;
use App\Models\Admission;
use App\Models\Nucleo;
use App\Services\DocumentDirectoryService;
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
        $search = trim($request->string('search')->toString());
        $nucleoFilter = $request->integer('nucleo_id') ?: null;

        $query = Admission::query()->with([
            'nucleo:id,codigo,nombre',
            'documents' => static fn ($query) => $query->orderBy('type'),
        ]);

        if (! $isSuperAdmin) {
            abort_if($actor->nucleo_id === null, 403, 'Tu cuenta no tiene un núcleo asignado.');
            $query->where('nucleo_id', $actor->nucleo_id);
        } elseif ($nucleoFilter !== null) {
            $query->where('nucleo_id', $nucleoFilter);
        }

        $query->when($search !== '', static fn ($query) => $query->where(static function ($query) use ($search): void {
            $query->where('code', 'like', "%{$search}%")
                ->orWhere('id_number', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%");
        }));

        $admissions = $query
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Admission $admission): array => [
                'id' => $admission->id,
                'code' => $admission->code,
                'applicant' => $admission->fullName(),
                'id_number' => $admission->id_number,
                'formatted_id_number' => $admission->formattedIdNumber(),
                'nucleo' => $admission->nucleo
                    ? $admission->nucleo->codigo.' · '.$admission->nucleo->nombre
                    : '—',
                'nucleo_id' => (int) $admission->nucleo_id,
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
                'correct_url' => route('admin.document-directory.correct-cedula', ['admission' => $admission->id]),
                'trash_url' => route('admin.document-directory.trash', ['admission' => $admission->id]),
            ]);

        return Inertia::render('admin/document-directory/index', [
            'admissions' => $admissions,
            'filters' => ['search' => $search, 'nucleo_id' => $nucleoFilter],
            'nucleos' => $isSuperAdmin
                ? Nucleo::query()->orderBy('codigo')->get()->map(static fn (Nucleo $nucleo): array => [
                    'id' => $nucleo->id,
                    'label' => $nucleo->codigo.' · '.$nucleo->nombre,
                ])->values()->all()
                : [],
            'can_view_all' => $isSuperAdmin,
            'can_manage' => true,
            'types' => AdmissionDocumentType::options(),
            'move_url' => route('admin.document-directory.move'),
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
    public function correctCedula(CorrectCedulaRequest $request, Admission $admission)
    {
        $this->authorizeAdmission($request, $admission);

        $this->directory->correctCedula(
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
     * Mueve una carpeta a la papelera, sin borrado físico.
     */
    public function trash(Request $request, Admission $admission)
    {
        $this->authorizeAdmission($request, $admission);
        $this->directory->trashFolder($admission, $request->user());

        return back()->with('success', 'La carpeta fue movida a la papelera.');
    }

    /**
     * Descarta un archivo huérfano o en revisión.
     */
    public function discard(DiscardDocumentRequest $request)
    {
        $this->authorizePath($request, $request->string('path')->toString());
        $this->directory->discard($request->string('path')->toString(), $request->user());

        return back()->with('success', 'El archivo fue movido a la papelera.');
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
     * Verifica el permiso y el núcleo del expediente.
     */
    private function authorizeAdmission(Request $request, Admission $admission): void
    {
        $actor = $request->user();
        abort_unless($actor?->can(Permission::DocumentsDirectoryManage->value), 403);

        if ($actor->hasRole(Role::SuperAdmin->value)) {
            return;
        }

        abort_if($actor->nucleo_id === null, 403, 'Tu cuenta no tiene un núcleo asignado.');
        abort_unless($admission->nucleo_id === $actor->nucleo_id, 403, 'El expediente no pertenece a tu núcleo.');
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

        $parts = explode('/', $path);
        $nucleoId = is_numeric($parts[1] ?? null) ? (int) $parts[1] : null;

        if ($nucleoId === null) {
            $digits = preg_replace('/\D+/', '', $parts[1] ?? '') ?? '';
            $match = Admission::query()
                ->get(['id_number', 'nucleo_id'])
                ->first(static fn (Admission $admission): bool => preg_replace('/\D+/', '', $admission->id_number) === $digits);
            $nucleoId = $match?->nucleo_id !== null ? (int) $match->nucleo_id : null;
        }

        abort_unless($nucleoId === $actor->nucleo_id, 403, 'El archivo no pertenece a tu núcleo.');
    }

    /**
     * URL de vista previa del directorio.
     */
    private function previewUrl(string $path): string
    {
        return route('admin.document-directory.preview', ['path' => $path], false);
    }
}
