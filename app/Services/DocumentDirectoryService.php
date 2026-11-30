<?php

namespace App\Services;

use App\Enums\AdmissionDocumentStatus;
use App\Enums\AdmissionDocumentType;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\Nucleo;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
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
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Disco configurado para los documentos de admisión.
     */
    public function disk(): Filesystem
    {
        return Storage::disk((string) config('admissions.documents.disk'));
    }

    /**
     * Raíz lógica de los expedientes.
     */
    public function root(): string
    {
        return trim((string) config('admissions.documents.path'), '/');
    }

    /**
     * Los archivos del disco que no tienen registro en la BD.
     *
     * @return array<int, array{path: string, name: string, size: int, nucleo_id: int|null}>
     */
    public function orphans(?int $nucleoId): array
    {
        $disk = $this->disk();
        $root = $this->root();
        $prefixes = $nucleoId !== null
            ? [$root.'/'.$nucleoId.'/']
            : [$root.'/'];

        $known = AdmissionDocument::query()->pluck('path')->all();

        $files = [];
        foreach ($prefixes as $prefix) {
            foreach ($disk->allFiles($prefix) as $path) {
                if (in_array($path, $known, true)) {
                    continue;
                }

                $files[] = [
                    'path' => $path,
                    'name' => basename($path),
                    'size' => (int) $disk->size($path),
                    'nucleo_id' => $this->nucleoFromPath($path),
                ];
            }
        }

        return $files;
    }

    /**
     * Cambia la cédula de un expediente: carpeta, campos del solicitante y rutas.
     */
    public function correctCedula(Admission $admission, string $newIdNumber, ?User $actor): void
    {
        $newDigits = preg_replace('/\D+/', '', $newIdNumber) ?? '';
        $oldDigits = preg_replace('/\D+/', '', $admission->id_number) ?? '';

        abort_if($newDigits === '', 422, 'La cédula debe contener dígitos.');
        abort_if($newDigits === $oldDigits, 422, 'La cédula no cambió.');

        $this->assertUniqueCedula($newDigits, $admission->id, $admission->converted_user_id);

        $oldIdNumber = $admission->id_number;
        $oldDir = $this->legacyDirectory($admission, $oldDigits);
        $newDir = $this->directory($admission, $newDigits);
        $disk = $this->disk();
        $moved = false;

        try {
            DB::transaction(function () use ($admission, $newIdNumber, $oldIdNumber, $oldDir, $newDir, $disk, &$moved): void {
                if ($disk->exists($oldDir) && ! $disk->exists($newDir)) {
                    $moved = $disk->moveDirectory($oldDir, $newDir);
                }

                $admission->update(['id_number' => $newIdNumber]);

                StudentProfile::query()
                    ->where('identity_document', $oldIdNumber)
                    ->update(['identity_document' => $newIdNumber]);

                foreach ($admission->documents as $document) {
                    if (str_starts_with((string) $document->path, $oldDir.'/')) {
                        $document->update([
                            'path' => $newDir.'/'.Str::of($document->path)->after($oldDir.'/')->toString(),
                        ]);
                    }
                }
            });
        } catch (Throwable $error) {
            if ($moved && $disk->exists($newDir)) {
                $disk->moveDirectory($newDir, $oldDir);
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

    /**
     * Mueve el contenido de un expediente a otro. Los archivos en colisión van
     * a cuarentena sin sobrescribir nada.
     *
     * @return array{moved: int, quarantined: int}
     */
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
        $quarantine = $targetDir.'/_revisar/'.now()->format('YmdHis');

        foreach ($disk->allFiles($sourceDir) as $path) {
            $relative = Str::of($path)->after($sourceDir.'/')->toString();

            if (str_starts_with($relative, '_revisar/') || str_starts_with($relative, '_papelera/')) {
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
     * Mueve una carpeta completa a la papelera, sin borrado físico.
     */
    public function trashFolder(Admission $admission, ?User $actor): void
    {
        $digits = preg_replace('/\D+/', '', $admission->id_number) ?? '';
        $dir = $this->legacyDirectory($admission, $digits);
        $disk = $this->disk();

        abort_unless($disk->exists($dir), 404, 'La carpeta ya no existe.');

        $trash = $this->root().'/_papelera/'.now()->format('YmdHis').'_'.$digits;
        abort_unless($disk->moveDirectory($dir, $trash), 500, 'No se pudo mover la carpeta a la papelera.');

        $this->audit->log('Carpeta documental movida a papelera', [
            'actor_id' => $actor?->id,
            'admission_id' => $admission->id,
            'folder' => $dir,
            'trash' => $trash,
        ]);
    }

    /**
     * Descarta un archivo (de cuarentena o huérfano) moviéndolo a la papelera.
     */
    public function discard(string $path, ?User $actor): void
    {
        $this->assertSafePath($path);
        $disk = $this->disk();
        abort_unless($disk->exists($path), 404, 'El archivo ya no existe.');

        $trash = $this->root().'/_papelera/'.now()->format('YmdHis').'_'.basename($path);
        $disk->move($path, $trash);

        AdmissionDocument::query()->where('path', $path)->delete();

        $this->audit->log('Documento descartado del directorio', [
            'actor_id' => $actor?->id,
            'path' => $path,
            'trash' => $trash,
        ]);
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

        $digits = preg_replace('/\D+/', '', $admission->id_number) ?? '';
        $destination = $this->directory($admission, $digits).'/'.$type.'/'.basename($path);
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
                    $this->root().'/_papelera/'.now()->format('YmdHis').'_'.basename($previous),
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
     * Valida que la ruta pertenezca al disco de admisiones y no escape del root.
     */
    public function assertSafePath(string $path): void
    {
        $root = $this->root();

        abort_if(
            $path === '' || str_contains($path, '..') || ! str_starts_with($path, $root.'/'),
            403,
            'Ruta de documento no válida.',
        );
    }

    /**
     * Verifica que la cédula nueva no esté ya en otro expediente.
     */
    private function assertUniqueCedula(string $digits, int $ignoreAdmissionId, ?int $ignoreUserId): void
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
            $source->nucleo_id !== $target->nucleo_id,
            403,
            'Solo se pueden mover documentos entre expedientes del mismo núcleo.',
        );
    }

    /**
     * Directorio con el esquema actual: admissions/{nucleo_id}/{cedula}.
     */
    private function directory(Admission $admission, string $digits): string
    {
        return $this->root().'/'.(int) ($admission->nucleo_id ?? 1).'/'.$digits;
    }

    /**
     * Directorio legado, admitido para expedientes anteriores al cambio.
     */
    private function legacyDirectory(Admission $admission, string $digits): string
    {
        $current = $this->directory($admission, $digits);
        $legacy = $this->root().'/'.$digits;

        return $this->disk()->exists($current) || ! $this->disk()->exists($legacy)
            ? $current
            : $legacy;
    }

    /**
     * Extrae el núcleo del prefijo de la ruta cuando está presente.
     */
    private function nucleoFromPath(string $path): ?int
    {
        $parts = explode('/', $path);
        $candidate = $parts[1] ?? null;

        if ($parts[0] !== $this->root() || ! is_numeric($candidate)) {
            return null;
        }

        return Nucleo::query()->whereKey((int) $candidate)->exists()
            ? (int) $candidate
            : null;
    }
}
