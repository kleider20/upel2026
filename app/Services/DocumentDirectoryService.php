<?php

namespace App\Services;

use App\Enums\AdmissionDocumentStatus;
use App\Enums\AdmissionDocumentType;
use App\Enums\Permission;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\AdmissionDocumentRevision;
use App\Models\Campus;
use App\Models\CampusMoveOperation;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\AdmissionRecordStorage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Operaciones sobre la carpeta documental de admisiones.
 *
 * La BD es la fuente de verdad: el disco solo almacena archivos. Toda operación
 * destructiva es auditada y respeta el núcleo del operador, salvo superadmin.
 */
class DocumentDirectoryService
{
    public function __construct(private readonly AuditLogger $audit, private readonly OperationalDocumentStorage $storage) {}

    /**
     * EN: Resolved read disk for document operations (driven by the operational storage mode selector).
     * ES: Disco de lectura resuelto para operaciones documentales (guiado por el selector de modo de almacenamiento).
     */
    public function disk(): Filesystem
    {
        return Storage::disk($this->storage->defaultDisk());
    }

    private function deleteDirectoryOnAllDisks(string $path): void
    {
        $this->storage->deleteDirectory($path);
    }

    /**
     * Logical root of record folders.
     * Raíz lógica de los expedientes.
     */
    public function root(): string
    {
        return trim((string) config('admissions.documents.path'), '/');
    }

    /**
     * Raíces reconocidas para listar huérfanos y validar rutas.
     *
     * El esquema vigente es `admissions`, pero también se acepta la raíz
     * física alternativa `documentos/admissions` (instalaciones con el disco
     * bajo `documentos/`). Las escrituras nuevas usan `root()`.
     *
     * @return array<int, string>
     */
    public function roots(): array
    {
        return AdmissionRecordStorage::knownRoots();
    }

    /**
     * Student record root.
     * Raíz de expedientes estudiantiles.
     */
    public function studentRoot(): string
    {
        return AdmissionRecordStorage::studentRoot();
    }

    /**
     * Public institutional root.
     * Raíz pública institucional.
     */
    public function publicRoot(): string
    {
        return AdmissionRecordStorage::publicRoot();
    }

    /**
     * Top-level storage roots shown in the document directory UI.
     * Raíces de almacenamiento de nivel superior mostradas en la UI del directorio.
     *
     * @return array<int, array{name: string, label: string, kind: string, description: string, path: string, exists: bool}>
     */
    public function storageRoots(): array
    {
        $disk = $this->disk();

        return [
            [
                'name' => 'private',
                'label' => 'private/',
                'kind' => 'private',
                'description' => 'Expedientes y documentos privados institucionales (admisiones y estudiantes).',
                'path' => AdmissionRecordStorage::usesCloudDisk() ? 'private' : 'private',
                'exists' => true,
            ],
            [
                'name' => 'public',
                'label' => 'public/',
                'kind' => 'public',
                'description' => 'Archivos públicos institucionales (preparado para módulo público).',
                'path' => $this->publicRoot(),
                'exists' => $disk->exists($this->publicRoot()),
            ],
        ];
    }

    public function orphansTrashPath(): string
    {
        return $this->root().'/orphans/papelera';
    }

    /**
     * Días de retención en papelera antes de purga automática.
     */
    public function trashRetentionDays(): int
    {
        return max(1, (int) config('admissions.documents.trash_retention_days', 90));
    }

    /**
     * Los archivos del disco que no tienen registro en la BD.
     *
     * @return array<int, array{path: string, name: string, size: int, campus_id: int|null}>
     */
    public function orphans(?int $nucleoId): array
    {
        $disk = $this->disk();

        // Revisa tanto `admissions` como la raíz física `documentos/admissions`.
        $prefixes = [];
        foreach ($this->roots() as $root) {
            $prefixes[] = $nucleoId !== null
                ? $root.'/'.$nucleoId.'/'
                : $root.'/';
        }

        // EN: Trash is not an orphan; its files are managed separately.
        // ES: La papelera no es un huérfano; sus archivos se gestionan aparte.
        $known = AdmissionDocument::withTrashed()->pluck('path')
            ->merge(AdmissionDocumentRevision::withTrashed()->pluck('path'))
            ->merge(AdmissionDocument::withTrashed()->pluck('trash_original_path'))
            ->merge(AdmissionDocumentRevision::withTrashed()->pluck('trash_original_path'))
            ->filter()
            ->values()
            ->all();

        $files = [];
        $seen = [];
        foreach ($prefixes as $prefix) {
            foreach ($disk->allFiles($prefix) as $path) {
                if (in_array($path, $known, true) || isset($seen[$path])) {
                    continue;
                }

                if ($this->isTrashPath($path)) {
                    continue;
                }

                $seen[$path] = true;

                $files[] = [
                    'path' => $path,
                    'name' => basename($path),
                    'size' => (int) $disk->size($path),
                    'campus_id' => $this->nucleoFromPath($path),
                ];
            }
        }

        return $files;
    }

    /**
     * Busca expedientes destino sin exponer todos los registros al cliente.
     *
     * @return array<int, array{id: int, code: string, id_number: string, formatted_id_number: string, applicant: string, campus_id: int, nucleo_label: string}>
     */
    public function searchDestinations(
        string $search,
        bool $crossCampus,
        ?int $actorCampusId,
        ?int $excludeAdmissionId = null,
    ): array {
        abort_if(! $crossCampus && $actorCampusId === null, 403, 'Tu cuenta no tiene un núcleo asignado.');

        $like = '%'.$search.'%';

        return Admission::query()
            ->withoutGlobalScope('campus')
            ->with('campus:id,code,name')
            ->when(! $crossCampus, static fn ($query) => $query->where('campus_id', $actorCampusId))
            ->when($excludeAdmissionId !== null, static fn ($query) => $query->where('id', '!=', $excludeAdmissionId))
            ->where(static function ($query) use ($like): void {
                $query->where('code', 'like', $like)
                    ->orWhere('id_number', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like);
            })
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->orderBy('id')
            ->limit(20)
            ->get()
            ->map(static fn (Admission $admission): array => [
                'id' => $admission->id,
                'code' => $admission->code,
                'id_number' => $admission->id_number,
                'formatted_id_number' => $admission->formattedIdNumber(),
                'applicant' => $admission->fullName(),
                'campus_id' => (int) $admission->campus_id,
                'campus_label' => $admission->campus
                    ? $admission->campus->code.' · '.$admission->campus->name
                    : '—',
            ])
            ->all();
    }

    /**
     * Changes a record's national ID (cédula): folder, applicant fields, and paths.
     * Cambia la cédula de un expediente: carpeta, campos del solicitante y rutas.
     *
     * Business rule / Regla de negocio: renaming updates the physical folder and all
     * stored document/revision paths to keep the record consistent.
     * El renombrado actualiza la carpeta física y todas las rutas de documentos/revisiones
     * para mantener el expediente consistente.
     */
    public function correctNationalId(Admission $admission, string $newIdNumber, ?User $actor): void
    {
        $newDigits = preg_replace('/\D+/', '', $newIdNumber) ?? '';
        $oldDigits = preg_replace('/\D+/', '', $admission->id_number) ?? '';

        abort_if($newDigits === '', 422, 'La cédula debe contener dígitos.');
        abort_if($newDigits === $oldDigits, 422, 'La cédula no cambió.');

        $this->assertUniqueNationalId($newDigits, $admission->id, $admission->converted_user_id);

        $oldIdNumber = $admission->id_number;
        $oldPrefix = AdmissionRecordStorage::identityPrefix($admission->nationality, $oldDigits);
        $newPrefix = AdmissionRecordStorage::identityPrefix($admission->nationality, $newDigits);
        $disk = $this->disk();

        $oldAdmissionDir = $this->legacyDirectory($admission, $oldDigits);
        $oldStudentDir = AdmissionRecordStorage::studentDirectory($admission);
        if (! $disk->exists($oldStudentDir)) {
            // Try to locate any student dir under campus matching old prefix.
            $campusRoot = AdmissionRecordStorage::studentRoot().'/'.(int) ($admission->campus_id ?? 1);
            foreach ($disk->directories($campusRoot) as $dir) {
                if (str_starts_with(basename($dir), $oldPrefix.'-')) {
                    $oldStudentDir = $dir;
                    break;
                }
            }
        }

        $moved = [];
        try {
            DB::transaction(function () use ($admission, $newIdNumber, $oldIdNumber, $oldDigits, $newDigits, $oldPrefix, $newPrefix, $oldAdmissionDir, $oldStudentDir, $disk, &$moved): void {
                $admission->update(['id_number' => $newIdNumber]);
                $fresh = $admission->fresh();

                $newAdmissionDir = AdmissionRecordStorage::admissionDirectory($fresh);
                $newStudentDir = AdmissionRecordStorage::studentDirectory($fresh);

                $dirPairs = [];
                if ($disk->exists($oldAdmissionDir) && $oldAdmissionDir !== $newAdmissionDir) {
                    $dirPairs[] = [$oldAdmissionDir, $newAdmissionDir];
                }
                if ($disk->exists($oldStudentDir) && $oldStudentDir !== $newStudentDir) {
                    $dirPairs[] = [$oldStudentDir, $newStudentDir];
                }

                foreach ($dirPairs as [$from, $to]) {
                    if (! $disk->exists($to)) {
                        $this->moveDirectory($disk, $from, $to);
                        $moved[] = [$from, $to];
                    }
                }

                // EN: Also rename files that include the identity prefix.
                // ES: También renombra archivos que incluyen el prefijo de identidad.
                foreach (array_merge([$newAdmissionDir, $newStudentDir], []) as $dir) {
                    if (! $disk->exists($dir)) {
                        continue;
                    }
                    foreach ($disk->allFiles($dir) as $path) {
                        $basename = basename($path);
                        $newBase = str_replace([$oldPrefix, $oldDigits], [$newPrefix, $newDigits], $basename);
                        if ($newBase !== $basename) {
                            $newPath = dirname($path).'/'.$newBase;
                            if (! $disk->exists($newPath)) {
                                $disk->move($path, $newPath);
                            }
                        }
                    }
                }

                StudentProfile::query()
                    ->where('identity_document', $oldIdNumber)
                    ->update(['identity_document' => $newIdNumber]);

                foreach ($admission->documents as $document) {
                    $path = (string) $document->path;
                    $updated = str_replace([$oldAdmissionDir, $oldStudentDir, $oldPrefix, $oldDigits], [$newAdmissionDir, $newStudentDir, $newPrefix, $newDigits], $path);
                    $basename = basename($updated);
                    $newBase = str_replace([$oldPrefix, $oldDigits], [$newPrefix, $newDigits], $basename);
                    $updated = dirname($updated).'/'.$newBase;
                    if ($updated !== $path) {
                        $document->update(['path' => $updated]);
                    }
                }

                foreach ($admission->revisions as $revision) {
                    $path = (string) $revision->path;
                    $updated = str_replace([$oldAdmissionDir, $oldStudentDir, $oldPrefix, $oldDigits], [$newAdmissionDir, $newStudentDir, $newPrefix, $newDigits], $path);
                    $basename = basename($updated);
                    $newBase = str_replace([$oldPrefix, $oldDigits], [$newPrefix, $newDigits], $basename);
                    $updated = dirname($updated).'/'.$newBase;
                    if ($updated !== $path) {
                        $revision->update(['path' => $updated]);
                    }
                }
            });
        } catch (Throwable $error) {
            foreach (array_reverse($moved) as [$from, $to]) {
                if ($disk->exists($to) && ! $disk->exists($from)) {
                    $this->moveDirectory($disk, $to, $from);
                }
            }
            throw $error;
        }

        $this->audit->log('Cédula de expediente corregida', [
            'actor_id' => $actor?->id,
            'admission_id' => $admission->id,
            'old' => $oldIdNumber,
            'new' => $newIdNumber,
        ]);
    }

