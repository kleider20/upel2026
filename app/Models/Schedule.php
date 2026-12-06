<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCampus;
use App\Support\StudentSchedule;
use Database\Factories\ScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $career_id
 * @property int $period
 * @property string $cohort
 * @property Carbon|null $starts_on
 * @property Carbon|null $ends_on
 * @property string|null $study_schedule
 * @property string|null $modality
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Career $career
 * @property-read Collection<int, Subject> $subjects
 */
#[Fillable([
    'campus_id', 'career_id', 'period', 'cohort', 'starts_on', 'ends_on', 'study_schedule', 'modality'])]
class Schedule extends Model
{
    use BelongsToCampus;

    /** @use HasFactory<ScheduleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Career, $this>
     */
    public function career(): BelongsTo
    {
        return $this->belongsTo(Career::class);
    }

    /**
     * Materias seleccionadas para cada franja del horario.
     *
     * La posición define qué patrón de horas de la plantilla oficial usa la
     * materia y en qué fila del horario se muestra.
     *
     * @return BelongsToMany<Subject, $this>
     */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'schedule_subjects')
            ->withPivot('position', 'professor_id', 'classroom_id', 'teacher_name', 'dates', 'date_times', 'starts_at', 'ends_at')
            ->withTimestamps()
            ->orderBy('schedule_subjects.position');
    }

    /**
     * Etiqueta romana del período académico.
     */
    public function periodLabel(): string
    {
        return StudentSchedule::roman($this->period);
    }

    /**
     * Construye el horario completo con el formato oficial.
     *
     * @return array<string, mixed>
     */
    public function toScheduleArray(?string $studySchedule = null, bool $forPdf = false): array
    {
        $this->loadMissing(['career', 'subjects.professors']);

        $professorIds = $this->subjects
            ->pluck('pivot.professor_id')
            ->filter()
            ->unique()
            ->values();

        $assignedProfessors = $professorIds->isEmpty()
            ? new Collection
            : User::query()->whereKey($professorIds->all())->get()->keyBy('id');

        $classroomIds = $this->subjects
            ->pluck('pivot.classroom_id')
            ->filter()
            ->unique()
            ->values();

        $classrooms = $classroomIds->isEmpty()
            ? new Collection
            : Classroom::query()->whereKey($classroomIds->all())->get()->keyBy('id');

        $subjects = $this->subjects
            ->map(static function (Subject $subject) use ($assignedProfessors, $classrooms): array {
                $chosenProfessorId = $subject->pivot->professor_id;
                $chosenProfessor = $chosenProfessorId !== null
                    ? $assignedProfessors->get((int) $chosenProfessorId)
                    : null;
                $chosenTeacherName = trim((string) ($subject->pivot->teacher_name ?? ''));
                $matchedProfessor = $chosenProfessor;

                if ($matchedProfessor === null && $chosenTeacherName !== '') {
                    $matchedProfessor = $subject->professors->first(
                        static fn (User $professor): bool => mb_strtolower($professor->name) === mb_strtolower($chosenTeacherName),
                    );
                }

                $dates = $subject->pivot->dates;

                if (is_string($dates)) {
                    $dates = json_decode($dates, true);
                }

                $dateTimes = $subject->pivot->date_times;

                if (is_string($dateTimes)) {
                    $dateTimes = json_decode($dateTimes, true);
                }

                return [
                    'position' => (int) $subject->pivot->position,
                    'code' => $subject->code,
                    'name' => $subject->name,
                    'teacher' => $matchedProfessor?->name
                        ?? ($chosenTeacherName !== '' ? $chosenTeacherName : null)
                        ?? $subject->professors->first()?->name,
                    'professor_id' => $matchedProfessor?->id
                        ?? ($chosenTeacherName === '' ? $subject->professors->first()?->id : null),
                    'classroom_id' => $subject->pivot->classroom_id !== null
                        ? (int) $subject->pivot->classroom_id
                        : null,
                    'classroom' => $subject->pivot->classroom_id !== null
                        ? $classrooms->get((int) $subject->pivot->classroom_id)?->label()
                        : null,
                    'modality' => $subject->modality,
                    'dates' => is_array($dates) ? array_values($dates) : [],
                    'date_times' => is_array($dateTimes) ? $dateTimes : [],
                    'starts_at' => $subject->pivot->starts_at,
                    'ends_at' => $subject->pivot->ends_at,
                ];
            })
            ->all();

        return StudentSchedule::build(
            (string) $this->career->name,
            $this->period,
            $this->cohort,
            $this->study_schedule ?? $studySchedule,
            $subjects === [] ? null : $subjects,
            $this->starts_on?->toDateString(),
            $this->ends_on?->toDateString(),
            $forPdf,
        );
    }
}
