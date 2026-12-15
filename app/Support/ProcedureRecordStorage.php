<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Institutional physical paths for student procedure files.
 * Rutas físicas institucionales para los archivos de trámites estudiantiles.
 *
 * EN: Official responses live in the student `constancias/` folder so the
 * document directory indexes them automatically. Student attachments live in
 * an isolated `tramites/` folder.
 * ES: Las respuestas oficiales viven en la carpeta `constancias/` del estudiante
 * para que el directorio documental las indexe automáticamente. Los soportes del
 * estudiante viven en una carpeta aislada `tramites/`.
 */
final class ProcedureRecordStorage
{
    /**
     * Student record root directory.
     * Directorio raíz del expediente estudiantil.
     */
    public static function studentDirectory(User $student): string
    {
        $admission = $student->admission()->first();

        if ($admission !== null) {
            return AdmissionRecordStorage::studentDirectory($admission);
        }

        $profile = $student->studentProfile()->first();
        $campusId = (int) ($profile?->campus_id ?? $student->campus_id ?? 1);
        $roots = trim((string) config('admissions.documents.students_path', 'estudiantes/sede'), '/');

        return AdmissionRecordStorage::privatePrefix().$roots.'/'.$campusId.'/'.self::identity($profile?->identity_document, $student->name);
    }

    /**
     * Official constancias folder of the student.
     * Carpeta oficial de constancias del estudiante.
     */
    public static function constanciasDirectory(User $student): string
    {
        $admission = $student->admission()->first();

        if ($admission !== null) {
            return AdmissionRecordStorage::studentConstanciasDirectory($admission);
        }

        return self::studentDirectory($student).'/constancias';
    }

    /**
     * Folder for attachments uploaded by the student.
     * Carpeta para los soportes cargados por el estudiante.
     */
    public static function requestsDirectory(User $student): string
    {
        return self::studentDirectory($student).'/tramites';
    }

    /**
     * Canonical file name for a procedure file.
     * Nombre canónico de archivo para un archivo de trámite.
     */
    public static function fileName(User $student, string $key, string $extension): string
    {
        $extension = ltrim(strtolower($extension), '.');
        $admission = $student->admission()->first();

        if ($admission !== null) {
            return AdmissionRecordStorage::studentFileName($admission, $key, $extension);
        }

        $profile = $student->studentProfile()->first();

        return self::identity($profile?->identity_document, $student->name).'-'.$key.'.'.$extension;
    }

    /**
     * Build the institutional identity prefix: V-12345678-first-last.
     * Construye el prefijo institucional: V-12345678-nombre-apellido.
     */
    private static function identity(?string $document, string $name): string
    {
        $normalizedDocument = strtoupper(trim((string) $document));
        $nationality = str_starts_with($normalizedDocument, 'E') ? 'E' : 'V';
        $digits = preg_replace('/\D+/', '', $normalizedDocument) ?? '';
        $digits = $digits !== '' ? $digits : '0';

        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $firstName = $parts[0] ?? 'estudiante';
        $firstLastName = $parts[1] ?? '';
        $slug = Str::of($firstName.' '.$firstLastName)->ascii()->lower()->slug('-')->toString();

        return $nationality.'-'.$digits.'-'.($slug !== '' ? $slug : 'estudiante');
    }
}