    public function moveContents(Admission $source, Admission $target, ?User $actor): array
    {
        $this->assertSameNucleus($source, $target);

        $sourceDigits = preg_replace('/\D+/', '', $source->id_number) ?? '';
        $targetDigits = preg_replace('/\D+/', '', $target->id_number) ?? '';
        abort_if($targetDigits === '', 422, 'La cédula destino no es válida.');

        $sourceDir = $this->legacyDirectory($source, $sourceDigits);
        $targetDir = $this->directory($target, $targetDigits);
        $disk = $this->disk();
        $counts = ['moved' => 0, 'quarantined' => 0];
        $quarantine = $targetDir.'/en_revision/'.now()->format('YmdHis');

        foreach ($disk->allFiles($sourceDir) as $path) {
            $relative = Str::of($path)->after($sourceDir.'/')->toString();

            if (str_starts_with($relative, 'en_revision/') || str_starts_with($relative, 'papelera/')) {
                continue;
            }

            $destination = $targetDir.'/'.$relative;

            if ($disk->exists($destination)) {
                $disk->put($quarantine.'/'.$relative, $disk->get($path));
                $counts['quarantined']++;

                continue;
            }

            $disk->move($path, $destination);

            AdmissionDocument::query()
                ->where('path', $path)
                ->update([
                    'admission_id' => $target->id,
                    'path' => $destination,
                ]);

            AdmissionDocumentRevision::query()
                ->where('path', $path)
                ->update([
                    'admission_id' => $target->id,
                    'path' => $destination,
                ]);

            $counts['moved']++;
        }

        $this->audit->log('Contenido documental movido entre expedientes', [
            'actor_id' => $actor?->id,
            'source_admission_id' => $source->id,
            'target_admission_id' => $target->id,
            ...$counts,
            'quarantine' => $quarantine,
        ]);

        return $counts;
    }

    /**
     * Mueve un documento individual a otro expediente.
     *
     * Si el destino no tiene ese tipo, el documento pasa como oficial y conserva
     * su estado. Si ya lo tiene, el archivo entra como revisión pendiente.
     *
     * @return array{revision: bool, path: string}
     */
    public function moveDocument(
        AdmissionDocument $document,
        Admission $source,
        Admission $target,
        bool $allowCrossCampus,
        ?User $actor,
    ): array {
        abort_if($source->id === $target->id, 422, 'El documento ya pertenece a ese expediente.');
        abort_if($document->admission_id !== $source->id, 422, 'El documento no pertenece al expediente de origen.');

        if (! $allowCrossCampus) {
            $this->assertSameNucleus($source, $target);
        }

        $disk = $this->disk();
        $sourcePath = (string) $document->path;
        abort_unless($disk->exists($sourcePath), 404, 'El archivo del documento ya no existe.');

        $targetDigits = preg_replace('/\D+/', '', $target->id_number) ?? '';
        abort_if($targetDigits === '', 422, 'La cédula destino no es válida.');

        $targetDir = $this->directory($target, $targetDigits);
        $type = (string) $document->type;
        $moved = ['from' => null, 'to' => null];

        try {
            $result = DB::transaction(function () use ($document, $sourcePath, $target, $targetDir, $type, $disk, &$moved): array {
                Admission::query()->withoutGlobalScope('campus')->whereKey($target->id)->lockForUpdate()->first();

                $existing = AdmissionDocument::query()
                    ->where('admission_id', $target->id)
                    ->where('type', $type)
                    ->lockForUpdate()
                    ->first();

                if ($existing === null) {
                    $destination = $targetDir.'/'.$type.'/'.basename($sourcePath);
                    $this->quarantineIfExists($disk, $destination, $targetDir);

                    $disk->move($sourcePath, $destination);
                    $moved = ['from' => $sourcePath, 'to' => $destination];

                    $document->update([
                        'admission_id' => $target->id,
                        'path' => $destination,
                    ]);

                    return ['revision' => false, 'path' => $destination];
                }

                $hasPendingRevision = AdmissionDocumentRevision::query()
                    ->where('admission_id', $target->id)
                    ->where('type', $type)
                    ->where('status', AdmissionDocumentStatus::Pendiente->value)
                    ->lockForUpdate()
                    ->exists();

                abort_if(
                    $hasPendingRevision,
                    422,
                    'Ya existe una revisión pendiente de este tipo en el expediente destino.',
                );

                $revisionPath = $targetDir.'/revision/'.$this->revisionFileName($disk, $targetDir, $type, $sourcePath);

                $disk->move($sourcePath, $revisionPath);
                $moved = ['from' => $sourcePath, 'to' => $revisionPath];

                AdmissionDocumentRevision::query()->create([
                    'admission_id' => $target->id,
                    'type' => $type,
                    'status' => AdmissionDocumentStatus::Pendiente->value,
                    'original_name' => $document->original_name,
                    'path' => $revisionPath,
                    'mime_type' => $document->mime_type ?? $disk->mimeType($revisionPath),
                    'size' => (int) ($document->size ?: $disk->size($revisionPath)),
                    'notes' => null,
                ]);

                $document->forceDelete();

                return ['revision' => true, 'path' => $revisionPath];
            });
        } catch (Throwable $error) {
            $this->rollbackMovedFile($disk, $moved);

            throw $error;
        }

        $this->audit->log(
            $result['revision'] ? 'Documento movido como revisión pendiente' : 'Documento movido entre expedientes',
            [
                'actor_id' => $actor?->id,
                'source_admission_id' => $source->id,
                'target_admission_id' => $target->id,
                'type' => $type,
                'path' => $result['path'],
                'revision' => $result['revision'],
            ],
        );

        return $result;
    }

