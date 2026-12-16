<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\Career;
use App\Models\Subject;
use App\Support\CurriculumPdf;
use App\Support\StudentSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AdminCurriculumController extends Controller
{
    /**
     * Genera el PDF del pensum.
     */
    public function pdf(Request $request, Career $career): SymfonyResponse
    {
        $this->authorizeView($request);

        $career->load(['subjects' => static fn ($query) => $query
            ->curriculumBase()
            ->orderBy('period')
            ->orderBy('name')]);

        $pdfContent = CurriculumPdf::make([
            'name' => $career->name,
            'degree' => $career->degree,
            'code' => $career->code,
        ], $this->curriculum($career->subjects));

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';
        $filename = 'curriculum-'.Str::slug($career->name).'.pdf';

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
        ]);
    }

    /**
     * Listado de carreras con el resumen de su pensum.
     */
    public function index(Request $request): Response
    {
        $this->authorizeView($request);

        $careers = Career::query()
            ->with(['subjects' => static fn ($query) => $query
                ->curriculumBase()
                ->select('id', 'career_id', 'period', 'credits')])
            ->orderBy('name')
            ->get()
            ->map(static function (Career $career): array {
                $periods = $career->subjects
                    ->pluck('period')
                    ->unique()
                    ->sort()
                    ->values();

                return [
                    'id' => $career->id,
                    'name' => $career->name,
                    'code' => $career->code,
                    'icon' => $career->icon ?? '🎓',
                    'subjects_count' => $career->subjects->count(),
                    'periods_count' => $periods->count(),
                    'credits_total' => $career->subjects->sum('credits'),
                    'show_url' => route('admin.curricula.show', ['career' => $career->code]),
                ];
            })
            ->values()
            ->all();

        return Inertia::render('admin/curricula/index', [
            'careers' => $careers,
            'stats' => [
                [
                    'label' => 'Carreras',
                    'value' => (string) Career::query()->count(),
                    'tone' => 'blue',
                ],
                [
                    'label' => 'Con pénsum',
                    'value' => (string) Subject::query()->distinct()->count('career_id'),
                    'tone' => 'green',
                ],
                [
                    'label' => 'Materias',
                    'value' => (string) Subject::query()->curriculumBase()->count(),
                    'tone' => 'navy',
                ],
                [
                    'label' => 'Créditos',
                    'value' => (string) Subject::query()->curriculumBase()->sum('credits'),
                    'tone' => 'gold',
                ],
            ],
            'can_manage' => $request->user()?->can(Permission::SubjectsManage->value) ?? false,
        ]);
    }

    /**
     * Pensum de una carrera agrupado por período académico.
     */
    public function show(Request $request, Career $career): Response
    {
        $this->authorizeView($request);

        $career->load([
            'subjects' => static fn ($query) => $query
                ->curriculumBase()
                ->orderBy('period')
                ->orderBy('name'),
        ]);

        return Inertia::render('admin/curricula/show', [
            'career' => [
                'id' => $career->id,
                'name' => $career->name,
                'code' => $career->code,
                'icon' => $career->icon ?? '🎓',
                'degree' => $career->degree,
                'duration_periods' => $career->duration_periods,
                'subjects_count' => $career->subjects->count(),
                'credits_total' => $career->subjects->sum('credits'),
            ],
            'curriculum' => $this->curriculum($career->subjects),
            'can_manage' => $request->user()?->can(Permission::SubjectsManage->value) ?? false,
        ]);
    }

    /**
     * Agrupa las materias por período académico.
     *
     * @param  Collection<int, Subject>  $subjects
     * @return array<int, array<string, mixed>>
     */
    private function curriculum(Collection $subjects): array
    {
        return $subjects
            ->groupBy('period')
            ->sortKeys()
            ->map(static fn (Collection $group, int $period): array => [
                'period' => $period,
                'label' => StudentSchedule::roman($period),
                'credits' => $group->sum('credits'),
                'subjects' => $group
                    ->map(static fn (Subject $subject): array => [
                        'id' => $subject->id,
                        'code' => $subject->code,
                        'name' => $subject->name,
                        'credits' => $subject->credits,
                        'theory_hours' => $subject->theory_hours,
                        'practice_hours' => $subject->practice_hours,
                        'component' => $subject->component,
                        'type' => $subject->type,
                        'is_elective_slot' => $subject->isElectiveSlot(),
                        'area' => $subject->area,
                        'level' => $subject->level,
                        'modality' => $subject->modality,
                        'modality_label' => $subject->modalityLabel(),
                        'prerequisites' => $subject->prerequisites,
                        'is_active' => $subject->is_active,
                        'edit_url' => route('admin.subjects.edit', [
                            'subject' => $subject,
                            'return_to' => 'curriculum',
                        ]),
                        'delete_url' => route('admin.subjects.destroy', [
                            'subject' => $subject,
                            'return_to' => 'curriculum',
                        ]),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Verifica el permiso de lectura de materias.
     */
    private function authorizeView(Request $request): void
    {
        abort_unless(
            $request->user()?->can(Permission::SubjectsView->value),
            403,
            'No tienes permiso para acceder a los pénsums.',
        );
    }
}
