<?php

namespace Database\Seeders\Concerns;

use App\Enums\Role as RoleEnum;
use App\Models\Career;
use App\Models\ProfessorProfile;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * Creates or updates user profiles: accounts, professor profile and student profile.
 *
 * Crea o actualiza perfiles de usuario: cuentas, perfil docente y perfil de estudiante.
 *
 * @mixin Seeder
 */
trait ManagesUsersProfiles
{
    use ResolvesAcademicEntities, ResolvesDemoCampus, SyncsRolePermissions;

    /**
     * Initial password for demo professors; changed on first access.
     *
     * Contraseña inicial de los docentes de demostración; se cambia al primer acceso.
     */
    public const DEMO_PASSWORD = 'test123';

    /**
     * Seeds a complete professor: account, roles, professor profile and assigned subjects.
     *
     * Siembra un profesor completo: cuenta, roles, perfil docente y materias asignadas.
     *
     * @param  array<int, RoleEnum>  $roles
     * @param  array<string, mixed>  $profileData
     * @param  array<string, array<int, string>|string>  $subjectsByCareer  Ej: ['EDPRI' => ['TIC I']]
     */
    protected function seedProfessor(
        string $name,
        string $email,
        string $password,
        array $roles,
        array $profileData,
        array $subjectsByCareer = [],
        bool $mustChangePassword = true,
    ): void {
        // Demo professors belong to La Guaira (LG-01).
        // Los docentes de demostración pertenecen a La Guaira (LG-01).
        $campusId = $this->demoCampusId();

        $user = $this->createUserWithRoles($name, $email, $password, $roles);

        if ($campusId !== null && $user->campus_id !== $campusId) {
            $user->forceFill(['campus_id' => $campusId])->save();
        }

        if ($mustChangePassword && ! $user->must_change_password) {
            $user->forceFill(['must_change_password' => true])->save();
        }

        if ($campusId !== null) {
            $profileData['campus_id'] = $campusId;
        }

        $profile = $this->createProfessorProfile($user, $profileData);

        foreach ($subjectsByCareer as $careerCode => $subjects) {
            $career = $this->getCareerOrNull($careerCode);

            if ($career === null) {
                continue;
            }

            foreach ((array) $subjects as $subjectName) {
                $this->assignTaughtSubject($profile, $career, $subjectName);
            }
        }
    }

    /**
     * Professor profile for the given account.
     *
     * Perfil docente de la cuenta indicada.
     *
     * @param  array<string, mixed>  $data  campus_id, employee_code, identity_document, department, academic_title
     */
    protected function createProfessorProfile(User $user, array $data): ProfessorProfile
    {
        return ProfessorProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            Arr::only($data, [
                'campus_id',
                'employee_code',
                'identity_document',
                'department',
                'academic_title',
            ]),
        );
    }

    /**
     * Associates a subject with the professor's teaching load without duplicating it.
     *
     * Asocia una materia a la carga académica del docente sin duplicarla.
     */
    protected function assignTaughtSubject(ProfessorProfile $profile, Career $career, string $subjectName): void
    {
        $subject = Subject::query()
            ->whereBelongsTo($career)
            ->where('name', $subjectName)
            ->firstOrFail();

        $profile->subjects()->syncWithoutDetaching([$subject->id]);
    }

    /**
     * Seeds a complete student: account, `estudiante` role and academic profile.
     *
     * Siembra un estudiante completo: cuenta, rol `estudiante` y perfil académico.
     */
    protected function seedStudent(
        string $name,
        string $email,
        string $password,
        Career $career,
        string $studentCode,
        int $period,
        bool $mustChangePassword = false,
        ?string $identityDocument = null,
        ?string $cohort = null,
        string $status = 'is_active',
    ): StudentProfile {
        $user = $this->createUserWithRole($name, $email, $password, RoleEnum::Estudiante);

        $user->forceFill(['must_change_password' => $mustChangePassword])->save();

        return $this->createStudentProfile(
            $user,
            $career,
            $studentCode,
            $period,
            $status,
            identityDocument: $identityDocument,
            cohort: $cohort,
        );
    }

    /**
     * Seeds a batch of students for a career from its code.
     *
     * Siembra un lote de estudiantes para una carrera a partir de su código.
     *
     * @param  array<int, array{name: string, cedula: string, email: string, student_code: string, cohort: string, current_period?: int}>  $students
     */
    protected function seedStudentsBatch(
        string $careerCode,
        array $students,
        string $defaultPassword = 'Estudiante12345!',
        bool $mustChangePassword = false,
    ): void {
        $career = $this->getCareer($careerCode);

        foreach ($students as $student) {
            $this->seedStudent(
                name: $student['name'],
                email: $student['email'],
                password: $defaultPassword,
                career: $career,
                studentCode: $student['student_code'],
                period: $student['current_period'] ?? 1,
                mustChangePassword: $mustChangePassword,
                identityDocument: $student['cedula'],
                cohort: $student['cohort'],
            );
        }
    }

    /**
     * Student profile associated with their account.
     *
     * Optional fields that arrive null are omitted so as not to erase data
     * already loaded by other seeders when re-seeding.
     *
     * Perfil del estudiante asociado a su cuenta.
     *
     * Los campos opcionales que llegan en null se omiten para no borrar datos
     * ya cargados por otros seeders al volver a sembrar.
     */
    protected function createStudentProfile(
        User $user,
        Career $career,
        string $studentCode,
        int $period,
        string $status = 'is_active',
        ?int $admissionYear = null,
        ?int $graduationYear = null,
        ?string $identityDocument = null,
        ?string $cohort = null,
        ?string $personalEmail = null,
    ): StudentProfile {
        $attributes = array_filter(
            [
                'career_id' => $career->id,
                'student_code' => $studentCode,
                'current_period' => $period,
                'status' => $status,
                'admission_year' => $admissionYear,
                'graduation_year' => $graduationYear,
                'identity_document' => $identityDocument,
                'cohort' => $cohort,
                'personal_email' => $personalEmail,
            ],
            static fn (mixed $value): bool => $value !== null,
        );

        return StudentProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            $attributes,
        );
    }
}
