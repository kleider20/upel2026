<?php

namespace App\Support;

use App\Models\SystemSetting;

class StorageModeResolver
{
    public const MODE_LOCAL = 'local';

    public const MODE_B2 = 'b2';

    public const MODE_BOTH = 'both';

    /**
     * @return array<int, string>
     */
    public static function allowedModes(): array
    {
        return [self::MODE_LOCAL, self::MODE_B2, self::MODE_BOTH];
    }

    public static function documentsMode(): string
    {
        $explicit = filter_var(SystemSetting::get('documents_storage_mode_explicit', 'false'), FILTER_VALIDATE_BOOLEAN);
        if ($explicit) {
            return self::normalizeMode((string) SystemSetting::get('documents_storage_mode', self::MODE_LOCAL));
        }

        return self::normalizeDocumentsDisk((string) config('admissions.documents.disk', env('DOCUMENTS_DISK', 'local')));
    }

    public static function fileBackupsMode(): string
    {
        $explicit = filter_var(SystemSetting::get('file_backups_storage_mode_explicit', 'false'), FILTER_VALIDATE_BOOLEAN);
        if ($explicit) {
            return self::normalizeMode((string) SystemSetting::get('file_backups_storage_mode', self::MODE_LOCAL));
        }

        $legacyExplicit = filter_var(SystemSetting::get('backup_disk_explicit', 'false'), FILTER_VALIDATE_BOOLEAN);
        if ($legacyExplicit) {
            return self::normalizeBackupDisk((string) SystemSetting::get('backup_disk', config('backup.disk', 'local')));
        }

        return self::normalizeBackupDisk((string) config('backup.disk', env('BACKUPS_DISK', 'local')));
    }

    public static function dbBackupsMode(): string
    {
        $explicit = filter_var(SystemSetting::get('db_backups_storage_mode_explicit', 'false'), FILTER_VALIDATE_BOOLEAN);
        if ($explicit) {
            return self::normalizeMode((string) SystemSetting::get('db_backups_storage_mode', self::MODE_LOCAL));
        }

        $legacyExplicit = filter_var(SystemSetting::get('backup_disk_explicit', 'false'), FILTER_VALIDATE_BOOLEAN);
        if ($legacyExplicit) {
            return self::normalizeBackupDisk((string) SystemSetting::get('backup_disk', config('backup.disk', 'local')));
        }

        return self::fileBackupsMode();
    }

    public static function databaseStorageMode(): string
    {
        $explicit = filter_var(SystemSetting::get('database_storage_mode_explicit', 'false'), FILTER_VALIDATE_BOOLEAN);
        if ($explicit) {
            return self::normalizeMode((string) SystemSetting::get('database_storage_mode', self::MODE_LOCAL));
        }

        // EN: Default snapshot/sync mode follows backup disk unless explicitly configured.
        // ES: El modo de snapshot/sincronizaci?n sigue el disco de respaldos salvo configuraci?n expl?cita.
        return self::dbBackupsMode();
    }

    public static function normalizeMode(string $value): string
    {
        $value = strtolower(trim($value));

        return in_array($value, self::allowedModes(), true) ? $value : self::MODE_LOCAL;
    }

    public static function normalizeDocumentsDisk(string $disk): string
    {
        return match (strtolower(trim($disk))) {
            'b2', 'b2_documents', 's3' => self::MODE_B2,
            'both' => self::MODE_BOTH,
            default => self::MODE_LOCAL,
        };
    }

    public static function normalizeBackupDisk(string $disk): string
    {
        return match (strtolower(trim($disk))) {
            'b2', 'b2_backups', 's3' => self::MODE_B2,
            'both' => self::MODE_BOTH,
            default => self::MODE_LOCAL,
        };
    }

    public static function isCloudDocumentsMode(): bool
    {
        return in_array(self::documentsMode(), [self::MODE_B2, self::MODE_BOTH], true);
    }

