<?php

namespace App\Http\Controllers\Student;

use App\Enums\AdmissionDocumentType;
use App\Enums\AdmissionStatus;
use App\Enums\ProcedureRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOwnStudentProfileRequest;
use App\Models\AcademicPeriod;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\Enrollment;
use App\Models\ProcedureRequest;
use App\Models\Subject;
use App\Models\User;
use App\Notifications\SchedulePublishedNotification;
use App\Support\AdmissionTimeline;
use App\Support\StudentEnrollment;
use App\Support\StudentGrades;
use App\Support\StudentSchedule;
use App\Support\SubjectCode;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Página de inicio del portal: resumen personal del estudiante.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        return $this->renderPage($request, 'student/dashboard/index');
    }

    /**
     * Página del expediente de admisión.
     */
    public function application(Request $request): Response|RedirectResponse
    {
        return $this->renderPage($request, 'student/application/index');
    }

    /**
     * Página de materias inscritas del período.
     */
    public function subjects(Request $request): Response|RedirectResponse
    {
        return $this->renderPage($request, 'student/subjects/index');
    }

    /**
     * Página de calificaciones con las evaluaciones y la definitiva de cada
     * materia.
     */
    public function grades(Request $request): Response|RedirectResponse
    {
        return $this->renderPage($request, 'student/grades/index');
    }

    /**
     * Página de docentes que imparten clase al estudiante.
     */
    public function professors(Request $request): Response|RedirectResponse
    {
        return $this->renderPage($request, 'student/professors/index');
    }

    /**
     * Página del mapa curricular de la carrera.
     */
    public function curriculum(Request $request): Response|RedirectResponse
    {
        return $this->renderPage($request, 'student/curriculum/index');
    }

    /**
     * Página del horario oficial del estudiante.
     */
    public function schedule(Request $request): Response|RedirectResponse
    {
        return $this->renderPage($request, 'student/schedule/index');
    }

    /**
     * Página del expediente personal del estudiante.
     */
    public function profile(Request $request): Response|RedirectResponse
    {
        return $this->renderPage($request, 'student/profile/index');
    }

    /**
     * Renderiza una página del portal con los datos del estudiante autenticado.
     */
    private function renderPage(Request $request, string $page): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user === null || ! $user->isStudent()) {
            return redirect()->route('login');
        }

        return Inertia::render($page, $this->pageData($user));
    }

    /**
     * Datos compartidos por las páginas del portal del estudiante.
     *
     * @return array<string, mixed>
     */
    private function pageData(User $user): array
    {
        $profile = $user->studentProfile()->with('career')->first();

        $admission = Admission::query()
            ->with([
                'career',
                'documents' => static fn ($query) => $query->orderBy('type'),
                'statusHistories.changedBy',
            ])
            ->where('converted_user_id', $user->id)
            ->latest()
            ->first();

        $enrollments = Enrollment::query()
            ->with(['subject.career', 'academicPeriod', 'professor'])
            ->where('student_id', $user->id)
            ->orderByDesc('academic_period_id')
            ->orderBy('subject_id')
            ->get();

        // Final grade, evaluations, and condition for each subject according to the
        // grades the teacher loaded in the evaluation plan.
        // Definitiva, evaluaciones y condición de cada materia según las notas
        // que el docente cargó en el plan de evaluación.
        $gradeRows = StudentGrades::breakdown($enrollments);

        // Times each subject has been failed: supports the retaking record in
        // My Subjects and suspension of enrollment on the third retaking.
        // Veces reprobada cada materia: sustenta el registro de repitencia en
        // Mis Materias y la suspensión de inscripciones a la tercera vez.
        $failedAttempts = $enrollments
            ->filter(static fn (Enrollment $enrollment): bool => ($gradeRows[$enrollment->id]['condition'] ?? $enrollment->status) === 'reprobado')
            ->countBy(static fn (Enrollment $enrollment): string => (string) ($enrollment->subject?->code ?? ''));

        $approvedEnrollments = $enrollments->filter(
            static fn (Enrollment $enrollment): bool => ($gradeRows[$enrollment->id]['condition'] ?? null) === 'aprobado',
        );
        $pendingCount = $enrollments->filter(
            static fn (Enrollment $enrollment): bool => in_array(
                $gradeRows[$enrollment->id]['condition'] ?? null,
                ['cursando', 'faltan_notas', 'plan_incompleto'],
                true,
            ),
        )->count();

        $grades = collect($gradeRows)
            ->pluck('definitive')
            ->filter(static fn (?float $definitive): bool => $definitive !== null);
        $average = $grades->isEmpty() ? null : $grades->avg();

        $totalCredits = $enrollments->sum(
            static fn (Enrollment $enrollment): int => $enrollment->subject->credits,
        );

        $approvedCredits = $approvedEnrollments->sum(
            static fn (Enrollment $enrollment): int => $enrollment->subject->credits,
        );

        // Schedule of in-person activities according to the chosen schedule
        // Horario de actividades presenciales según el horario elegido
        $schedule = StudentSchedule::forStudent(
            $profile?->career?->code,
            $profile !== null ? $profile->current_period : 1,
            $admission?->schedule,
            $admission?->modality,
        );

        // Elective subjects the student already has in their schedule
        // Materias de libre elección que el estudiante ya tiene en su horario
        $scheduledSubjects = collect(data_get($schedule, 'subjects', []))
            ->filter(static fn (mixed $subject): bool => is_array($subject) && isset($subject['name']))
            ->values();

        $normalize = static fn (string $value): string => Str::lower(Str::ascii($value));

        $scheduledCodes = $scheduledSubjects->pluck('code')->filter()->all();
        $scheduledNames = $scheduledSubjects
            ->map(static fn (array $subject): string => $normalize((string) $subject['name']))
            ->filter()
            ->values()
            ->all();

        // UNCLE offers that cover a block: enrolled ones or those included in
        // the student's current-period schedule.
        // Ofertas UNCLE que cubren un bloque: las inscritas o las incluidas en
        // el horario del período que cursa el estudiante.
        $offeredElectives = collect();

        if ($profile && $profile->career_id) {
            $offeredElectives = Subject::query()
                ->where('career_id', $profile->career_id)
                ->where('is_elective_slot', false)
                ->orderBy('name')
                ->get()
                ->filter(static fn (Subject $subject): bool => $subject->isElective())
                ->values();
        }

        $assignedElectives = $offeredElectives->filter(
            static function (Subject $subject) use ($enrollments, $scheduledCodes, $scheduledNames, $normalize): bool {
                if ($enrollments->contains('subject_id', $subject->id)) {
                    return true;
                }

                if (in_array($subject->code, $scheduledCodes, true)) {
                    return true;
                }

                $name = $normalize($subject->name);

                foreach ($scheduledNames as $scheduledName) {
                    similar_text($name, $scheduledName, $percent);

                    if ($percent >= 85.0) {
                        return true;
                    }
                }

                return false;
            },
        )->values();

        // Curriculum / Career map
        // Pénsum / Mapa curricular de la carrera
        $curriculum = [];
        if ($profile && $profile->career_id) {
            $careerSubjects = Subject::query()
                ->where('career_id', $profile->career_id)
                ->curriculumBase()
                ->orderBy('period')
                ->orderBy('name')
                ->get()
                ->groupBy('period');

            $availableElectives = $assignedElectives;

            foreach ($careerSubjects as $period => $subjects) {
                $curriculum[] = [
                    'period' => (int) $period,
                    'subjects' => $subjects->map(function (Subject $subject) use (&$availableElectives, $enrollments, $gradeRows): array {
                        $isElective = $subject->isElective();
                        $assigned = null;

                        if ($subject->isElectiveSlot()) {
                            $key = $availableElectives->search(
                                static fn (Subject $candidate): bool => (int) $candidate->period === (int) $subject->period
                                    && (string) $candidate->component === (string) $subject->component,
                            );

                            if ($key !== false) {
                                $assigned = $availableElectives->pull($key);
                            }
                        }

                        $enrolled = $enrollments->firstWhere('subject_id', $assigned?->id ?? $subject->id);
                        $isAssigned = $assigned !== null;
                        $status = $isAssigned ? 'cursando' : 'pendiente';
                        $grade = null;

                        if ($enrolled) {
                            $gradeRow = $gradeRows[$enrolled->id] ?? null;
                            $condition = $gradeRow['condition'] ?? $enrolled->status;

                            $grade = $gradeRow['definitive']
                                ?? ($enrolled->final_grade !== null ? (float) $enrolled->final_grade : null);

                            $status = match ($condition) {
                                'aprobado' => 'aprobado',
                                'reprobado' => 'reprobado',
                                'retirado' => 'pendiente',
                                default => 'cursando',
                            };
                        }

                        return [
                            'id' => $subject->id,
                            'name' => $assigned?->name ?? ($isElective ? $subject->electiveLabel() : $subject->name),
                            'code' => $assigned?->code ?? ($isElective ? SubjectCode::ELECTIVE_TYPE : $subject->code),
                            'period' => (int) $subject->period,
                            'credits' => (int) ($assigned?->credits ?? $subject->credits),
                            'type' => $subject->type,
                            'is_elective' => $isElective,
                            'is_assigned' => $isElective && $isAssigned,
                            'status' => $status,
                            'grade' => $grade,
                        ];
                    })->values(),
                ];
            }
        }

        // Curriculum duration in periods (years = periods / 2)
        // Duración del pénsum en periodos (años = periodos / 2)
        $durationPeriods = $profile?->career?->duration_periods ?: count($curriculum);

        // Period subjects: published-schedule subjects, cross-referenced with
        // the student's enrollment to reflect grades and status.
        // Materias del período: las del horario publicado, cruzadas con la
        // inscripción del estudiante para reflejar notas y estado.
        $activePeriodName = AcademicPeriod::query()->where('is_active', true)->value('name') ?? '2026-II';

        // The schedule cohort identifies the academic period being taken.
        // El cohorte del horario identifica el período académico que se cursa.
        $schedulePeriodName = is_string($schedule['cohort'] ?? null) && $schedule['cohort'] !== ''
            ? $schedule['cohort']
            : $activePeriodName;

        $scheduleSubjects = collect(is_array($schedule['subjects'] ?? null) ? $schedule['subjects'] : [])
            ->merge(is_array($schedule['distance_subjects'] ?? null) ? $schedule['distance_subjects'] : [])
            ->filter(static fn (mixed $subject): bool => is_array($subject) && isset($subject['code']))
            ->unique('code')
            ->values();

        $subjectCatalog = $scheduleSubjects->isEmpty()
            ? collect()
            : Subject::query()
                ->with('career:id,name,code')
                ->whereIn('code', $scheduleSubjects->pluck('code')->all())
                ->get()
                ->keyBy('code');

        $presentSubject = static function (array $subject, int $index, ?string $period = null) use ($enrollments, $gradeRows, $subjectCatalog, $profile, $activePeriodName, $failedAttempts): array {
            $catalog = $subjectCatalog->get($subject['code']);
            // A code can have enrollments in several periods. The one with
            // published grades is shown, even if from a previous period, so
            // the status doesn't contradict recent activity.
            // Un código puede tener inscripciones en varios períodos. Se muestra
            // la que ya tiene notas publicadas, aunque sea de un período anterior,
            // para que el estado no contradiga la actividad reciente.
            $enrollment = $enrollments
                ->filter(static fn (Enrollment $candidate): bool => $candidate->subject?->code === $subject['code'])
                ->sortByDesc(static function (Enrollment $candidate) use ($gradeRows): int {
                    return ($gradeRows[$candidate->id]['graded_count'] ?? 0) > 0 ? 1 : 0;
                })
                ->first();

            $professorId = isset($subject['professor_id'])
                ? (int) $subject['professor_id']
                : $enrollment?->professor_id;
            $teacher = trim((string) ($subject['teacher'] ?? ''));
            $professorName = $teacher !== '' ? $teacher : $enrollment?->professor?->name;
            $grade = $enrollment?->final_grade !== null ? (float) $enrollment->final_grade : null;
            $gradeRow = $enrollment !== null ? ($gradeRows[$enrollment->id] ?? null) : null;

            return [
                'id' => $enrollment?->id ?? $catalog?->id ?? $index + 1,
                'subject' => $subject['name'] ?? $catalog?->name,
                'code' => (string) $subject['code'],
                'pensum_period' => $catalog?->period ?? $profile?->current_period,
                'credits' => $catalog?->credits,
                'career' => $catalog?->career?->name ?? $profile?->career?->name,
                'period' => $enrollment?->academicPeriod?->name ?? $period ?? $activePeriodName,
                'professor' => $professorName,
                'professor_id' => $professorId,
                'professor_url' => $professorId !== null
                    ? route('student.professors.show', $professorId, absolute: false)
                    : null,
                'grade' => $gradeRow['definitive'] ?? $grade,
                'status' => $gradeRow['condition'] ?? $enrollment?->status ?? 'cursando',
                'status_label' => $gradeRow['condition_label'] ?? $enrollment?->statusLabel() ?? 'Cursando',
                'status_tone' => $gradeRow['condition_tone'] ?? $enrollment?->statusTone() ?? 'amber',
                'modality' => $catalog?->modalityLabel(),
                'attempts' => (int) ($failedAttempts[(string) $subject['code']] ?? 0),
            ];
        };

        $subjects = $scheduleSubjects
            ->map(static fn (array $subject, int $index): array => $presentSubject($subject, $index, $schedulePeriodName))
            ->concat(
                $enrollments
                    ->reject(static fn (Enrollment $enrollment): bool => $scheduleSubjects->contains(
                        'code',
                        $enrollment->subject?->code,
                    ))
                    ->values()
                    ->map(static function (Enrollment $enrollment, int $index) use ($presentSubject): array {
                        return $presentSubject([
                            'code' => $enrollment->subject?->code,
                            'name' => $enrollment->subject?->name,
                            'teacher' => $enrollment->professor?->name,
                            'professor_id' => $enrollment->professor_id,
                        ], $index);
                    }),
            )
            ->values();

        // Teachers who teach those subjects, to group them by period.
        // Docentes que imparten esas materias, para agruparlos por período.
        $professorIds = $subjects
            ->pluck('professor_id')
            ->filter()
            ->unique()
            ->values();

        $professors = $professorIds->isEmpty()
            ? collect()
            : User::query()
                ->with('professorProfile')
                ->whereIn('id', $professorIds->all())
                ->get()
                ->keyBy('id');

        // A teacher can teach in more than one period: grouped by both.
        // Un docente puede dictar en más de un período: se agrupa por ambos.
        $teachers = $subjects
            ->filter(static fn (array $subject): bool => $subject['professor_id'] !== null)
            ->groupBy(static fn (array $subject): string => $subject['professor_id'].'|'.$subject['period'])
            ->map(static function (Collection $rows) use ($professors, $activePeriodName): ?array {
                $professor = $professors->get((int) $rows->first()['professor_id']);

                if ($professor === null) {
                    return null;
                }

                $professorProfile = $professor->professorProfile;

                return [
                    'id' => $professor->id,
                    'name' => $professor->name,
                    'email' => $professor->email,
                    'department' => data_get($professorProfile, 'department') ?? 'Academia UPEL',
                    'academic_title' => data_get($professorProfile, 'academic_title') ?? 'Profesor',
                    'subjects' => $rows->pluck('subject')->filter()->unique()->values()->all(),
                    'periods' => $rows->pluck('pensum_period')->filter()->unique()->sort()->values()->all(),
                    'period' => $rows->pluck('period')->filter()->first() ?? $activePeriodName,
                    'profile_url' => route('student.professors.show', $professor->id, absolute: false),
                ];
            })
            ->filter()
            ->values();

        // Recent activity: grades published by the teacher, published
        // schedule, and admission application movements.
        // Actividad reciente: notas publicadas por el docente, horario
        // publicado y movimientos de la solicitud de admisión.
        $activity = collect();

        foreach ($enrollments as $enrollment) {
            $gradeRow = $gradeRows[$enrollment->id] ?? null;

            if ($gradeRow === null || $gradeRow['graded_at'] === null) {
                continue;
            }

            $activity->push([
                'id' => 'grades-'.$enrollment->id,
                'title' => 'Notas de '.($enrollment->subject?->name ?? 'la materia').' publicadas',
                'detail' => $gradeRow['graded_count'].' de '.$gradeRow['items_count'].' evaluaciones calificadas',
                'date' => $gradeRow['graded_at'],
                'tone' => 'green',
            ]);
        }

        $scheduleNotifications = $user->notifications()
            ->where('type', SchedulePublishedNotification::class)
            ->latest()
            ->take(2)
            ->get();

        foreach ($scheduleNotifications as $notification) {
            $activity->push([
                'id' => 'notification-'.$notification->id,
                'title' => (string) data_get($notification->data, 'title', 'Horario de clases'),
                'detail' => (string) data_get($notification->data, 'message', 'Se ha publicado tu horario de clases.'),
                'date' => $notification->created_at,
                'tone' => 'blue',
            ]);
        }

        if ($admission !== null) {
            foreach ($admission->statusHistories->sortByDesc('created_at')->take(2) as $history) {
                $isDocumentReview = $history->from_status === $history->to_status && $history->note !== null;

                $activity->push([
                    'id' => 'admission-'.$history->id,
                    'title' => $isDocumentReview
                        ? (string) $history->note
                        : 'Solicitud de admisión: '.$history->toLabel(),
                    'detail' => 'Movimiento del '.$history->created_at?->format('d/m/Y'),
                    'date' => $history->created_at,
                    'tone' => $history->toTone(),
                ]);
            }
        }

        // EN: Procedure requests requested and resolved by Control de Estudios
        // share the same chronological timeline as the admission movements.
        // ES: Los trámites solicitados y atendidos por Control de Estudios
        // comparten la misma línea de tiempo cronológica que la admisión.
        $procedures = ProcedureRequest::query()
            ->where('student_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(6)
            ->get();

        foreach ($procedures as $procedure) {
            if ($procedure->created_at !== null) {
                $activity->push([
                    'id' => 'procedure-requested-'.$procedure->id,
                    'title' => 'Solicitaste '.$procedure->typeLabel().' ('.$procedure->tracking_code.').',
                    'detail' => 'Movimiento del '.$procedure->created_at->format('d/m/Y'),
                    'date' => $procedure->created_at,
                    'tone' => 'amber',
                ]);
            }

            if ($procedure->reviewed_at === null || $procedure->statusEnum() === ProcedureRequestStatus::Pendiente) {
                continue;
            }

            $activity->push([
                'id' => 'procedure-reviewed-'.$procedure->id,
                'title' => 'Control de Estudios '.$procedure->statusEnum()->actionVerb()
                    .' tu solicitud '.$procedure->typeLabel().' ('.$procedure->tracking_code.').',
                'detail' => 'Movimiento del '.$procedure->reviewed_at->format('d/m/Y'),
                'date' => $procedure->reviewed_at,
                'tone' => $procedure->statusTone(),
            ]);
        }

        $recentActivity = $activity
            ->filter(static fn (array $item): bool => $item['date'] !== null)
            ->sortByDesc(static fn (array $item): int => $item['date']->getTimestamp())
            ->take(5)
            ->map(static fn (array $item): array => [
                'id' => $item['id'],
                'title' => $item['title'],
                'detail' => $item['detail'],
                'date' => $item['date']->format('d/m/Y'),
                'occurred_at' => $item['date']->toIso8601String(),
                'when' => self::humanDate($item['date']),
                'tone' => $item['tone'],
            ])
            ->values();

        // Upcoming plan evaluations the student hasn't graded yet.
        // Próximas evaluaciones del plan que el estudiante todavía no tiene
        // calificadas.
        $upcomingEvaluations = $enrollments
            ->flatMap(static fn (Enrollment $enrollment): array => collect($gradeRows[$enrollment->id]['upcoming'] ?? [])
                ->map(static fn (array $item): array => [
                    'id' => $enrollment->id.'|'.$item['date'].'|'.$item['title'],
                    'title' => $item['title'],
                    'subject' => $enrollment->subject?->name,
                    'code' => $enrollment->subject?->code,
                    'date' => $item['date'],
                    'scheduled_on' => $item['scheduled_on'],
                ])
                ->all())
            ->sortBy('date')
            ->take(4)
            ->values();

        // Each enrollment keeps its own grade. Attempts are numbered per
        // subject to show history without overwriting the previous result.
        // Cada inscripción conserva su propia nota. Se numeran los intentos por
        // materia para mostrar el historial sin sobrescribir el resultado anterior.
        $attemptsBySubject = $enrollments
            ->sortBy(static fn (Enrollment $enrollment): int => (int) $enrollment->academic_period_id)
            ->groupBy('subject_id');

        $attemptNumbers = [];
        $latestAttemptIds = [];
        foreach ($attemptsBySubject as $rows) {
            $ordered = $rows->values();
            $lastId = $ordered->last()?->id;

            foreach ($ordered as $index => $enrollment) {
                $attemptNumbers[$enrollment->id] = $index + 1;
                $latestAttemptIds[$enrollment->id] = $enrollment->id === $lastId;
            }
        }

        return [
            'profile' => $profile !== null ? [
                'id' => $profile->id,
                'student_code' => $profile->student_code,
                'career' => $profile->career?->name,
                'career_code' => $profile->career?->code,
                'modality' => $admission?->modalityLabel() ?? $profile->career?->modalityLabel(),
                'duration_periods' => $durationPeriods,
                'current_period' => (int) $profile->current_period,
                'status' => $profile->status,
                'status_label' => $profile->statusLabel(),
                'status_tone' => $profile->statusTone(),
                'admission_year' => $profile->admission_year,
                'cohort' => $profile->cohort,
                'graduation_year' => $profile->graduation_year,
                'phone' => $profile->phone ?? $admission?->phone,
                'personal_email' => $profile->personal_email ?? ($admission !== null ? $admission->email : $user->email),
                'address' => $profile->address ?? $admission?->address,
                'birth_date' => ($profile->birth_date ?? $admission?->birth_date)?->format('d/m/Y'),
                'birth_place' => $profile->birth_place,
                'emergency_contact' => $profile->emergency_contact,
                'shift' => $profile->shift ?? $admission?->shiftLabel(),
                'advisor' => $profile->advisor,
                'id_number' => $admission?->formattedIdNumber(),
                'id_number_raw' => $admission !== null
                    ? $admission->id_number
                    : preg_replace('/\D+/', '', (string) $profile->identity_document),
                'nationality' => $admission?->nationalityLabel(),
                'nationality_code' => $admission !== null ? $admission->nationality : 'V',
                'gender' => $admission?->genderLabel(),
                'gender_code' => $admission !== null ? $admission->gender : '',
                'birth_date_input' => ($profile->birth_date ?? $admission?->birth_date)?->toDateString(),
                'period_year' => $admission !== null ? $admission->period_year : $profile->admission_year,
                'admission_code' => $admission?->code,
            ] : null,
            'admission' => $admission !== null ? $this->admissionData($admission) : null,
            'document_types' => AdmissionDocumentType::options(),
            'documents_upload_url' => route('student.documents.store', absolute: false),
            'photo_url' => $profile?->avatarUrl(),
            'avatar_upload_url' => route('student.avatar.update', absolute: false),
            'summary' => [
                'average' => $average !== null ? round((float) $average, 1) : null,
                'subjects_count' => $enrollments->count(),
                'approved_count' => $approvedEnrollments->count(),
                'pending_count' => $pendingCount,
                'credits_total' => $totalCredits,
                'credits_approved' => $approvedCredits,
                'progress' => $totalCredits > 0
                    ? (int) round(($approvedCredits / $totalCredits) * 100)
                    : 0,
            ],
            'recent_activity' => $recentActivity,
            'upcoming_evaluations' => $upcomingEvaluations,
            'attempts' => [
                'max' => StudentEnrollment::MAX_FAILED_ATTEMPTS,
                'by_subject' => $attemptsBySubject
                    ->map(static fn (Collection $rows): array => [
                        'count' => $rows->count(),
                        'failed' => $rows->filter(
                            static fn (Enrollment $enrollment): bool => ($gradeRows[$enrollment->id]['condition'] ?? $enrollment->status) === 'reprobado',
                        )->count(),
                    ])
                    ->all(),
            ],
            'enrollments' => $enrollments->map(
                static function (Enrollment $enrollment) use ($attemptNumbers, $gradeRows, $latestAttemptIds): array {
                    $gradeRow = $gradeRows[$enrollment->id] ?? null;
                    $finalGrade = $enrollment->final_grade !== null ? (float) $enrollment->final_grade : null;

                    return [
                        'id' => $enrollment->id,
                        'subject_id' => $enrollment->subject_id,
                        'attempt' => $attemptNumbers[$enrollment->id] ?? 1,
                        'is_latest' => $latestAttemptIds[$enrollment->id] ?? true,
                        'subject' => $enrollment->subject?->name,
                        'code' => $enrollment->subject?->code,
                        'pensum_period' => $enrollment->subject?->period,
                        'credits' => $enrollment->subject?->credits,
                        'career' => $enrollment->subject?->career?->name,
                        'period' => $enrollment->academicPeriod?->name,
                        'professor' => $enrollment->professor?->name,
                        'definitive' => $gradeRow['definitive'] ?? $finalGrade,
                        'status' => $gradeRow['condition'] ?? $enrollment->status,
                        'status_label' => $gradeRow['condition_label'] ?? $enrollment->statusLabel(),
                        'status_tone' => $gradeRow['condition_tone'] ?? $enrollment->statusTone(),
                        'graded_count' => $gradeRow['graded_count'] ?? 0,
                        'items_count' => $gradeRow['items_count'] ?? 0,
                        'evaluations' => $gradeRow['evaluations'] ?? [],
                        'modality' => $enrollment->subject?->modalityLabel() ?? 'Online',
                    ];
                },
            )->values(),
            'subjects' => $subjects,
            'teachers' => $teachers,
            'curriculum' => $curriculum,
            'schedule' => $schedule,
            'active_period' => $activePeriodName,
        ];
    }

    /**
     * Describe una fecha en español para la línea de tiempo.
     *
     * EN: Anything newer than a minute reads "Ahora mismo"; older events use
     * Carbon's Spanish relative text ("hace 12 minutos", "hace 4 días").
     * ES: Lo más reciente que un minuto muestra «Ahora mismo»; los eventos
     * anteriores usan el texto relativo en español de Carbon.
     */
    private static function humanDate(CarbonInterface $date): string
    {
        $seconds = (int) abs(now()->diffInSeconds($date));

        if ($seconds < 60) {
            return 'Ahora mismo';
        }

        return $date->copy()->locale('es')->diffForHumans();
    }

    /**
     * Información del expediente de admisión disponible para el estudiante.
     *
     * @return array<string, mixed>
     */
    private function admissionData(Admission $admission): array
    {
        return [
            'code' => $admission->code,
            'status' => $admission->status,
            'status_label' => $admission->statusEnum() === AdmissionStatus::Convertida
                ? 'Estudiante'
                : $admission->statusLabel(),
            'status_tone' => $admission->statusTone(),
            'submitted_at' => $admission->submitted_at?->format('d/m/Y h:i A'),
            'reviewed_at' => $admission->reviewed_at?->format('d/m/Y h:i A'),
            'converted_at' => $admission->converted_at?->format('d/m/Y h:i A'),
            'period_year' => $admission->period_year,
            'career' => $admission->career?->name,
            'career_code' => $admission->career?->code,
            'modality' => $admission->modalityLabel(),
            'schedule' => $admission->scheduleLabel(),
            'shift' => $admission->shiftLabel(),
            'full_name' => $admission->fullName(),
            'first_name' => $admission->first_name,
            'last_name' => $admission->last_name,
            'nationality' => $admission->nationalityLabel(),
            'id_number' => $admission->id_number,
            'formatted_id_number' => $admission->formattedIdNumber(),
            'birth_date' => $admission->birth_date->format('d/m/Y'),
            'age' => $admission->age(),
            'gender' => $admission->genderLabel(),
            'email' => $admission->email,
            'phone' => $admission->phone,
            'address' => $admission->address,
            'high_school' => $admission->high_school,
            'high_school_year' => $admission->high_school_year,
            'high_school_average' => number_format((float) $admission->high_school_average, 2, ',', '.'),
            'review_notes' => $admission->review_notes,
            'tracking_url' => $admission->trackingUrl(),
            'documents' => $admission->documents->map(
                static fn (AdmissionDocument $document): array => [
                    'id' => $document->id,
                    'type' => $document->type,
                    'type_label' => $document->typeLabel(),
                    'status' => $document->status,
                    'status_label' => $document->statusLabel(),
                    'status_tone' => $document->statusTone(),
                    'original_name' => $document->original_name,
                    'size' => $document->humanSize(),
                    'notes' => $document->notes,
                    'uploaded_at' => $document->created_at?->format('d/m/Y'),
                    'is_previewable' => $document->isPreviewable(),
                    'is_required_for_graduation' => $document->typeEnum()->requiredForGraduation(),
                    'preview_url' => route('student.documents.preview', ['document' => $document->id], absolute: false),
                    'download_url' => route('student.documents.download', ['document' => $document->id], absolute: false),
                ],
            )->values(),
            'sni_document' => (static function () use ($admission): ?array {
                $document = $admission->documents->firstWhere('type', AdmissionDocumentType::RegistroSni->value);

                return [
                    'type' => AdmissionDocumentType::RegistroSni->value,
                    'label' => AdmissionDocumentType::RegistroSni->label(),
                    'description' => AdmissionDocumentType::RegistroSni->description(),
                    'required_for_graduation' => true,
                    'status' => $document?->status ?? 'missing',
                    'status_label' => $document?->statusLabel() ?? 'No cargado',
                    'status_tone' => $document?->statusTone() ?? 'red',
                    'notes' => $document?->notes,
                    'original_name' => $document?->original_name,
                    'size' => $document?->humanSize(),
                    'uploaded_at' => $document?->created_at?->format('d/m/Y'),
                    'is_previewable' => $document?->isPreviewable() ?? false,
                    'preview_url' => $document !== null ? route('student.documents.preview', ['document' => $document->id], absolute: false) : null,
                    'download_url' => $document !== null ? route('student.documents.download', ['document' => $document->id], absolute: false) : null,
                ];
            })(),
            'history' => AdmissionTimeline::present($admission->statusHistories),
        ];
    }

    /**
     * Actualiza el perfil exclusivo del estudiante autenticado.
     */
    public function updateProfile(UpdateOwnStudentProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $profile = $user->studentProfile()->firstOrFail();

        $admission = Admission::query()
            ->where('converted_user_id', $user->id)
            ->latest()
            ->first();

        DB::transaction(function () use ($admission, $profile, $user, $validated): void {
            if (isset($validated['name'])) {
                $user->update(['name' => $validated['name']]);
            }

            $profile->update([
                'phone' => $validated['phone'],
                'personal_email' => $validated['personal_email'],
                'address' => $validated['address'],
                'birth_place' => $validated['birth_place'] ?? null,
                'emergency_contact' => $validated['emergency_contact'] ?? null,
                'birth_date' => $validated['birth_date'] ?? $profile->birth_date,
                'identity_document' => $validated['id_number'] ?? $profile->identity_document,
            ]);

            if ($admission !== null) {
                $identityFields = array_filter([
                    'nationality' => $validated['nationality'] ?? null,
                    'id_number' => $validated['id_number'] ?? null,
                    'birth_date' => $validated['birth_date'] ?? null,
                    'gender' => $validated['gender'] ?? null,
                ], static fn (mixed $value): bool => $value !== null);

                if ($identityFields !== []) {
                    $admission->update($identityFields);
                }
            }
        });

        return back()->with('success', '¡Perfil actualizado correctamente!');
    }
}