    /**
     * Aprueba una revisión: el oficial anterior va a la papelera y la revisión
     * ocupa su lugar como documento validado.
     */
    public function approveRevision(AdmissionDocumentRevision $revision, ?User $actor): void
    {
        abort_unless(
            $revision->status === AdmissionDocumentStatus::Pendiente->value,
            422,
            'Solo se pueden aprobar revisiones pendientes.',
        );

        $disk = $this->disk();
        abort_unless($disk->exists($revision->path), 404, 'El archivo de la revisión ya no existe.');

        $admission = Admission::query()->withoutGlobalScope('campus')->findOrFail($revision->admission_id);
        $digits = preg_replace('/\D+/', '', $admission->id_number) ?? '';
        abort_if($digits === '', 422, 'La cédula del expediente no es válida.');

        $admissionDir = $this->directory($admission, $digits);
        $type = (string) $revision->type;
        $revisionPath = (string) $revision->path;
        $destination = null;

        try {
            DB::transaction(function () use ($revision, $admission, $admissionDir, $type, $disk, $actor, $revisionPath, &$destination): void {
                Admission::query()->withoutGlobalScope('campus')->whereKey($admission->id)->lockForUpdate()->first();

                $official = AdmissionDocument::query()
                    ->where('admission_id', $admission->id)
                    ->where('type', $type)
                    ->lockForUpdate()
                    ->first();

                $destination = $official?->path;

                if ($destination === null || ! str_starts_with((string) $destination, $admissionDir.'/')) {
                    $destination = $admissionDir.'/'.$type.'/'.basename($revisionPath);
                }

                if ($destination !== $revisionPath && $disk->exists($destination)) {
                    $this->moveToTrash($disk, $destination);
                }

                if ($destination !== $revisionPath) {
                    $disk->move($revisionPath, $destination);
                }

                $attributes = [
                    'path' => $destination,
                    'original_name' => $revision->original_name,
                    'mime_type' => $revision->mime_type ?? $disk->mimeType($destination),
                    'size' => (int) ($revision->size ?: $disk->size($destination)),
                    'status' => AdmissionDocumentStatus::Validado->value,
                    'notes' => null,
                    'reviewed_by' => $actor?->id,
                    'reviewed_at' => now(),
                    'review_requested_at' => null,
                ];

                if ($official !== null) {
                    $official->update($attributes);
                } else {
                    $admission->documents()->create(['type' => $type, ...$attributes]);
                }

                $revision->forceDelete();
            });
        } catch (Throwable $error) {
            if ($destination !== null && $destination !== $revisionPath && $disk->exists($destination) && ! $disk->exists($revisionPath)) {
                $disk->move($destination, $revisionPath);
            }

            throw $error;
        }

        $this->audit->log('Revisión de documento aprobada', [
            'actor_id' => $actor?->id,
            'admission_id' => $admission->id,
            'revision_id' => $revision->id,
            'type' => $type,
            'path' => $destination,
        ]);
    }

    /**
     * Rechaza una revisión sin borrar el archivo.
     */
    public function rejectRevision(AdmissionDocumentRevision $revision, ?string $notes, ?User $actor): void
    {
        abort_unless(
            $revision->status === AdmissionDocumentStatus::Pendiente->value,
            422,
            'Solo se pueden rechazar revisiones pendientes.',
        );

        $revision->update([
            'status' => AdmissionDocumentStatus::Rechazado->value,
            'notes' => $notes,
            'reviewed_by' => $actor?->id,
            'reviewed_at' => now(),
        ]);

        $this->audit->log('Revisión de documento rechazada', [
            'actor_id' => $actor?->id,
            'admission_id' => $revision->admission_id,
            'revision_id' => $revision->id,
            'type' => $revision->type,
            'notes' => $notes,
        ]);
    }

    /**
     * Deletes a rejected revision and moves its file to trash.
     * Elimina una revisión rechazada y mueve su archivo a la papelera.
     */
    public function retryRevision(AdmissionDocumentRevision $revision, ?User $actor): void
    {
        abort_unless(
            $revision->status === AdmissionDocumentStatus::Rechazado->value,
            422,
            'Solo se pueden reintentar revisiones rechazadas.',
        );

        $disk = $this->disk();
        $trash = $disk->exists($revision->path) ? $this->moveToTrash($disk, $revision->path) : null;

        $revision->forceDelete();

        $this->audit->log('Revisión de documento reintentada', [
            'actor_id' => $actor?->id,
            'admission_id' => $revision->admission_id,
            'revision_id' => $revision->id,
            'type' => $revision->type,
            'trash' => $trash,
        ]);
    }

    /**
     * Cambia un expediente completo de núcleo, incluidos sus carpetas y registros.
     *
     * @return array{moved: int, quarantined: int, merged: bool}
     */
    public function moveAdmissionToCampus(Admission $admission, int $newCampusId, ?User $actor): array
    {
        $campus = Campus::query()->findOrFail($newCampusId);
        $oldCampusId = $admission->campus_id !== null ? (int) $admission->campus_id : null;

        abort_if(
            $oldCampusId !== null && $oldCampusId === (int) $campus->id,
            422,
            'El expediente ya pertenece a ese núcleo.',
        );

        $digits = preg_replace('/\D+/', '', $admission->id_number) ?? '';
        abort_if($digits === '', 422, 'La cédula del expediente no es válida.');

        $disk = $this->disk();
        $sourceDir = $this->legacyDirectory($admission, $digits);
        $targetDir = $this->root().'/'.$campus->id.'/'.$digits;

        // EN: Support new institutional folders (admission and student record).
        // ES: Soporta carpetas institucionales nuevas (admisión y expediente estudiantil).
        $studentSourceDir = AdmissionRecordStorage::studentDirectory($admission);
        if (! $disk->exists($studentSourceDir)) {
            $campusRoot = AdmissionRecordStorage::studentRoot().'/'.(int) ($admission->campus_id ?? 1);
            $prefix = AdmissionRecordStorage::identityPrefix($admission->nationality, $digits);
            if ($disk->exists($campusRoot)) {
                foreach ($disk->directories($campusRoot) as $dir) {
                    if (str_starts_with(basename($dir), $prefix.'-') || basename($dir) === $prefix) {
                        $studentSourceDir = $dir;
                        break;
                    }
                }
            }
        }
        $hasStudentDir = $disk->exists($studentSourceDir);
        $admissionSourceDir = AdmissionRecordStorage::admissionDirectory($admission);
        $hasAdmissionDir = $disk->exists($admissionSourceDir);
        // Prefer moving the student record folder when it exists (approved student case).
        if ($hasStudentDir) {
            $sourceDir = $studentSourceDir;
            $targetDir = AdmissionRecordStorage::studentRoot().'/'.$campus->id.'/'.basename($studentSourceDir);
        } elseif ($hasAdmissionDir) {
            $sourceDir = $admissionSourceDir;
            $targetDir = AdmissionRecordStorage::admissionRoot().'/'.$campus->id.'/'.basename($admissionSourceDir);
        }
        $counts = ['moved' => 0, 'quarantined' => 0, 'merged' => false];
        $movedDirectory = false;
        $operationId = (string) Str::uuid();
        $convertedUserId = $admission->converted_user_id !== null ? (int) $admission->converted_user_id : null;
        $convertedUser = $convertedUserId !== null ? User::withoutGlobalScope('campus')->whereKey($convertedUserId)->first() : null;
        $preSnapshot = $this->nucleoMoveSnapshot($admission, $convertedUser);

        if ($disk->exists($targetDir)) {
            $registeredByAnotherAdmission = AdmissionDocument::query()
                ->where('admission_id', '!=', $admission->id)
                ->where('path', 'like', $targetDir.'/%')
                ->exists();

            abort_if(
                $registeredByAnotherAdmission,
                422,
                'Ya existe un expediente registrado en el núcleo destino con esa cédula.',
            );
        }

        try {
            DB::transaction(function () use ($admission, $campus, $sourceDir, $targetDir, $disk, &$counts, &$movedDirectory): void {
                if ($sourceDir !== $targetDir && $disk->exists($sourceDir)) {
                    if ($disk->exists($targetDir)) {
                        $counts['merged'] = true;
                        $quarantine = $targetDir.'/en_revision/'.now()->format('YmdHis');

                        foreach ($disk->allFiles($sourceDir) as $path) {
                            $relative = Str::of($path)->after($sourceDir.'/')->toString();
                            $destination = $targetDir.'/'.$relative;

                            if ($disk->exists($destination)) {
                                $this->quarantineFile($disk, $destination, $quarantine.'/'.$relative);
                                $counts['quarantined']++;
                            }

                            $disk->makeDirectory(dirname($destination));
                            $disk->move($path, $destination);
                            $counts['moved']++;
                        }

                        $disk->deleteDirectory($sourceDir);
                    } else {
                        $counts['moved'] = count($disk->allFiles($sourceDir));
                        $movedDirectory = $this->moveDirectory($disk, $sourceDir, $targetDir);
                    }
                }

                $this->updateDocumentPaths($admission, $sourceDir, $targetDir);
                $this->updateRevisionPaths($admission, $sourceDir, $targetDir);

                $admission->update(['campus_id' => $campus->id]);

                if ($admission->converted_user_id !== null) {
                    User::withoutGlobalScope('campus')->whereKey($admission->converted_user_id)->update(['campus_id' => $campus->id]);
                    StudentProfile::withoutGlobalScope('campus')
                        ->where('user_id', $admission->converted_user_id)
                        ->update(['campus_id' => $campus->id]);
                }
            });
        } catch (Throwable $error) {
            if ($movedDirectory && $disk->exists($targetDir) && ! $disk->exists($sourceDir)) {
                $this->moveDirectory($disk, $targetDir, $sourceDir);
            }

            throw $error;
        }

        $admission->refresh();

        if ($convertedUserId !== null) {
            $convertedUser = User::withoutGlobalScope('campus')->whereKey($convertedUserId)->first();
        }

        CampusMoveOperation::query()->create([
            'id' => $operationId,
            'type' => Permission::AdmissionsMoveCampus->value,
            'admission_id' => $admission->id,
            'user_id' => $convertedUserId,
            'actor_id' => $actor?->id,
            'old_campus_id' => $oldCampusId,
            'new_campus_id' => $campus->id,
            'snapshot' => [
                'state' => $preSnapshot,
                'source_folder' => $sourceDir,
                'target_folder' => $targetDir,
                'merged' => $counts['merged'],
                'quarantined' => $counts['quarantined'],
                'moved' => $counts['moved'],
            ],
            'post_snapshot' => [
                'state' => $this->nucleoMoveSnapshot($admission, $convertedUser),
                'source_folder' => $sourceDir,
                'target_folder' => $targetDir,
                'merged' => $counts['merged'],
                'quarantined' => $counts['quarantined'],
                'moved' => $counts['moved'],
            ],
            'status' => 'applied',
        ]);

        $this->audit->log('Expediente cambiado de núcleo', [
            'actor_id' => $actor?->id,
            'admission_id' => $admission->id,
            'old_campus_id' => $oldCampusId,
            'new_campus_id' => $campus->id,
            'source_folder' => $sourceDir,
            'target_folder' => $targetDir,
            ...$counts,
        ]);

        return $counts;
    }

