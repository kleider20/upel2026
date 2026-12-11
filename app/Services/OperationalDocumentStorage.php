<?php

namespace App\Services;

use App\Support\StorageModeResolver;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class OperationalDocumentStorage
{
    /**
     * @return array<int, string>
     */
    public function writeDisks(): array
    {
        return StorageModeResolver::documentWriteDisks();
    }

    /**
     * @return array<int, string>
     */
    public function readDisks(): array
    {
        return StorageModeResolver::documentReadDisks();
    }

    public function defaultDisk(): string
    {
        return $this->readDisks()[0] ?? 'local';
    }

    public function disk(string $disk): Filesystem
    {
        return Storage::disk($disk);
    }

    public function pathForDisk(string $disk, string $path): string
    {
        return StorageModeResolver::documentPathForDisk($disk, $path);
    }

    public function exists(string $path): bool
    {
        foreach ($this->readDisks() as $disk) {
            if (Storage::disk($disk)->exists($this->pathForDisk($disk, $path))) {
                return true;
            }
        }

        return false;
    }

    public function size(string $path): int
    {
        foreach ($this->readDisks() as $disk) {
            $mapped = $this->pathForDisk($disk, $path);
            if (Storage::disk($disk)->exists($mapped)) {
                return (int) Storage::disk($disk)->size($mapped);
            }
        }

        return 0;
    }

    public function mimeType(string $path): ?string
    {
        foreach ($this->readDisks() as $disk) {
            $mapped = $this->pathForDisk($disk, $path);
            if (Storage::disk($disk)->exists($mapped)) {
                return Storage::disk($disk)->mimeType($mapped) ?: null;
            }
        }

        return null;
    }

    public function get(string $path): string
    {
        foreach ($this->readDisks() as $disk) {
            $mapped = $this->pathForDisk($disk, $path);
            $storage = Storage::disk($disk);
            if ($storage->exists($mapped)) {
                return (string) $storage->get($mapped);
            }
        }

        throw new RuntimeException('File not found in configured document disks. | Archivo no encontrado en los discos de documentos configurados.');
    }

    public function response(string $path, ?string $downloadName = null, array $headers = [])
    {
        foreach ($this->readDisks() as $disk) {
            $mapped = $this->pathForDisk($disk, $path);
            $storage = Storage::disk($disk);
            if ($storage->exists($mapped)) {
                return $storage->response($mapped, $downloadName, $headers);
            }
        }

        abort(404, 'El archivo ya no est? disponible.');
    }

    public function download(string $path, ?string $downloadName = null)
    {
        foreach ($this->readDisks() as $disk) {
            $mapped = $this->pathForDisk($disk, $path);
            $storage = Storage::disk($disk);
            if ($storage->exists($mapped)) {
                return $storage->download($mapped, $downloadName);
            }
        }

        abort(404, 'El archivo ya no est? disponible.');
    }

    public function putFile(string $directory, UploadedFile $file, string $fileName): string
    {
        $canonicalDirectory = $this->canonicalDirectory($directory);
        $storedCanonicalPath = null;

        foreach ($this->writeDisks() as $disk) {
            $targetDir = $this->pathForDisk($disk, $canonicalDirectory);
            $path = $file->storeAs($targetDir, $fileName, $disk);

            if (! is_string($path)) {
                throw new RuntimeException('No se pudo guardar el documento en el almacenamiento.');
            }

            $storedCanonicalPath ??= $this->canonicalFromStored($disk, $path);
        }

        return $storedCanonicalPath ?? ($canonicalDirectory.'/'.ltrim($fileName, '/'));
    }

    public function put(string $path, string $contents): void
    {
        foreach ($this->writeDisks() as $disk) {
            Storage::disk($disk)->put($this->pathForDisk($disk, $path), $contents);
        }
    }

    public function delete(string $path): void
    {
        foreach ($this->writeDisks() as $disk) {
            $mapped = $this->pathForDisk($disk, $path);
            $storage = Storage::disk($disk);
            if ($storage->exists($mapped)) {
                $storage->delete($mapped);
            }
        }
    }

    public function deleteDirectory(string $path): void
    {
        foreach ($this->writeDisks() as $disk) {
            $mapped = $this->pathForDisk($disk, $path);
            $storage = Storage::disk($disk);
            if ($storage->exists($mapped)) {
                $storage->deleteDirectory($mapped);
            }
        }
    }

    public function move(string $from, string $to): void
    {
        $copied = false;

        foreach ($this->writeDisks() as $disk) {
            $source = $this->pathForDisk($disk, $from);
            $target = $this->pathForDisk($disk, $to);
            $storage = Storage::disk($disk);

            if (! $storage->exists($source)) {
                // EN: If target already exists (from previous partial sync), keep it.
                // ES: Si el destino ya existe (sincronizaci?n parcial previa), conservarlo.
                if ($storage->exists($target)) {
                    $copied = true;
                }

                continue;
            }

            $dir = trim(str_replace('\\', '/', dirname($target)), '/');
            if ($dir !== '' && $dir !== '.' && (string) config("filesystems.disks.{$disk}.driver") === 'local') {
                $storage->makeDirectory($dir);
            }

            if (! $storage->move($source, $target)) {
                $contents = $storage->get($source);
                $storage->put($target, $contents);
                $storage->delete($source);
            }

            $copied = true;
        }

        if (! $copied) {
            throw new RuntimeException('No se pudo mover el archivo en los discos configurados.');
        }
    }

    public function copy(string $from, string $to): void
    {
        foreach ($this->writeDisks() as $disk) {
            $source = $this->pathForDisk($disk, $from);
            $target = $this->pathForDisk($disk, $to);
            $storage = Storage::disk($disk);
            if (! $storage->exists($source)) {
                continue;
            }
            $dir = trim(str_replace('\\', '/', dirname($target)), '/');
            if ($dir !== '' && $dir !== '.' && (string) config("filesystems.disks.{$disk}.driver") === 'local') {
                $storage->makeDirectory($dir);
            }
            $storage->copy($source, $target);
        }
    }

    public function existsOnDisk(string $disk, string $path): bool
    {
        return Storage::disk($disk)->exists($this->pathForDisk($disk, $path));
    }

    public function allFiles(string $directory = ''): array
    {
        $all = [];

        foreach ($this->readDisks() as $disk) {
            $mappedDir = $directory === '' ? '' : $this->pathForDisk($disk, $directory);
            $storage = Storage::disk($disk);
            $files = $mappedDir === '' ? $storage->allFiles() : ($storage->exists($mappedDir) ? $storage->allFiles($mappedDir) : []);
            foreach ($files as $file) {
                $all[$this->canonicalFromStored($disk, $file)] = true;
            }
        }

        return array_keys($all);
    }

    public function directories(string $directory): array
    {
        $all = [];
        foreach ($this->readDisks() as $disk) {
            $mappedDir = $this->pathForDisk($disk, $directory);
            $storage = Storage::disk($disk);
            if (! $storage->exists($mappedDir)) {
                continue;
            }
            foreach ($storage->directories($mappedDir) as $dir) {
                $all[$this->canonicalFromStored($disk, $dir)] = true;
            }
        }

        return array_keys($all);
    }

    public function makeDirectory(string $path): void
    {
        foreach ($this->writeDisks() as $disk) {
            // EN: Only create physical directories on local disks. S3/B2 uses virtual prefixes on put().
            // ES: Solo crea directorios físicos en discos locales. S3/B2 usa prefijos virtuales al hacer put().
            if ((string) config("filesystems.disks.{$disk}.driver") !== 'local') {
                continue;
            }

            if (! Storage::disk($disk)->makeDirectory($this->pathForDisk($disk, $path))) {
                throw new RuntimeException('No se pudo crear la carpeta en el almacenamiento local.');
            }
        }
    }

    public function canonicalDirectory(string $directory): string
    {
        $normalized = ltrim(str_replace('\\', '/', $directory), '/');

        // EN: If caller passed a local-style directory while in cloud/both mode, canonicalize it.
        // ES: Si el caller pas? un directorio estilo local en modo cloud/both, canonicalizarlo.
        if (StorageModeResolver::isCloudDocumentsMode()) {
            if (str_starts_with($normalized, 'private/') || str_starts_with($normalized, 'public/')) {
                return $normalized;
            }

            return 'private/'.$normalized;
        }

        if (str_starts_with($normalized, 'private/')) {
            return substr($normalized, strlen('private/'));
        }

        return $normalized;
    }

    public function canonicalFromStored(string $disk, string $path): string
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');

        if (StorageModeResolver::isLocalDocumentDisk($disk)) {
            if ($disk === 'public') {
                return $normalized === '' ? $normalized : (str_starts_with($normalized, 'public/') ? $normalized : 'public/'.$normalized);
            }

            // EN: In local-only mode keep local-style paths to avoid breaking existing records/tests.
            // ES: En modo solo local conservar rutas locales para no romper registros/pruebas existentes.
            if (! StorageModeResolver::isCloudDocumentsMode()) {
                return $normalized;
            }

            if (str_starts_with($normalized, 'private/') || str_starts_with($normalized, 'public/')) {
                return $normalized;
            }

            return 'private/'.$normalized;
        }

        return $normalized;
    }

    public function lastModified(string $path): int
    {
        foreach ($this->readDisks() as $disk) {
            $mapped = $this->pathForDisk($disk, $path);
            $storage = Storage::disk($disk);
            if ($storage->exists($mapped)) {
                return (int) $storage->lastModified($mapped);
            }
        }

        return 0;
    }
}
