<?php

namespace App\Support;

use App\Enums\AdmissionDocumentType;
use App\Models\Admission;
use Illuminate\Support\Str;

/**
 * Builds institutional physical paths for admission/student records.
 * Construye rutas físicas institucionales para expedientes de admisión/estudiante.
 *
 * EN: Internal code stays in English, but physical storage folders intentionally use
 * Spanish institutional names (`admisiones/sede`, `estudiantes/sede`).
 * ES: El código interno permanece en inglés, pero las carpetas físicas usan
 * nombres institucionales en español (`admisiones/sede`, `estudiantes/sede`).
 */
final class AdmissionRecordStorage
{
    /**
     * Determines if the configured document disk is cloud/object storage.
     * Determina si el disco de documentos configurado es nube/almacenamiento de objetos.
     */
    public static function usesCloudDisk(): bool
    {
        try {
            return StorageModeResolver::isCloudDocumentsMode();
        } catch (\Throwable) {
            return (string) config('admissions.documents.disk', 'local') !== 'local';
        }
    }

    /**
     * Private root prefix for cloud disks (keeps local physical structure unchanged).
     * Prefijo raíz privado para discos en nube (mantiene la estructura local sin cambios).
     */
    public static function privatePrefix(): string
    {
        return self::usesCloudDisk() ? 'private/' : '';
    }

    /**
     * Admission root folder.
     * Raíz de expedientes en admisión.
     */
    public static function admissionRoot(): string
    {
        return self::privatePrefix().trim((string) config('admissions.documents.path'), '/');
    }

    /**
     * Student record root folder.
     * Raíz de expedientes estudiantiles.
     */
    public static function studentRoot(): string
    {
        return self::privatePrefix().trim((string) config('admissions.documents.students_path', 'estudiantes/sede'), '/');
    }

    /**
     * Public root folder for institutional public files.
     * Raíz pública para archivos públicos institucionales.
     */
    public static function publicRoot(): string
    {
        return 'public';
    }

    /**
     * Legacy roots recognized for existing files.
     * Raíces legadas reconocidas para archivos existentes.
     *
     * @return array<int, string>
     */
    public static function legacyRoots(): array
    {
        /** @var array<int, string> $roots */
        $roots = config('admissions.documents.legacy_roots', ['admissions', 'documentos/admissions']);

        $normalized = array_values(array_unique(array_filter(array_map(
            static fn (string $root): string => trim($root, '/'),
            $roots,
        ))));

        // EN: On cloud disks, also recognize private-prefixed legacy roots.
        // ES: En discos cloud, también reconoce raíces legadas con prefijo private/.
        if (self::usesCloudDisk()) {
            foreach ($normalized as $root) {
                $normalized[] = 'private/'.ltrim($root, '/');
            }
        }

        return array_values(array_unique($normalized));
    }

    /**
     * Normalized national id digits.
     * Dígitos normalizados de la cédula.
     */
    public static function digits(string $idNumber): string
    {
        return preg_replace('/\D+/', '', $idNumber) ?? '';
    }

    /**
     * Identity prefix used in folder/file names (e.g. V-18534451).
     * Prefijo de identidad usado en carpetas/archivos (ej. V-18534451).
     */
    public static function identityPrefix(string $nationality, string $idNumber): string
    {
        $digits = self::digits($idNumber);

        if ($digits === '') {
            throw new \InvalidArgumentException('The record has no valid national id digits. | El expediente no tiene una cédula válida.');
        }

        $nationality = strtoupper(trim($nationality)) !== '' ? strtoupper(trim($nationality)) : 'V';

        return $nationality.'-'.$digits;
    }

    /**
     * Student base name (V-18534451-kleider-rosamilia).
     * Nombre base del estudiante (V-18534451-kleider-rosamilia).
     */
    public static function studentBaseName(Admission $admission): string
    {
        $firstName = Str::of($admission->first_name)->trim()->explode(' ')->first() ?? '';
        $firstLastName = Str::of($admission->last_name)->trim()->explode(' ')->first() ?? '';

        $slug = Str::of($firstName.' '.$firstLastName)->ascii()->lower()->slug('-')->toString();
        $slug = $slug !== '' ? $slug : 'estudiante';

        return self::identityPrefix($admission->nationality, $admission->id_number).'-'.$slug;
    }

    /**
     * Admission folder for an applicant.
     * Carpeta de admisión de un aspirante.
     */
    public static function admissionDirectory(Admission $admission): string
    {
        return self::admissionRoot().'/'.self::campusId($admission).'/'.self::identityPrefix($admission->nationality, $admission->id_number);
    }

    /**
     * Student record folder root.
     * Carpeta raíz del expediente estudiantil.
     */
    public static function studentDirectory(Admission $admission): string
    {
        return self::studentRoot().'/'.self::campusId($admission).'/'.self::studentBaseName($admission);
    }

    /**
     * Student expediente subfolder.
     * Subcarpeta expediente del estudiante.
     */
    public static function studentExpedienteDirectory(Admission $admission): string
    {
        return self::studentDirectory($admission).'/expediente';
    }

    /**
     * Student constancias subfolder.
     * Subcarpeta constancias del estudiante.
     */
    public static function studentConstanciasDirectory(Admission $admission): string
    {
        return self::studentDirectory($admission).'/constancias';
    }

    /**
     * Admission file name.
     * Nombre de archivo en admisión.
     */
    public static function admissionFileName(Admission $admission, AdmissionDocumentType $type, string $extension): string
    {
        return self::identityPrefix($admission->nationality, $admission->id_number).'-admission-'.$type->value.'.'.ltrim(strtolower($extension), '.');
    }

    /**
     * Student file name inside expediente/constancias.
     * Nombre de archivo del estudiante en expediente/constancias.
     */
    public static function studentFileName(Admission $admission, string $docKey, string $extension): string
    {
        return self::studentBaseName($admission).'-'.$docKey.'.'.ltrim(strtolower($extension), '.');
    }

    /**
     * Resolve campus id with safe fallback.
     * Resuelve el campus id con respaldo seguro.
     */
    public static function campusId(Admission $admission): int
    {
        return (int) ($admission->campus_id ?? 1);
    }

    /**
     * Known top-level roots (new + legacy) for safety checks.
     * Raíces conocidas (nuevas + legadas) para validaciones de seguridad.
     *
     * @return array<int, string>
     */
    public static function knownRoots(): array
    {
        $roots = array_values(array_unique(array_merge(
            [self::admissionRoot(), self::studentRoot()],
            self::legacyRoots(),
        )));

        // EN: Keep unprefixed roots recognizable when cloud prefix is active.
        // ES: Mantiene raíces sin prefijo reconocibles cuando el prefijo cloud está activo.
        if (self::usesCloudDisk()) {
            $roots[] = trim((string) config('admissions.documents.path'), '/');
            $roots[] = trim((string) config('admissions.documents.students_path', 'estudiantes/sede'), '/');
        }

        return array_values(array_unique(array_filter($roots)));
    }

    /**
     * Roots allowed by the document directory browser (private + public).
     * Raíces permitidas por el navegador del directorio documental (private + public).
     *
     * @return array<int, string>
     */
    public static function browsableRoots(): array
    {
        return array_values(array_unique(array_merge(self::knownRoots(), [self::publicRoot()])));
    }
}