    /**
     * Revierte un cambio de núcleo registrado.
     *
     * Normal solo si nada cambió después; forzado requiere revisión manual y no
     * sobrescribe ni pierde `en_revision`.
     */
    public function rollbackCampusMove(CampusMoveOperation $operation, ?User $actor, bool $force): void
    {
        abort_unless($operation->type === Permission::AdmissionsMoveCampus->value, 422, 'Operación no revertible.');
        abort_unless($operation->status === 'applied', 422, 'La operación ya fue revertida.');
        abort_if($operation->admission_id === null, 422, 'Operación sin expediente.');

        $admission = Admission::query()->withoutGlobalScope('campus')->findOrFail($operation->admission_id);
        $snapshot = $operation->snapshot['state'] ?? [];

        if (! $force && ! $this->nucleoMoveNothingChangedAfter($operation, $admission)) {
            abort(422, 'El expediente cambió después de la operación; usa rollback forzado con revisión manual.');
        }

        $userId = $operation->user_id ?? $snapshot['user']['id'] ?? null;
        $oldCampusId = $snapshot['admission']['campus_id'] ?? $operation->old_campus_id;
        $disk = $this->disk();

        DB::transaction(function () use ($operation, $admission, $snapshot, $userId, $oldCampusId, $disk, $actor, $force): void {
            $admission->update(['campus_id' => $oldCampusId]);

            if ($userId !== null) {
                User::withoutGlobalScope('campus')->whereKey($userId)->update(['campus_id' => $snapshot['user']['campus_id'] ?? null]);
            }

            foreach ($snapshot['profiles'] ?? [] as $profile) {
                StudentProfile::withoutGlobalScope('campus')->whereKey($profile['id'])->update(['campus_id' => $profile['campus_id'] ?? null]);
            }

            foreach ($snapshot['documents'] ?? [] as $document) {
                AdmissionDocument::query()->whereKey($document['id'])->update(['path' => $document['path']]);
            }

            foreach ($snapshot['revisions'] ?? [] as $revision) {
                AdmissionDocumentRevision::query()->whereKey($revision['id'])->update(['path' => $revision['path']]);
            }

            // Rollback no-solape para movimientos no fusionados. `en_revision` no se toca.
            $merged = $operation->post_snapshot['merged'] ?? false;
            $sourceFolder = $operation->snapshot['source_folder'] ?? null;
            $targetFolder = $operation->snapshot['target_folder'] ?? null;

            if (! $merged && is_string($sourceFolder) && is_string($targetFolder)
                && $disk->exists($targetFolder) && ! $disk->exists($sourceFolder)) {
                $this->moveDirectory($disk, $targetFolder, $sourceFolder);
            }

            $operation->update([
                'status' => 'rolled_back',
                'forced' => $force,
                'rolled_back_at' => now(),
                'rolled_back_by' => $actor?->id,
            ]);

            $this->audit->log('Cambio de núcleo revertido', [
                'actor_id' => $actor?->id,
                'operation_id' => $operation->id,
                'admission_id' => $admission->id,
                'forced' => $force,
            ]);
        });
    }

    /**
     * Normal rollback requiere que nada haya cambiado después.
     */
    private function nucleoMoveNothingChangedAfter(CampusMoveOperation $operation, Admission $admission): bool
    {
        $post = $operation->post_snapshot['state'] ?? null;

        if ($post === null) {
            return false;
        }

        $admission->refresh();
        $userId = $operation->user_id;
        $user = $userId !== null ? User::withoutGlobalScope('campus')->whereKey($userId)->first() : null;
        $user?->refresh();

        return $this->nucleoMoveSnapshot($admission, $user) == $post;
    }

    /**
     * Moves a whole folder to trash, without physical deletion.
     * Mueve una carpeta completa a la papelera, sin borrado físico.
     *
     * Record/trash movement rule / Regla de movimiento a papelera:
     * soft-delete DB rows and move physical files to trash folder; keep original paths
     * for restore; no permanent delete here.
     * Hace soft-delete de filas BD y mueve archivos físicos a papelera; conserva rutas
     * originales para restaurar; aquí no hay borrado permanente.
     */
    public function trashFolder(Admission $admission, ?User $actor): void
    {
        $digits = preg_replace('/\D+/', '', $admission->id_number) ?? '';
        $formatted = $admission->formattedIdNumber();
        $dir = $this->legacyDirectory($admission, $digits);
        $disk = $this->disk();
        $nucleoId = (int) ($admission->campus_id ?? 1);
        $trash = $this->root().'/'.$nucleoId.'/papelera/'.now()->format('YmdHis').'_'.$formatted;

        // `admission_documents.path` puede apuntar a carpetas legacy no reconstruibles.
        if (! $disk->exists($dir)) {
            $fromDocument = AdmissionDocument::query()
                ->where('admission_id', $admission->id)
                ->orderBy('id')
                ->value('path');

            if (is_string($fromDocument) && $fromDocument !== '') {
                $parts = explode('/', $fromDocument);
                if (count($parts) > 1) {
                    $candidate = implode('/', array_slice($parts, 0, -1));
                    if ($disk->exists($candidate)) {
                        $dir = $candidate;
                    }
                }
            }
        }

        if (! $disk->exists($dir) && $disk->exists($this->root().'/'.$admission->code)) {
            $dir = $this->root().'/'.$admission->code;
        }

        $hadPhysical = $disk->exists($dir);
        $physicalMoved = false;

        if ($hadPhysical && $dir !== $trash) {
            $physicalMoved = $this->moveDirectory($disk, $dir, $trash);
        }

        // Snapshot original para poder restaurar `admission_documents` + `admission_document_revisions`.
        $documents = AdmissionDocument::query()
            ->where('admission_id', $admission->id)
            ->whereNull('deleted_at')
            ->get();
        $revisions = AdmissionDocumentRevision::query()
            ->where('admission_id', $admission->id)
            ->whereNull('deleted_at')
            ->get();

        // Soft-delete: `admissions` + `admission_documents` + revisiones; restaurable.
        $now = now();

        foreach ($documents as $document) {
            $originalPath = (string) $document->path;
            $rewritten = $physicalMoved && str_starts_with($originalPath, $dir.'/')
                ? $trash.'/'.Str::of($originalPath)->after($dir.'/')->toString()
                : $originalPath;

            $document->forceFill([
                'trash_original_path' => $originalPath,
                'path' => $rewritten,
                'deleted_at' => $now,
            ])->save();
        }

        foreach ($revisions as $revision) {
            $originalPath = (string) $revision->path;
            $rewritten = $physicalMoved && str_starts_with($originalPath, $dir.'/')
                ? $trash.'/'.Str::of($originalPath)->after($dir.'/')->toString()
                : $originalPath;

            $revision->forceFill([
                'trash_original_path' => $originalPath,
                'path' => $rewritten,
                'deleted_at' => $now,
            ])->save();
        }

        $admission->forceFill([
            'trash_original_folder' => $dir,
            'trash_folder' => $physicalMoved ? $trash : null,
        ])->save();
        $admission->delete();

        $this->audit->log('Carpeta documental movida a papelera', [
            'actor_id' => $actor?->id,
            'admission_id' => $admission->id,
            'folder' => $dir,
            'trash' => $physicalMoved ? $trash : null,
            'physical' => $hadPhysical && $physicalMoved,
            'soft_deleted_at' => $now->toISOString(),
            'formatted_id_number' => $formatted,
            'campus_id' => $nucleoId,
            'retention_days' => $this->trashRetentionDays(),
            'documents_count' => $documents->count(),
            'revisions_count' => $revisions->count(),
        ]);
    }

