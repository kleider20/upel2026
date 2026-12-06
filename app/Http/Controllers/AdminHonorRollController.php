<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\Career;
use App\Models\Enrollment;
use App\Models\StudentProfile;
use App\Services\CampusContextResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class AdminHonorRollController extends Controller
{
    /**
     * Cuadro de Honor: top 3 estudiantes activos por Carrera y Cohorte según el
     * Índice Académico General (promedio ponderado por créditos académicos).
     */
    public function index(Request $request): Response
    {
        $this->authorizeView($request);

        $careers = Career::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $selectedCode = $request->query('career');
        $selectedCode = is_string($selectedCode) && $selectedCode !== ''
            ? $selectedCode
            : 'EDPRI';

        $career = $careers->firstWhere('code', $selectedCode)
            ?? $careers->firstWhere('code', 'EDPRI')
            ?? $careers->first();

        $cohorts = $career !== null
            ? StudentProfile::query()
                ->where('career_id', $career->id)
                ->where('status', 'is_active')
                ->whereNotNull('cohort')
                ->where('cohort', '!=', '')
                ->distinct()
                ->orderByDesc('cohort')
                ->pluck('cohort')
                ->values()
            : collect();

        $requestedCohort = $request->query('cohort');
        $requestedCohort = is_string($requestedCohort) && $requestedCohort !== ''
            ? $requestedCohort
            : null;

        // Active / most recent cohort by default.
        // Cohorte activa/más reciente por defecto.
        $cohort = $requestedCohort !== null && $cohorts->contains($requestedCohort)
            ? $requestedCohort
            : $cohorts->first();

        $topStudents = $career !== null && $cohort !== null
            ? $this->topStudents((int) $career->id, $cohort)
            : collect();

        return Inertia::render('admin/honor-roll', [
            'topStudents' => $topStudents,
            'careers' => $careers->map(static fn (Career $career): array => [
                'id' => $career->id,
                'code' => $career->code,
                'name' => $career->name,
            ])->values(),
            'selectedCareer' => $career !== null
                ? ['id' => $career->id, 'code' => $career->code, 'name' => $career->name]
                : null,
            'cohorts' => $cohorts,
            'selectedCohort' => $cohort,
        ]);
    }

    /**
     * Top 3 estudiantes activos de una Carrera y Cohorte por Índice Académico
     * General acumulado.
     *
     * Índice = ROUND(SUM(final_grade * credits) / NULLIF(SUM(credits), 0), 2),
     * contando solo materias con nota definitiva (incluidas las aplazadas con
     * nota 0 o < 5), ordenado por índice DESC y, como desempate, por créditos
     * cursados DESC. El estudiante pertenece siempre a su cohorte de ingreso.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function topStudents(int $careerId, string $cohort): Collection
    {
        $query = Enrollment::query()
            ->join('subjects', 'subjects.id', '=', 'enrollments.subject_id')
            ->join('student_profiles', 'student_profiles.user_id', '=', 'enrollments.student_id')
            ->join('users', 'users.id', '=', 'enrollments.student_id')
            ->whereNotNull('enrollments.final_grade')
            ->where('student_profiles.status', 'is_active')
            ->where('student_profiles.career_id', $careerId)
            ->where('student_profiles.cohort', $cohort)
            ->where('subjects.career_id', $careerId);

        $this->applyCampusScope($query);

        return $query
            ->groupBy('users.id', 'users.name', 'student_profiles.identity_document', 'student_profiles.student_code', 'student_profiles.avatar_path')
            ->select('users.id as user_id')
            ->addSelect('users.name as name')
            ->addSelect('student_profiles.identity_document as cedula')
            ->addSelect('student_profiles.student_code as expediente')
            ->addSelect('student_profiles.avatar_path as avatar_path')
            ->selectRaw('ROUND(SUM(enrollments.final_grade * subjects.credits * 1.0) / NULLIF(SUM(subjects.credits * 1.0), 0), 2) as indice_general')
            ->selectRaw('SUM(subjects.credits) as creditos_cursados')
            ->orderByRaw('indice_general DESC')
            ->orderByRaw('creditos_cursados DESC')
            ->limit(3)
            ->get()
            ->map(static fn ($row): array => [
                'user_id' => (int) $row->user_id,
                'name' => (string) $row->name,
                'cedula' => $row->cedula !== null ? (string) $row->cedula : null,
                'expediente' => $row->expediente !== null ? (string) $row->expediente : null,
                'avatar_url' => $row->avatar_path !== null && $row->avatar_path !== ''
                    ? '/storage/'.ltrim((string) $row->avatar_path, '/')
                    : null,
                'indice_general' => (float) $row->indice_general,
                'creditos_cursados' => (int) $row->creditos_cursados,
            ])
            ->values();
    }

    /**
     * Mantiene el aislamiento por núcleo en las tablas unidas.
     *
     * @param  Builder<Enrollment>  $query
     */
    private function applyCampusScope(Builder $query): void
    {
        $resolver = app(CampusContextResolver::class);

        if ($resolver->seesAll() || $resolver->currentId() === null) {
            return;
        }

        $nucleoId = $resolver->currentId();

        $query->where('student_profiles.campus_id', $nucleoId)
            ->where('subjects.campus_id', $nucleoId);
    }

    /**
     * Verifica el permiso de acceso al Cuadro de Honor.
     */
    private function authorizeView(Request $request): void
    {
        abort_unless(
            $request->user()?->can(Permission::GradesView->value),
            403,
            'No tienes permiso para acceder al Cuadro de Honor.',
        );
    }
}
