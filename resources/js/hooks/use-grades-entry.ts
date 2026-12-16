import { useMemo, useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import { toast } from 'sonner';
import {
    accumulatedTen,
    formatScore,
    parseScore,
    sanitizeScoreInput,
    type GradingLimits,
} from '@/lib/evaluation-plan';
import planRoutes from '@/routes/professor/plans';
import { update as gradeUpdate } from '@/routes/professor/grades';

/**
 * EN: Evaluation item of the plan, enough to render the grades sheet.
 * ES: Evaluación del plan con lo necesario para pintar la planilla de notas.
 */
export type GradeItem = {
    id: number;
    position: number;
    title: string;
    weight: number;
    scheduled_on: string;
};

/**
 * EN: Student of the plan roster with the already-saved scores.
 * ES: Estudiante del roster del plan con las notas ya guardadas.
 */
export type GradeRow = {
    student_id: number;
    enrollment_id: number | null;
    enrolled: boolean;
    student_name: string;
    student_code: string | null;
    cohort: string | null;
    current_cohort: string | null;
    scores: Record<string, number | null>;
    definitive: number | null;
    definitive_ten: number | null;
    approved: boolean | null;
};

/**
 * EN: Sheet row with the live accumulated definitive grade.
 * ES: Fila de la planilla con la definitiva acumulada en vivo.
 */
export type GradedRow<TRow extends GradeRow = GradeRow> = TRow & {
    scoresByItem: Record<number, number | null>;
    definitive: number | null;
    definitiveTen: number | null;
    approved: boolean | null;
};

/**
 * EN: Draft key of a cell: student and evaluation.
 * ES: Clave del borrador de una celda: estudiante y evaluación.
 */
export const cellKey = (studentId: number, itemId: number): string =>
    `${studentId}-${itemId}`;

type EvaluationGradesOptions<TRow extends GradeRow> = {
    planId: number;
    items: GradeItem[];
    students: TRow[];
    limits: GradingLimits;
};

/**
 * EN: Domain hook for the professor's grades entry. Keeps the per-cell drafts
 * of the evaluation-plan sheet, computes the live weighted definitive score
 * (scale validated against the plan limits: max per item, passing grade and
 * total weight) and saves the whole section with a single PUT to the plan
 * scores endpoint. UI only: the backend re-validates every score range and
 * the section ownership on save.
 * ES: Hook de dominio para la carga de notas del docente. Mantiene los
 * borradores por celda de la planilla del plan de evaluación, calcula la
 * definitiva ponderada en vivo (escala validada contra los límites del plan:
 * máximo por evaluación, nota aprobatoria y ponderación total) y guarda la
 * sección completa con un solo PUT al endpoint de notas del plan. Solo UI: el
 * backend revalida cada rango de notas y la titularidad de la sección al
 * guardar.
 */
export function useGradesEntry<TRow extends GradeRow>({
    planId,
    items,
    students,
    limits,
}: EvaluationGradesOptions<TRow>) {
    const [drafts, setDrafts] = useState<Record<string, string>>(() => {
        const initial: Record<string, string> = {};

        for (const student of students) {
            for (const item of items) {
                const value = student.scores[String(item.id)];
                initial[cellKey(student.student_id, item.id)] =
                    value === null || value === undefined
                        ? ''
                        : formatScore(value, 2);
            }
        }

        return initial;
    });
    const [saving, setSaving] = useState(false);

    const totalWeight = items.reduce((total, item) => total + item.weight, 0);

    const rows = useMemo(
        () =>
            students.map((student): GradedRow<TRow> => {
                const scoresByItem: Record<number, number | null> = {};
                const entries = items.map((item) => {
                    const score = parseScore(
                        drafts[cellKey(student.student_id, item.id)] ?? '',
                        limits.max_item_score,
                    );

                    scoresByItem[item.id] = score;

                    return { score, weight: item.weight };
                });
                const definitiveTen = accumulatedTen(entries);
                const definitive =
                    definitiveTen === null
                        ? null
                        : Math.round(definitiveTen * 2 * 100) / 100;
                const complete =
                    items.length > 0 &&
                    entries.every((entry) => entry.score !== null) &&
                    totalWeight >= limits.total_weight;

                return {
                    ...student,
                    scoresByItem,
                    definitive,
                    definitiveTen,
                    approved:
                        definitiveTen === null || !complete
                            ? null
                            : definitiveTen >= limits.passing_grade,
                };
            }),
        [
            drafts,
            items,
            limits.max_item_score,
            limits.passing_grade,
            limits.total_weight,
            students,
            totalWeight,
        ],
    );

    const averages = useMemo(
        () =>
            items.map((item) => {
                const scores = rows
                    .map((row) =>
                        parseScore(
                            drafts[cellKey(row.student_id, item.id)] ?? '',
                            limits.max_item_score,
                        ),
                    )
                    .filter((score): score is number => score !== null);

                return scores.length === 0
                    ? null
                    : Math.round(
                          (scores.reduce((total, score) => total + score, 0) /
                              scores.length) *
                              100,
                      ) / 100;
            }),
        [drafts, items, limits.max_item_score, rows],
    );

    const gradedCells = rows.reduce(
        (total, row) =>
            total +
            items.filter(
                (item) =>
                    parseScore(
                        drafts[cellKey(row.student_id, item.id)] ?? '',
                        limits.max_item_score,
                    ) !== null,
            ).length,
        0,
    );

    const setCell = (studentId: number, itemId: number, value: string) => {
        const { value: sanitized, clamped } = sanitizeScoreInput(
            value,
            limits.max_item_score,
        );

        if (clamped) {
            // EN: Input above the plan limit is clamped and announced.
            // ES: La entrada por encima del límite del plan se reajusta y se avisa.
            toast.warning(
                `La nota máxima por evaluación es ${limits.max_item_score}. La nota se reajustó a ${limits.max_item_score}.`,
                { id: 'evaluation-score-max' },
            );
        }

        setDrafts((current) => ({
            ...current,
            [cellKey(studentId, itemId)]: sanitized,
        }));
    };

    const saveScores = () => {
        const scores = students.flatMap((student) =>
            items.map((item) => ({
                item_id: item.id,
                student_id: student.student_id,
                score: parseScore(
                    drafts[cellKey(student.student_id, item.id)] ?? '',
                    limits.max_item_score,
                ),
            })),
        );

        router.put(
            planRoutes.scores.update.url({ plan: planId }),
            { scores },
            {
                preserveScroll: true,
                onStart: () => setSaving(true),
                onFinish: () => setSaving(false),
            },
        );
    };

    return {
        drafts,
        rows,
        averages,
        gradedCells,
        saving,
        setCell,
        saveScores,
    };
}

/**
 * EN: Target of the final-grade modal for one student enrollment.
 * ES: Objetivo del modal de nota final de una inscripción de estudiante.
 */
export type FinalGradeTarget = {
    enrollment_id: number;
    student_name: string | null;
    student_code: string | null;
    subject_name: string;
    grade: number | null;
};

/**
 * EN: Domain hook for the final-grade modal: holds the draft of the final
 * score (0–10 scale, one decimal), validates the range and saves it for the
 * student's enrollment. UI only: the backend re-validates the range and the
 * enrollment ownership.
 * ES: Hook de dominio para el modal de nota final: mantiene el borrador de la
 * nota definitiva (escala 0–10, un decimal), valida el rango y la guarda para
 * la inscripción del estudiante. Solo UI: el backend revalida el rango y la
 * titularidad de la inscripción.
 */
export function useFinalGradeEntry(target: FinalGradeTarget | null) {
    const { data, setData, put, processing, errors, reset } = useForm({
        final_grade:
            target?.grade !== null && target?.grade !== undefined
                ? String(target.grade)
                : '',
    });

    const save = (onSaved?: () => void) => {
        if (!target) {
            return;
        }

        put(gradeUpdate.url(target.enrollment_id), {
            preserveScroll: true,
            onSuccess: () => {
                onSaved?.();
                reset('final_grade');
            },
        });
    };

    return {
        data,
        setData,
        processing,
        errors,
        save,
    };
}