    /**
     * Restaura un expediente desde la papelera.
     *
     * Deshace el soft-delete de `admissions`, `admission_documents` y
     * `admission_document_revisions`, y devuelve los archivos físicos a su
     * carpeta original. Las colisiones NO sobrescriben: el archivo que ya
     * exista se conserva moviéndolo a `.../en_revision`. Los registros cuyo
     * archivo físico no se pueda restaurar se listan en `missing`.
     *
     * @return array{restored_documents: int, restored_revisions: int, restored_files: int, collided: int, missing: array<int, string>, folder: string}
     */
    public function restoreFolder(Admission $admission, ?User $actor): array
    {
        $disk = $this->disk();
        $trashFolder = $admission->trash_folder;
        $originalFolder = $admission->trash_original_folder;
        $destination = $originalFolder !== null && $originalFolder !== ''
            ? $originalFolder
            : $this->admissionDirectory($admission);

        // `admissions/{campus_id}/E-84512367` — colisión a `.../en_revision`, sin sobrescribir.
        $collisionRoot = $destination.'/en_revision';

        $restoredFiles = 0;
        $collided = 0;
        $physicalMissing = [];

        if ($trashFolder !== null && $trashFolder !== '' && $disk->exists($trashFolder)) {
            foreach ($disk->allFiles($trashFolder) as $path) {
                $relative = Str::of($path)->after($trashFolder.'/')->toString();
                $target = $destination.'/'.$relative;

                if ($disk->exists($target)) {
                    $this->quarantineFile($disk, $target, $collisionRoot.'/'.$relative);
                    $collided++;
                }

                $disk->makeDirectory(dirname($target));

                if ($disk->move($path, $target)) {
                    $restoredFiles++;
                } else {
                    $physicalMissing[] = $target;
                }
            }

            $disk->deleteDirectory($trashFolder);
        }

        $documents = AdmissionDocument::withTrashed()
            ->where('admission_id', $admission->id)
            ->get();
        $revisions = AdmissionDocumentRevision::withTrashed()
            ->where('admission_id', $admission->id)
            ->get();

        $missing = $physicalMissing;

        DB::transaction(function () use ($admission, $documents, $revisions, $trashFolder, $destination, $disk, &$missing): void {
            foreach ($documents as $document) {
                $path = $this->restoredPath(
                    $document->trash_original_path,
                    (string) $document->path,
                    $trashFolder,
                    $destination,
                );

                $document->forceFill([
                    'path' => $path,
                    'trash_original_path' => null,
                    'deleted_at' => null,
                ])->save();

                if (! $disk->exists($path)) {
                    $missing[] = $path;
                }
            }

            foreach ($revisions as $revision) {
                $path = $this->restoredPath(
                    $revision->trash_original_path,
                    (string) $revision->path,
                    $trashFolder,
                    $destination,
                );

                $revision->forceFill([
                    'path' => $path,
                    'trash_original_path' => null,
                    'deleted_at' => null,
                ])->save();

                if (! $disk->exists($path)) {
                    $missing[] = $path;
                }
            }

            $admission->forceFill([
                'trash_original_folder' => null,
                'trash_folder' => null,
                'deleted_at' => null,
            ])->save();
        });

        $missing = array_values(array_unique($missing));

        $this->audit->log('Carpeta documental restaurada de la papelera', [
            'actor_id' => $actor?->id,
            'admission_id' => $admission->id,
            'folder' => $destination,
            'original_folder' => $originalFolder,
            'trash' => $trashFolder,
            'restored_files' => $restoredFiles,
            'restored_documents' => $documents->count(),
            'restored_revisions' => $revisions->count(),
            'collided' => $collided,
            'missing' => $missing,
        ]);

        return [
            'restored_documents' => $documents->count(),
            'restored_revisions' => $revisions->count(),
            'restored_files' => $restoredFiles,
            'collided' => $collided,
            'missing' => $missing,
            'folder' => $destination,
        ];
    }

    /**
     * List of records in trash with days remaining before purge.
     * Lista de expedientes en papelera con días restantes antes de la purga.
     *
     * @return array<int, array<string, mixed>>
     */
    public function trashList(?int $nucleoId, bool $crossCampus): array
    {
        $disk = $this->disk();
        $retentionDays = $this->trashRetentionDays();

        $query = Admission::query()
            ->withoutGlobalScope('campus')
            ->onlyTrashed()
            ->with('campus:id,code,name')
            ->orderByDesc('deleted_at')
            ->orderByDesc('id');

        if (! $crossCampus) {
            $query->where('campus_id', $nucleoId);
        }

        return $query->get()
            ->map(function (Admission $admission) use ($disk, $retentionDays): array {
                $deletedAt = $admission->deleted_at;
                $daysInTrash = $deletedAt !== null ? (int) $deletedAt->diffInDays(now()) : 0;
                $expiresAt = $deletedAt !== null ? $deletedAt->copy()->addDays($retentionDays) : null;

                $trashFolder = $admission->trash_folder;
                $originalFolder = $admission->trash_original_folder;

                $documentsCount = AdmissionDocument::withTrashed()
                    ->where('admission_id', $admission->id)
                    ->count();
                $revisionsCount = AdmissionDocumentRevision::withTrashed()
                    ->where('admission_id', $admission->id)
                    ->count();

                $physicalPresent = $trashFolder !== null && $trashFolder !== ''
                    ? $disk->exists($trashFolder)
                    : false;

                // `missing`: registros sin archivo físico restaurable en papelera.
                $missing = ! $physicalPresent
                    && ($trashFolder !== null && $trashFolder !== ''
                        || ($originalFolder !== null && $originalFolder !== '' && ! $disk->exists($originalFolder)));

                return [
                    'id' => $admission->id,
                    'code' => $admission->code,
                    'applicant' => $admission->fullName(),
                    'formatted_id_number' => $admission->formattedIdNumber(),
                    'id_number' => $admission->id_number,
                    'campus_id' => (int) $admission->campus_id,
                    'campus' => $admission->campus
                        ? $admission->campus->code.' · '.$admission->campus->name
                        : null,
                    'deleted_at' => $deletedAt?->toISOString(),
                    'original_folder' => $originalFolder,
                    'trash_folder' => $trashFolder,
                    'documents_count' => $documentsCount,
                    'revisions_count' => $revisionsCount,
                    'physical_present' => $physicalPresent,
                    'missing' => $missing,
                    'retention_days' => $retentionDays,
                    'days_in_trash' => $daysInTrash,
                    'days_remaining' => max(0, $retentionDays - $daysInTrash),
                    'expires_at' => $expiresAt?->toISOString(),
                    'expired' => $expiresAt !== null && $expiresAt->isPast(),
                    'folders' => $this->recordFolders($admission, true),
                ];
            })
            ->all();
    }

