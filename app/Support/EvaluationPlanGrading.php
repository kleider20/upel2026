<?php

namespace App\Support;

/**
 * Evaluation plan weighting rules.
 * Reglas de ponderación de los planes de evaluación.
 *
 * Each assessment is worth 5% to 20% and the plan cannot exceed 100%.
 * Cada evaluación vale entre 5 % y 20 % y el plan no puede superar el 100 %.
 *
 * Scores for each assessment are entered on a 1-20 scale. The final grade on
 * a 1-10 scale is the sum of the weighted contributions of each graded
 * assessment (score / 2 * percentage), so it only reaches the full 10-point
 * scale when the plan is 100% graded; 6 is the minimum passing grade.
 * Las notas de cada evaluación se cargan en la escala de 1 a 20. La definitiva
 * sobre 10 es la suma de los aportes de cada evaluación calificada
 * (nota / 2 * porcentaje), así que solo llega a la escala completa cuando el
 * plan está 100 % calificado; 6 es la mínima aprobatoria.
 */
final class EvaluationPlanGrading
{
    /**
     * Minimum percentage for a single assessment.
     * Porcentaje mínimo de una sola evaluación.
     */
    public const MIN_ITEM_WEIGHT = 5;

    /**
     * Maximum percentage for a single assessment.
     * Porcentaje máximo de una sola evaluación.
     */
    public const MAX_ITEM_WEIGHT = 20;

    /**
     * Total plan percentage.
     * Porcentaje total del plan.
     */
    public const TOTAL_WEIGHT = 100;

    /**
     * Maximum score for each assessment (1-20 scale).
     * Nota máxima de cada evaluación (escala 1-20).
     */
    public const MAX_ITEM_SCORE = 20.0;

    /**
     * Minimum passing grade on the 1-10 scale.
     * Nota mínima aprobatoria sobre la escala de 1 a 10.
     */
    public const PASSING_GRADE = 6.0;

    /**
     * Final grade scale.
     * Escala de la nota definitiva.
     */
    public const FINAL_SCALE = 10;

    /**
     * Contribution of one assessment to the final 1-10 grade:
     * the score converted to 1-10 multiplied by the percentage weight in the plan.
     * Aporte de una evaluación a la definitiva sobre 10: la nota llevada a la
     * escala de 1 a 10 multiplicada por el porcentaje que pesa en el plan.
     *
     * Formula / Fórmula: contribution = round((score / 2) * (weight / 100), 2)
     */
    public static function contribution(?float $score, int $weight): ?float
    {
        $scoreTen = self::toScaleTen($score);

        return $scoreTen === null || $weight <= 0
            ? null
            : round($scoreTen * ($weight / 100), 2);
    }

    /**
     * Accumulated final grade on 1-10: sum of contributions from graded
     * assessments, without normalizing by missing percentage.
     * Definitiva acumulada sobre 10: suma de los aportes de las evaluaciones
     * calificadas, sin normalizar por el porcentaje faltante.
     *
     * Formula / Fórmula: accumulated = round(sum(contribution_i for graded i)), 2)
     * Only graded entries (non-null contribution) are counted.
     * Solo se cuentan las entradas calificadas (aporte no nulo).
     *
     * @param  array<int, array{score: float|null, weight: int}>  $entries
     */
    public static function accumulatedTen(array $entries): ?float
    {
        $total = 0.0;
        $graded = 0;

        foreach ($entries as $entry) {
            $contribution = self::contribution($entry['score'], $entry['weight']);

            if ($contribution === null) {
                continue;
            }

            $total += $contribution;
            $graded++;
        }

        return $graded === 0 ? null : round($total, 2);
    }

    /**
     * Converts a score from the 1-20 scale to the 1-10 scale.
     * Convierte una nota de la escala 1-20 a la escala 1-10.
     *
     * Formula / Fórmula: scoreTen = round(score / 2, 2)
     */
    public static function toScaleTen(?float $score): ?float
    {
        return $score === null ? null : round($score / 2, 2);
    }

    /**
     * Indicates whether a 1-10 grade passes the curricular unit.
     * Only resolved when the plan is complete and all its scores are loaded.
     * Indica si una nota sobre 10 aprueba la unidad curricular. Solo se
     * resuelve cuando el plan está completo y todas sus notas cargadas.
     *
     * Rule / Regla: approved when scoreTen >= PASSING_GRADE (6.0) and plan is complete.
     * Aprobado cuando scoreTen >= PASSING_GRADE (6.0) y el plan está completo.
     */
    public static function isApproved(?float $scoreTen, bool $complete): ?bool
    {
        return $scoreTen === null || ! $complete
            ? null
            : $scoreTen >= self::PASSING_GRADE;
    }

    /**
     * Percentage still unassigned in the plan.
     * Porcentaje que falta por asignar en el plan.
     *
     * Formula / Fórmula: max(0, TOTAL_WEIGHT - totalWeight)
     */
    public static function missingWeight(int $totalWeight): int
    {
        return max(0, self::TOTAL_WEIGHT - $totalWeight);
    }

    /**
     * Weighting rules shared with the frontend.
     * Reglas de ponderación compartidas con el frontend.
     *
     * @return array{
     *     min_item_weight: int,
     *     max_item_weight: int,
     *     total_weight: int,
     *     max_item_score: float,
     *     passing_grade: float,
     *     final_scale: int
     * }
     */
    public static function limits(): array
    {
        return [
            'min_item_weight' => self::MIN_ITEM_WEIGHT,
            'max_item_weight' => self::MAX_ITEM_WEIGHT,
            'total_weight' => self::TOTAL_WEIGHT,
            'max_item_score' => self::MAX_ITEM_SCORE,
            'passing_grade' => self::PASSING_GRADE,
            'final_scale' => self::FINAL_SCALE,
        ];
    }
}
