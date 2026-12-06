<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Enrollment;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\ProfessorAssignments;
use App\Support\StudentProfilePrivacy;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfessorStudentController extends Controller
{
    /**
     * Perfil público de un estudiante del cohorte o de las materias del docente.
     *
     * Nunca se comparten datos privados (identidad, contacto, documentos ni
     * historial de admisión): solo la información que StudentProfilePrivacy
     * marca como pública.
     */
    public function show(Request $request, StudentProfile $student): Response
    {
        /** @var User $professor */
        $professor = $request->user();

        $assignedSubjects = ProfessorAssignments::subjects($professor);
        $assignedSubjectIds = $assignedSubjects->modelKeys();
        $assignedCareerIds = $assignedSubjects->pluck('career_id')->unique()->all();

        $isEnrolled = Enrollment::query()
            ->where('student_id', $student->user_id)
            ->whereIn('subject_id', $assignedSubjectIds)
            ->exists();

        $isInCohort = $student->status === 'is_active'
            && $student->career_id !== null
            && in_array($student->career_id, $assignedCareerIds, true);

        abort_unless($isEnrolled || $isInCohort, 404, 'El estudiante no pertenece a tus materias.');

        $student->loadMissing('user', 'career');

        $admission = Admission::query()
            ->where('converted_user_id', $student->user_id)
            ->latest()
            ->first();

        $average = Enrollment::query()
            ->where('student_id', $student->user_id)
            ->whereNotNull('final_grade')
            ->avg('final_grade');

        return Inertia::render('professor/students/show', [
            'student' => [
                'student_code' => $student->student_code,
                ...StudentProfilePrivacy::publicData($student, $admission, $average !== null ? (float) $average : null),
            ],
        ]);
    }
}