    /**
     * Trash history: moves, restores and purges in `system_logs`.
     * Historial de papelera: altas, restauraciones y purgas en `system_logs`.
     *
     * @return array<int, array<string, mixed>>
     */
    public function trashHistory(int $limit = 100): array
    {
        return DB::table('system_logs')
            ->where(static function ($query): void {
                $query->where('message', 'like', '%papelera%')
                    ->orWhere('message', 'like', '%Papelera%')
                    ->orWhere('message', 'like', '%_papelera%')
                    ->orWhere('message', 'like', '%restaurada%');
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(static function ($row): array {
                $context = [];

                if (isset($row->context) && is_string($row->context)) {
                    $decoded = json_decode($row->context, true);
                    $context = is_array($decoded) ? $decoded : [];
                }

                return [
                    'id' => $row->id,
                    'message' => $row->message,
                    'level' => $row->level ?? 'info',
                    'context' => $context,
                    'created_at' => $row->created_at,
                ];
            })
            ->all();
    }

    /**
     * Purga permanente de expedientes en papelera con más de N días.
     *
     * Elimina `admissions` + `admission_documents` + `admission_document_revisions`
     * (force delete) y la carpeta física de papelera. Audita cada purga.
     *
     * @return array{purged: int, retention_days: int, cutoff: string}
     */
    public function purgeTrashed(?int $retentionDays = null, ?User $actor = null): array
    {
        $retentionDays ??= $this->trashRetentionDays();
        $cutoff = now()->subDays($retentionDays);

        $disk = $this->disk();

        $trashed = Admission::query()
            ->withoutGlobalScope('campus')
            ->onlyTrashed()
            ->where('deleted_at', '<=', $cutoff)
            ->get();

        $purged = 0;

        foreach ($trashed as $admission) {
            $trashFolder = $admission->trash_folder;

            DB::transaction(function () use ($admission): void {
                AdmissionDocument::withTrashed()
                    ->where('admission_id', $admission->id)
                    ->get()
                    ->each(static fn (AdmissionDocument $document): ?bool => $document->forceDelete());

                AdmissionDocumentRevision::withTrashed()
                    ->where('admission_id', $admission->id)
                    ->get()
                    ->each(static fn (AdmissionDocumentRevision $revision): ?bool => $revision->forceDelete());

                $admission->forceDelete();
            });

            if ($trashFolder !== null && $trashFolder !== '' && $disk->exists($trashFolder)) {
                $disk->deleteDirectory($trashFolder);
            }

            $this->audit->log('Expediente purgado de la papelera', [
                'actor_id' => $actor?->id,
                'admission_id' => $admission->id,
                'formatted_id_number' => $admission->formattedIdNumber(),
                'campus_id' => (int) $admission->campus_id,
                'trash' => $trashFolder,
                'deleted_at' => $admission->deleted_at?->toISOString(),
                'retention_days' => $retentionDays,
            ]);

            $purged++;
        }

        return [
            'purged' => $purged,
            'retention_days' => $retentionDays,
            'cutoff' => $cutoff->toISOString(),
        ];
    }

    /**
     * Permanently purges a single trash record + its physical folder.
     * Purga permanente de un único expediente en papelera + su carpeta física.
     */
    public function purgeAdmission(Admission $admission, ?User $actor): void
    {
        $trashFolder = $admission->trash_folder;
        $disk = $this->disk();

        DB::transaction(function () use ($admission): void {
            AdmissionDocument::withTrashed()
                ->where('admission_id', $admission->id)
                ->get()
                ->each(static fn (AdmissionDocument $document): ?bool => $document->forceDelete());

            AdmissionDocumentRevision::withTrashed()
                ->where('admission_id', $admission->id)
                ->get()
                ->each(static fn (AdmissionDocumentRevision $revision): ?bool => $revision->forceDelete());

            $admission->forceDelete();
        });

        if ($trashFolder !== null && $trashFolder !== '' && $disk->exists($trashFolder)) {
            $disk->deleteDirectory($trashFolder);
        }

        $this->audit->log('Expediente purgado de la papelera', [
            'actor_id' => $actor?->id,
            'admission_id' => $admission->id,
            'formatted_id_number' => $admission->formattedIdNumber(),
            'campus_id' => (int) $admission->campus_id,
            'trash' => $trashFolder,
            'deleted_at' => $admission->deleted_at?->toISOString(),
        ]);
    }

    /**
     * Carpeta física del expediente `admissions/{campus_id}/E-84512367`.
     */
    /**
     * Lists files grouped by subfolder for an admission/student record.
     * Lista archivos agrupados por subcarpeta para un expediente de admisión/estudiante.
     *
     * @return array<int, array{name: string, path: string, files: array<int, array<string, mixed>>}>
     */
    public function recordFolders(Admission $admission, bool $trashed = false): array
    {
        $disk = $this->disk();
        $dirs = [];

        if ($trashed) {
            $trashFolder = $admission->trash_folder;
            if (is_string($trashFolder) && $trashFolder !== '' && $disk->exists($trashFolder)) {
                $dirs[] = $trashFolder;
            }

            $original = $admission->trash_original_folder;
            if (is_string($original) && $original !== '' && $disk->exists($original)) {
                $dirs[] = $original;
            }
        } else {
            $candidates = [
                AdmissionRecordStorage::admissionDirectory($admission),
                AdmissionRecordStorage::studentDirectory($admission),
                $this->legacyDirectory($admission, preg_replace('/\D+/', '', $admission->id_number) ?? ''),
            ];

            foreach ($candidates as $dir) {
                if ($dir !== '' && $disk->exists($dir)) {
                    $dirs[] = $dir;
                }
            }
        }

        $dirs = array_values(array_unique($dirs));
        $folders = [];
        $seenPaths = [];

        // EN: Map DB documents/revisions by path so folder files can expose move/download/review actions.
        // ES: Mapea documentos/revisiones BD por ruta para exponer acciones de mover/descargar/revisión.
        $documentsByPath = $admission->relationLoaded('documents')
            ? $admission->documents->keyBy('path')
            : collect();
        $revisionsByPath = $admission->relationLoaded('revisions')
            ? $admission->revisions->keyBy('path')
            : collect();

        foreach ($dirs as $dir) {
            $isStudentDir = str_starts_with($dir, $this->studentRoot().'/') || str_contains($dir, '/estudiantes/sede/');

            foreach (['expediente', 'constancias'] as $sub) {
                $subPath = $dir.'/'.$sub;
                $files = $this->filesInDirectory($disk, $subPath, $seenPaths, true, $trashed, $admission, $documentsByPath, $revisionsByPath);
                if ($files !== [] || $isStudentDir) {
                    $this->appendFolder($folders, $sub, $subPath, $files);
                }
            }

            $rootFiles = $this->filesInDirectory($disk, $dir, $seenPaths, false, $trashed, $admission, $documentsByPath, $revisionsByPath);
            if ($rootFiles !== []) {
                $this->appendFolder($folders, basename($dir), $dir, $rootFiles);
            }

            foreach ($disk->directories($dir) as $child) {
                $name = basename($child);
                if (in_array($name, ['expediente', 'constancias'], true)) {
                    continue;
                }
                $files = $this->filesInDirectory($disk, $child, $seenPaths, true, $trashed, $admission, $documentsByPath, $revisionsByPath);
                if ($files !== []) {
                    $this->appendFolder($folders, $name, $child, $files);
                }
            }
        }

        // EN: Expose DB revisions not already present as physical files (keeps approve/reject/retry in the tree).
        // ES: Expone revisiones BD no presentes como archivos físicos (mantiene aprobar/rechazar/reintentar en el árbol).
        if ($admission->relationLoaded('revisions') && $admission->revisions->isNotEmpty()) {
            $revisionFiles = [];

            foreach ($admission->revisions as $revision) {
                $path = (string) $revision->path;
                if ($path !== '' && isset($seenPaths[$path])) {
                    continue;
                }

                $name = basename($path !== '' ? $path : 'revision-'.$revision->type);
                $size = (int) $revision->size;

                $revisionFiles[] = [
                    'id' => null,
                    'name' => $name,
                    'original_name' => $revision->original_name,
                    'path' => $path,
                    'size' => $size,
                    'human_size' => $this->humanSize($size),
                    'type' => (string) $revision->type,
                    'type_label' => $revision->typeLabel(),
                    'status' => (string) $revision->status,
                    'status_label' => $revision->statusLabel(),
                    'is_previewable' => $revision->isPreviewable(),
                    'view_url' => route('admin.document-directory.preview', ['path' => $path], false),
                    'preview_url' => route('admin.document-directory.preview', ['path' => $path], false),
                    'download_url' => route('admin.document-directory.download', ['path' => $path], false),
                    'document_id' => null,
                    'can_move' => false,
                    'revision_id' => $revision->id,
                    'notes' => $revision->notes,
                    'reviewed_at' => $revision->reviewed_at?->format('d/m/Y H:i'),
                    'approve_url' => route('admin.document-directory.revisions.approve', ['revision' => $revision->id]),
                    'reject_url' => route('admin.document-directory.revisions.reject', ['revision' => $revision->id]),
                    'retry_url' => route('admin.document-directory.revisions.retry', ['revision' => $revision->id]),
                ];
            }

            if ($revisionFiles !== []) {
                $this->appendFolder($folders, 'en_revision', ($dirs[0] ?? AdmissionRecordStorage::studentDirectory($admission)).'/en_revision', $revisionFiles);
            }
        }

        // EN: For approved/student records show canonical subfolders even when empty; for applicants keep real folders only.
        // ES: Para expedientes estudiantiles muestra subcarpetas canónicas aunque estén vacías; para aspirantes solo carpetas reales.
        if ($folders === []) {
            $studentDir = AdmissionRecordStorage::studentDirectory($admission);
            $hasStudentDir = $disk->exists($studentDir);
            $isStudentLocation = collect($dirs)->contains(fn (string $dir): bool => str_starts_with($dir, $this->studentRoot().'/') || str_contains($dir, '/estudiantes/sede/'));

            if ($hasStudentDir || $isStudentLocation) {
                $folders[] = [
                    'name' => 'expediente',
                    'path' => AdmissionRecordStorage::studentExpedienteDirectory($admission),
                    'files' => [],
                ];
                $folders[] = [
                    'name' => 'constancias',
                    'path' => AdmissionRecordStorage::studentConstanciasDirectory($admission),
                    'files' => [],
                ];
            }
        }

        return array_values($folders);
    }

    /**
     * @param  array<string, bool>  $seenPaths
     * @param  Collection<string, AdmissionDocument>  $documentsByPath
     * @return array<int, array<string, mixed>>
     */
    /**
     * @param  array<string, bool>  $seenPaths
     * @param  Collection<string, AdmissionDocument>  $documentsByPath
     * @param  Collection<string, AdmissionDocumentRevision>  $revisionsByPath
     * @return array<int, array<string, mixed>>
     */
    private function filesInDirectory(Filesystem $disk, string $dir, array &$seenPaths, bool $recursive = true, bool $allowTrash = false, ?Admission $admission = null, $documentsByPath = null, $revisionsByPath = null): array
    {
        if ($dir === '' || ! $disk->exists($dir)) {
            return [];
        }

        $paths = $recursive ? $disk->allFiles($dir) : $disk->files($dir);
        $files = [];
        $documentsByPath ??= collect();
        $revisionsByPath ??= collect();

        foreach ($paths as $path) {
            if (isset($seenPaths[$path]) || (! $allowTrash && $this->isTrashPath($path))) {
                continue;
            }

            $seenPaths[$path] = true;
            $files[] = $this->filePayload($disk, $path, $admission, $documentsByPath->get($path), $revisionsByPath->get($path));
        }

        usort($files, static fn (array $a, array $b): int => strcmp((string) $a['name'], (string) $b['name']));

        return $files;
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * @return array<string, mixed>
     */
    private function filePayload(Filesystem $disk, string $path, ?Admission $admission = null, ?AdmissionDocument $document = null, ?AdmissionDocumentRevision $revision = null): array
    {
        $name = basename($path);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $size = $disk->exists($path) ? (int) $disk->size($path) : (int) ($document?->size ?? $revision?->size ?? 0);
        $type = $document?->type ?? $revision?->type ?? $this->inferDocumentTypeFromPath($path);
        $status = $document?->status ?? $revision?->status;

        return [
            'id' => $document?->id ?? $revision?->id,
            'name' => $name,
            'original_name' => $document?->original_name ?? $revision?->original_name ?? $name,
            'path' => $path,
            'size' => $size,
            'human_size' => $this->humanSize($size),
            'type' => $type,
            'type_label' => $document
                ? (AdmissionDocumentType::tryFrom((string) $document->type)?->label() ?? (string) $document->type)
                : ($revision
                    ? $revision->typeLabel()
                    : $this->inferDocumentTypeLabel($type, $name)),
            'status' => $status,
            'status_label' => $document
                ? (AdmissionDocumentStatus::tryFrom((string) $document->status)?->label() ?? (string) $document->status)
                : ($revision ? $revision->statusLabel() : null),
            'is_previewable' => in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true),
            'view_url' => route('admin.document-directory.preview', ['path' => $path], false),
            'preview_url' => route('admin.document-directory.preview', ['path' => $path], false),
            'download_url' => route('admin.document-directory.download', ['path' => $path], false),
            'document_id' => $document?->id,
            'can_move' => $document !== null && $admission !== null,
            'revision_id' => $revision?->id,
            'notes' => $revision?->notes,
            'reviewed_at' => $revision?->reviewed_at?->format('d/m/Y H:i'),
            'approve_url' => $revision ? route('admin.document-directory.revisions.approve', ['revision' => $revision->id]) : null,
            'reject_url' => $revision ? route('admin.document-directory.revisions.reject', ['revision' => $revision->id]) : null,
            'retry_url' => $revision ? route('admin.document-directory.revisions.retry', ['revision' => $revision->id]) : null,
        ];
    }

    /**
     * Infer a document type key from a file path/name.
     * Infiere la clave de tipo documental desde la ruta/nombre del archivo.
     */
    private function inferDocumentTypeFromPath(string $path): string
    {
        $name = strtolower(basename($path));

        foreach (AdmissionDocumentType::cases() as $type) {
            if (str_contains($name, $type->value)) {
                return $type->value;
            }
        }

        return 'documento';
    }

    /**
     * Infer a human label for a file when no DB document exists.
     * Infiere una etiqueta legible para un archivo sin registro en BD.
     */
    private function inferDocumentTypeLabel(string $type, string $name): string
    {
        $enum = AdmissionDocumentType::tryFrom($type);

        if ($enum !== null) {
            return $enum->label();
        }

        return str($name)->beforeLast('.')->replace(['-', '_'], ' ')->title()->toString();
    }

    /**
     * @param  array<int, array{name: string, path: string, files: array<int, array<string, mixed>>}>  $folders
     * @param  array<int, array<string, mixed>>  $files
     */
    private function appendFolder(array &$folders, string $name, string $path, array $files): void
    {
        foreach ($folders as $index => $folder) {
            if ($folder['name'] === $name) {
                $existing = array_column($folders[$index]['files'], 'path');
                foreach ($files as $file) {
                    if (! in_array($file['path'], $existing, true)) {
                        $folders[$index]['files'][] = $file;
                        $existing[] = $file['path'];
                    }
                }

                return;
            }
        }

        $folders[] = [
            'name' => $name,
            'path' => $path,
            'files' => $files,
        ];
    }

    private function humanSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }

    public function admissionDirectory(Admission $admission): string
    {
        $disk = $this->disk();
        $campusId = (int) ($admission->campus_id ?? 1);
        $formatted = $admission->formattedIdNumber();
        $digits = preg_replace('/\D+/', '', $admission->id_number) ?? '';

        $candidates = [
            AdmissionRecordStorage::admissionDirectory($admission),
            AdmissionRecordStorage::studentDirectory($admission),
            $this->root().'/'.$campusId.'/'.$formatted,
            $this->root().'/'.$campusId.'/'.$digits,
            'admissions/'.$campusId.'/'.$formatted,
            'admissions/'.$campusId.'/'.$digits,
            'admissions/'.$digits,
            'documentos/admissions/'.$campusId.'/'.$digits,
        ];

        foreach ($candidates as $candidate) {
            if ($candidate !== '' && $disk->exists($candidate)) {
                return $candidate;
            }
        }

        // EN: Default to new institutional admission folder. | ES: Por defecto usa la carpeta institucional nueva.
        return AdmissionRecordStorage::admissionDirectory($admission);
    }

    /**
     * Calcula la ruta restaurada de un documento.
     */
    private function restoredPath(?string $originalPath, string $currentPath, ?string $trashFolder, string $destination): string
    {
        $path = $originalPath !== null && $originalPath !== '' ? $originalPath : $currentPath;

        // Si sigue apuntando dentro de papelera, reasigna a la carpeta restaurada.
        if ($trashFolder !== null && $trashFolder !== '' && str_starts_with($path, $trashFolder.'/')) {
            $path = $destination.'/'.Str::of($path)->after($trashFolder.'/')->toString();
        }

        return $path;
    }

    public function discard(string $path, ?User $actor): void
    {
        $this->assertSafePath($path);
        abort_unless($this->storage->exists($path), 404, 'El archivo ya no existe.');

        $documents = AdmissionDocument::query()->where('path', $path)->with('admission')->get();
        $revisions = AdmissionDocumentRevision::query()->where('path', $path)->with('admission')->get();

        $this->storage->delete($path);

        AdmissionDocument::query()->where('path', $path)->forceDelete();
        AdmissionDocumentRevision::query()->where('path', $path)->forceDelete();

        $diskName = implode(',', $this->storage->writeDisks());
        $actorLabel = $actor?->name ?? 'Sistema automático';
        $occurredAt = now()->toISOString();

        // EN: Audit one immutable entry per removed document/revision with full traceability.
        // ES: Audita una entrada inmutable por documento/revisión eliminado con trazabilidad completa.
        foreach ($documents as $document) {
            $this->audit->log('Documento de admisión/estudiante eliminado de inmediato', [
                'actor_id' => $actor?->id,
                'actor' => $actorLabel,
                'admission_id' => $document->admission_id,
                'admission_code' => $document->admission?->code,
                'national_id' => $document->admission?->formattedIdNumber(),
                'applicant_name' => $document->admission?->fullName(),
                'document_type' => $document->typeLabel(),
                'document_type_key' => $document->type,
                'original_name' => $document->original_name,
                'path' => $path,
                'disk' => $diskName,
                'deleted_at' => $occurredAt,
            ], 'warning');
        }

        foreach ($revisions as $revision) {
            $this->audit->log('Documento de admisión/estudiante eliminado de inmediato', [
                'actor_id' => $actor?->id,
                'actor' => $actorLabel,
                'admission_id' => $revision->admission_id,
                'admission_code' => $revision->admission?->code,
                'national_id' => $revision->admission?->formattedIdNumber(),
                'applicant_name' => $revision->admission?->fullName(),
                'document_type' => $revision->typeEnum()->label(),
                'document_type_key' => $revision->type,
                'original_name' => $revision->original_name,
                'path' => $path,
                'disk' => $diskName,
                'revision' => true,
                'deleted_at' => $occurredAt,
            ], 'warning');
        }

        if ($documents->isEmpty() && $revisions->isEmpty()) {
            $this->audit->log('Documento eliminado permanentemente del directorio', [
                'actor_id' => $actor?->id,
                'actor' => $actorLabel,
                'path' => $path,
                'disk' => $diskName,
                'deleted_at' => $occurredAt,
            ], 'warning');
        }
    }

    /**
     * Adjunta un archivo en cuarentena o huérfano a un expediente.
     */
    public function apply(string $path, Admission $admission, string $type, ?User $actor): void
    {
        $this->assertSafePath($path);

        $documentType = AdmissionDocumentType::tryFrom($type);
        abort_if($documentType === null, 422, 'El tipo de documento no es válido.');

        $disk = $this->disk();
        abort_unless($disk->exists($path), 404, 'El archivo ya no existe.');

        // `admissions/{campus_id}/E-84512367`, con fallback a la cédula sin formato.
        $destination = $this->admissionDirectory($admission).'/'.$type.'/'.basename($path);
        abort_if($disk->exists($destination), 422, 'Ya existe un archivo con ese nombre en el expediente destino.');

        $disk->move($path, $destination);

        $existing = AdmissionDocument::query()
            ->where('admission_id', $admission->id)
            ->where('type', $type)
            ->first();

        $attributes = [
            'path' => $destination,
            'original_name' => basename($path),
            'mime_type' => $disk->mimeType($destination),
            'size' => (int) $disk->size($destination),
            'status' => AdmissionDocumentStatus::Pendiente->value,
        ];

        if ($existing !== null) {
            $previous = (string) $existing->path;
            if ($disk->exists($previous)) {
                $disk->move(
                    $previous,
                    $this->orphansTrashPath().'/'.now()->format('YmdHis').'_'.basename($previous),
                );
            }

            $existing->update($attributes);
        } else {
            $admission->documents()->create(['type' => $type, ...$attributes]);
        }

        $this->audit->log('Documento aplicado a un expediente', [
            'actor_id' => $actor?->id,
            'admission_id' => $admission->id,
            'type' => $type,
            'path' => $destination,
        ]);
    }

    /**
     * Snapshot mínimo para historial y rollback de cambio de núcleo.
     *
     * @return array<string, mixed>
     */
    private function nucleoMoveSnapshot(Admission $admission, ?User $user): array
    {
        return [
            'admission' => [
                'id' => $admission->id,
                'campus_id' => $admission->campus_id !== null ? (int) $admission->campus_id : null,
                'updated_at' => $admission->updated_at?->toISOString(),
            ],
            'user' => $user !== null ? [
                'id' => $user->id,
                'campus_id' => $user->campus_id !== null ? (int) $user->campus_id : null,
                'updated_at' => $user->updated_at?->toISOString(),
            ] : null,
            'profiles' => $user !== null
                ? StudentProfile::withoutGlobalScope('campus')
                    ->where('user_id', $user->id)
                    ->orderBy('id')
                    ->get(['id', 'campus_id', 'updated_at'])
                    ->map(static fn (StudentProfile $profile): array => [
                        'id' => $profile->id,
                        'campus_id' => $profile->campus_id !== null ? (int) $profile->campus_id : null,
                        'updated_at' => $profile->updated_at?->toISOString(),
                    ])->all()
                : [],
            'documents' => AdmissionDocument::query()
                ->where('admission_id', $admission->id)
                ->orderBy('id')
                ->get(['id', 'path', 'updated_at'])
                ->map(static fn (AdmissionDocument $document): array => [
                    'id' => $document->id,
                    'path' => (string) $document->path,
                    'updated_at' => $document->updated_at?->toISOString(),
                ])->all(),
            'revisions' => AdmissionDocumentRevision::query()
                ->where('admission_id', $admission->id)
                ->orderBy('id')
                ->get(['id', 'path', 'updated_at'])
                ->map(static fn (AdmissionDocumentRevision $revision): array => [
                    'id' => $revision->id,
                    'path' => (string) $revision->path,
                    'updated_at' => $revision->updated_at?->toISOString(),
                ])->all(),
        ];
    }

    /**
     * Mueve un directorio archivo por archivo, sin depender del driver Flysystem.
     */
    private function moveDirectory(Filesystem $disk, string $from, string $to): bool
    {
        if (! $disk->exists($from)) {
            return false;
        }

        foreach ($disk->allFiles($from) as $path) {
            $target = $to.'/'.Str::of($path)->after($from.'/')->toString();

            $disk->makeDirectory(dirname($target));
            $disk->move($path, $target);
        }

        $disk->deleteDirectory($from);

        return true;
    }

    /**
     * Valida que la ruta pertenezca al disco de admisiones y no escape del root.
     */
    public function assertSafePath(string $path): void
    {
        $roots = AdmissionRecordStorage::browsableRoots();

        $insideRoot = false;
        foreach ($roots as $root) {
            $root = trim((string) $root, '/');
            if ($root !== '' && (str_starts_with($path, $root.'/') || $path === $root)) {
                $insideRoot = true;

                break;
            }
        }

        abort_if(
            $path === '' || str_contains($path, '..') || ! $insideRoot,
            403,
            'Ruta de documento no válida.',
        );
    }

    /**
     * Verifica que la cédula nueva no esté ya en otro expediente.
     */
    private function assertUniqueNationalId(string $digits, int $ignoreAdmissionId, ?int $ignoreUserId): void
    {
        $exists = Admission::query()
            ->whereKeyNot($ignoreAdmissionId)
            ->get(['id_number'])
            ->contains(static fn (Admission $admission): bool => preg_replace('/\D+/', '', $admission->id_number) === $digits);

        abort_if($exists, 422, 'Ya existe un expediente con esa cédula.');

        $profile = StudentProfile::query()
            ->where('identity_document', $digits)
            ->when($ignoreUserId !== null, static fn ($query) => $query->where('user_id', '!=', $ignoreUserId))
            ->exists();

        abort_if($profile, 422, 'Ya existe un estudiante con esa cédula.');
    }

    /**
     * Compara los núcleos de dos expedientes.
     */
    private function assertSameNucleus(Admission $source, Admission $target): void
    {
        abort_if(
            $source->campus_id !== $target->campus_id,
            403,
            'Solo se pueden mover documentos entre expedientes del mismo núcleo.',
        );
    }

    /**
     * Directorio con el esquema actual: admissions/{campus_id}/{cedula}.
     */
    private function directory(Admission $admission, string $digits): string
    {
        $disk = $this->disk();
        $formatted = $admission->formattedIdNumber();
        $campusId = (int) ($admission->campus_id ?? 1);
        $prefix = AdmissionRecordStorage::identityPrefix($admission->nationality, $digits);

        $candidates = [
            AdmissionRecordStorage::admissionDirectory($admission),
            AdmissionRecordStorage::studentDirectory($admission),
            $this->root().'/'.$campusId.'/'.$prefix,
            $this->root().'/'.$campusId.'/'.$formatted,
            $this->root().'/'.$campusId.'/'.$digits,
            'admissions/'.$campusId.'/'.$formatted,
            'admissions/'.$campusId.'/'.$digits,
            'admissions/'.$formatted,
            'admissions/'.$digits,
            'documentos/admissions/'.$campusId.'/'.$formatted,
            'documentos/admissions/'.$campusId.'/'.$digits,
        ];

        foreach ($candidates as $candidate) {
            if ($candidate !== '' && $disk->exists($candidate)) {
                return $candidate;
            }
        }

        return AdmissionRecordStorage::admissionDirectory($admission);
    }

    private function legacyDirectory(Admission $admission, string $digits): string
    {
        return $this->directory($admission, $digits);
    }

    private function nucleoFromPath(string $path): ?int
    {
        $parts = explode('/', trim($path, '/'));
        $candidate = null;

        $roots = array_merge($this->roots(), [$this->studentRoot()]);

        foreach ($roots as $root) {
            $rootParts = explode('/', trim($root, '/'));
            $rootLength = count($rootParts);

            if (array_slice($parts, 0, $rootLength) === $rootParts) {
                $candidate = $parts[$rootLength] ?? null;

                break;
            }
        }

        // Supports estudiantes/sede/{campus_id}/... and private/estudiantes/sede/{campus_id}/...
        $normalized = $parts;
        if (($normalized[0] ?? '') === 'private') {
            array_shift($normalized);
        }

        if (! is_numeric($candidate) && ($normalized[0] ?? '') === 'estudiantes' && ($normalized[1] ?? '') === 'sede') {
            $candidate = $normalized[2] ?? null;
        }

        if (! is_numeric($candidate) && ($normalized[0] ?? '') === 'admisiones' && ($normalized[1] ?? '') === 'sede') {
            $candidate = $normalized[2] ?? null;
        }

        if (! is_numeric($candidate)) {
            return null;
        }

        return Campus::query()->whereKey((int) $candidate)->exists()
            ? (int) $candidate
            : null;
    }

    /**
     * Indica si una ruta pertenece a una carpeta de papelera (o huérfanos).
     */
    public function isTrashPath(string $path): bool
    {
        $segments = explode('/', $path);

        return in_array('papelera', $segments, true)
            || in_array('_papelera', $segments, true);
    }

    /**
     * Si el destino ya existe en disco, lo preserva en `en_revision` antes de mover.
     */
    private function quarantineIfExists(Filesystem $disk, string $path, string $expedienteDir): ?string
    {
        if (! $disk->exists($path)) {
            return null;
        }

        $relative = Str::of($path)->after($expedienteDir.'/')->toString();
        $quarantine = $expedienteDir.'/en_revision/'.now()->format('YmdHis').'/'.$relative;

        return $this->quarantineFile($disk, $path, $quarantine);
    }

    /**
     * Mueve un archivo a una ruta de cuarentena sin sobrescribir.
     */
    private function quarantineFile(Filesystem $disk, string $path, string $destination): string
    {
        $candidate = $destination;
        $attempt = 1;

        while ($disk->exists($candidate)) {
            $candidate = dirname($destination).'/'.$attempt.'_'.basename($destination);
            $attempt++;
        }

        $disk->makeDirectory(dirname($candidate));
        $disk->move($path, $candidate);

        return $candidate;
    }

    /**
     * Mueve un archivo a la papelera global y devuelve su nueva ruta.
     */
    private function moveToTrash(Filesystem $disk, string $path): string
    {
        $destination = $this->root().'/papelera/'.now()->format('YmdHis').'_'.basename($path);
        $candidate = $destination;
        $attempt = 1;

        while ($disk->exists($candidate)) {
            $candidate = dirname($destination).'/'.$attempt.'_'.basename($destination);
            $attempt++;
        }

        $disk->move($path, $candidate);

        return $candidate;
    }

    /**
     * Nombre seguro y único para una revisión: revision_{tipo}.{ext}.
     */
    private function revisionFileName(Filesystem $disk, string $targetDir, string $type, string $sourcePath): string
    {
        $extension = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION)) ?: 'pdf';
        $base = 'revision_'.$type;
        $candidate = $base.'.'.$extension;
        $attempt = 1;

