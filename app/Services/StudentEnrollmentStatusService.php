<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\User;
use App\Support\AdmissionWindow;
use App\Support\StudentEnrollment;

/**
 * Single source of truth for the student enrollment window status.
 * Fuente única de verdad para el estado de la ventana de inscripción.
 *
 * EN: Centralizes the calculation previously duplicated between
 * HandleInertiaRequests, StudentEnrollmentController and LandingController.
 * It always wraps AdmissionWindow so the rule exists in exactly one place, and
 * it returns the exact same payload shape the frontend already consumes
 * (`studentEnrollment` Inertia prop) — never change keys without migrating the
 * frontend types first.
 * ES: Centraliza el cálculo antes duplicado entre HandleInertiaRequests,
 * StudentEnrollmentController y LandingController. Siempre envuelve
 * AdmissionWindow para que la regla exista en un único lugar, y devuelve
 * exactamente la misma forma de payload que el frontend ya consume (prop de
 * Inertia `studentEnrollment`); nunca cambies las claves sin migrar antes los
 * tipos del frontend.
 */
class StudentEnrollmentStatusService
{
    /**
     * EN: Suspension message shared by the middleware, the portal banners and
     * the enrollment page. Kept verbatim because tests and UI pin its wording.
     * ES: Mensaje de suspensión compartido por el middleware, los banners del
     * portal y la página de inscripción. Se mantiene literal porque pruebas e
     * interfaz fijan su redacción.
     */
    public const SUSPENSION_MESSAGE = 'Has reprobado una materia por tercera vez. Debes dirigirte a control de estudios.';

    /**
     * EN: Enrollment window rules are date/settings based, so the support
     * class is stateless and safe to instantiate on demand.
     * ES: Las reglas de la ventana de inscripción se basan en fechas y
     * ajustes, así que la clase de soporte es apátrida y puede instanciarse
     * bajo demanda.
     */
    private AdmissionWindow $window;

    public function __construct(private readonly StudentSuspensionService $suspensions)
    {
        $this->window = new AdmissionWindow;
    }

    /**
     * Enrollment status payload for the student portal (Inertia prop shape).
     * Estado de inscripción para el portal del estudiante (forma de la prop de Inertia).
     *
     * @return array{is_open: bool, submitted: bool, is_suspended: bool, suspension_message: string|null, suspension_resolution: string|null, url: string, opens_at: string, closes_at: string, reason: string}
     */
    public function status(?User $user): array
    {
        $empty = [
            'is_open' => false,
            'submitted' => false,
            'is_suspended' => false,
            'suspension_message' => null,
            'url' => '',
            'opens_at' => '',
            'closes_at' => '',
            'reason' => '',
        ];

        if ($user === null || ! $user->isStudent()) {
            return $empty;
        }

        $suspended = StudentEnrollment::for($user)->suspendedSubjects();
        $suspension = $this->suspensions->sync($user);

        return [
            'is_open' => $this->windowIsOpen() && $suspended->isEmpty(),
            'submitted' => Enrollment::query()
                ->where('student_id', $user->id)
                ->whereHas('academicPeriod', static fn ($query) => $query->where('ends_at', '>=', now()))
                ->exists(),
            'is_suspended' => $suspended->isNotEmpty(),
            'suspension_message' => $suspended->isNotEmpty() ? self::SUSPENSION_MESSAGE : null,
            'suspension_resolution' => $suspension?->resolution->label(),
            'url' => route('student.enrollment.index', absolute: false),
            'opens_at' => $this->windowOpensAtFormatted(),
            'closes_at' => $this->windowClosesAtFormatted(),
            'reason' => $this->window->enrollmentClosureContext()['reason'],
        ];
    }

    /**
     * Whether the formal enrollment window is currently open.
     * Indica si la ventana de inscripción formal está abierta.
     */
    public function windowIsOpen(): bool
    {
        return $this->window->isEnrollmentOpen();
    }

    /**
     * Enrollment start date formatted for the Venezuelan UI (d/m/Y).
     * Fecha de inicio de inscripción formateada para la interfaz (d/m/Y).
     */
    public function windowOpensAtFormatted(): string
    {
        return $this->window->enrollmentOpensAt()->format('d/m/Y');
    }

    /**
     * Enrollment end date formatted for the Venezuelan UI (d/m/Y).
     * Fecha de cierre de inscripción formateada para la interfaz (d/m/Y).
     */
    public function windowClosesAtFormatted(): string
    {
        return $this->window->enrollmentClosesAt()->format('d/m/Y');
    }

    /**
     * Enrollment start date as ISO-8601 for public countdowns.
     * Fecha de inicio de inscripción en ISO-8601 para cuenta regresivas públicas.
     */
    public function windowOpensAtIso(): string
    {
        return $this->window->enrollmentOpensAt()->toIso8601String();
    }

    /**
     * Flash message shown when a student opens the enrollment page while the
     * window is closed. Kept verbatim: tests pin its wording.
     * Mensaje flash cuando el estudiante abre la página de inscripción con la
     * ventana cerrada. Se mantiene literal: las pruebas fijan su redacción.
     */
    public function closedWindowMessage(): string
    {
        return 'La inscripción de materias está cerrada. Solo podrás realizarla entre el '
            .$this->windowOpensAtFormatted().' y el '.$this->windowClosesAtFormatted().'.';
    }

    /**
     * Flash message shown when the enrollment sheet is requested while the
     * window is closed. Kept verbatim: tests pin its wording.
     * Mensaje flash cuando se pide la planilla de inscripción con la ventana
     * cerrada. Se mantiene literal: las pruebas fijan su redacción.
     */
    public function closedSheetMessage(): string
    {
        return 'La planilla de inscripción no está disponible porque la ventana de inscripción está cerrada.';
    }

    /**
     * Abort message used when saving enrollments outside the window.
     * Mensaje de aborto al guardar inscripciones fuera de la ventana.
     */
    public function closedSaveMessage(): string
    {
        return 'La ventana de inscripciones está cerrada.';
    }
}