    /**
     * EN: Canonical document disks for reading (preference order).
     * ES: Discos can?nicos de documentos para lectura (orden de preferencia).
     *
     * @return array<int, string>
     */
    public static function documentReadDisks(): array
    {
        return match (self::documentsMode()) {
            self::MODE_B2 => ['b2_documents'],
            self::MODE_BOTH => ['b2_documents', 'local'],
            default => ['local'],
        };
    }

    /**
     * EN: Canonical document disks for writing/deleting.
     * ES: Discos can?nicos de documentos para escritura/eliminaci?n.
     *
     * @return array<int, string>
     */
    public static function documentWriteDisks(): array
    {
        return match (self::documentsMode()) {
            self::MODE_B2 => ['b2_documents'],
            self::MODE_BOTH => ['local', 'b2_documents'],
            default => ['local'],
        };
    }

    /**
     * EN: Backup destination disks for a backup type.
     * ES: Discos destino de respaldo para un tipo de respaldo.
     *
     * @return array<int, string>
     */
    public static function backupWriteDisks(string $type): array
    {
        $mode = $type === 'database' ? self::dbBackupsMode() : self::fileBackupsMode();

        return match ($mode) {
            self::MODE_B2 => ['b2_backups'],
            self::MODE_BOTH => ['backup', 'b2_backups'],
            default => ['backup'],
        };
    }

    /**
     * EN: Database snapshot/sync destination disks.
     * ES: Discos destino para snapshots/sincronizaci?n de BD.
     *
     * @return array<int, string>
     */
    public static function databaseSnapshotDisks(): array
    {
        return match (self::databaseStorageMode()) {
            self::MODE_B2 => ['b2_backups'],
            self::MODE_BOTH => ['backup', 'b2_backups'],
            default => ['backup'],
        };
    }

    /**
     * EN: Map a canonical document path to the actual path expected by a disk.
     * ES: Mapea una ruta can?nica de documento a la ruta real esperada por un disco.
     */
    public static function documentPathForDisk(string $disk, string $path): string
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');

        if (self::isLocalDocumentDisk($disk)) {
            // EN: Local "local" disk root is storage/app/private, so strip leading private/.
            // ES: El disco local "local" tiene ra?z storage/app/private, as? que quita private/.
            if (str_starts_with($normalized, 'private/')) {
                return substr($normalized, strlen('private/'));
            }

            // EN: Public-prefixed files on local go to public disk root without "public/".
            // ES: Archivos con prefijo public/ en local van al disco public sin "public/".
            if ($disk === 'public' && str_starts_with($normalized, 'public/')) {
                return substr($normalized, strlen('public/'));
            }

            return $normalized;
        }

        // EN: Cloud bucket stores canonical private/public prefixes as-is.
        // ES: El bucket cloud guarda prefijos can?nicos private/public tal cual.
        if (str_starts_with($normalized, 'private/') || str_starts_with($normalized, 'public/')) {
            return $normalized;
        }

        $publicRoots = ['carreras/', 'news/', 'banners/', 'professors/', 'profile-photos/'];
        foreach ($publicRoots as $root) {
            if (str_starts_with($normalized, $root)) {
                return 'public/'.$normalized;
            }
        }

        // EN: Legacy local-disk private path => cloud private prefix.
        // ES: Ruta privada local legada => prefijo private/ en cloud.
        return 'private/'.$normalized;
    }

    public static function isLocalDocumentDisk(string $disk): bool
    {
        return in_array($disk, ['local', 'public', 'backup'], true);
    }

    /**
     * EN: Normalize any stored path to canonical cloud-style path (private/... or public/...).
     * ES: Normaliza cualquier ruta guardada a ruta can?nica estilo cloud (private/... o public/...).
     */
    public static function canonicalDocumentPath(string $path): string
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');

        if (str_starts_with($normalized, 'private/') || str_starts_with($normalized, 'public/')) {
            return $normalized;
        }

        // EN: Legacy local-disk path (admisiones/... or estudiantes/...) => private-prefixed canonical.
        // ES: Ruta local legada (admisiones/... o estudiantes/...) => can?nica con prefijo private/.
        return 'private/'.$normalized;
    }
}