        while ($disk->exists($targetDir.'/revision/'.$candidate)) {
            $candidate = $base.'_'.now()->format('YmdHis').'_'.$attempt.'.'.$extension;
            $attempt++;
        }

        return $candidate;
    }

    /**
     * Reemplaza el prefijo de las rutas de los documentos del expediente.
     */
    private function updateDocumentPaths(Admission $admission, string $fromPrefix, string $toPrefix): void
    {
        if ($fromPrefix === $toPrefix) {
            return;
        }

        AdmissionDocument::query()
            ->where('admission_id', $admission->id)
            ->get()
            ->each(function (AdmissionDocument $document) use ($fromPrefix, $toPrefix): void {
                $path = (string) $document->path;

                if (str_starts_with($path, $fromPrefix.'/')) {
                    $document->update([
                        'path' => $toPrefix.'/'.Str::of($path)->after($fromPrefix.'/')->toString(),
                    ]);
                }
            });
    }

    /**
     * Reemplaza el prefijo de las rutas de las revisiones del expediente.
     */
    private function updateRevisionPaths(Admission $admission, string $fromPrefix, string $toPrefix): void
    {
        if ($fromPrefix === $toPrefix) {
            return;
        }

        AdmissionDocumentRevision::query()
            ->where('admission_id', $admission->id)
            ->get()
            ->each(function (AdmissionDocumentRevision $revision) use ($fromPrefix, $toPrefix): void {
                $path = (string) $revision->path;

                if (str_starts_with($path, $fromPrefix.'/')) {
                    $revision->update([
                        'path' => $toPrefix.'/'.Str::of($path)->after($fromPrefix.'/')->toString(),
                    ]);
                }
            });
    }

    /**
     * Deshace un movimiento de archivo si la transacción falla después del disco.
     *
     * @param  array{from: string|null, to: string|null}  $moved
     */
    private function rollbackMovedFile(Filesystem $disk, array $moved): void
    {
        if ($moved['from'] === null || $moved['to'] === null) {
            return;
        }

        if ($disk->exists($moved['to']) && ! $disk->exists($moved['from'])) {
            $disk->move($moved['to'], $moved['from']);
        }
    }
}
