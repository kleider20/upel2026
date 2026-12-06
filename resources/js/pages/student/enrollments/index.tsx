import { Head } from '@inertiajs/react';
import { MyEnrollments } from '@/components/student/modules/MyEnrollments';
import StudentLayout from '@/layouts/student-layout';
import type { StudentEnrollmentPayload } from '@/types/student';

export default function StudentEnrollments({
    enrollment,
}: {
    enrollment: StudentEnrollmentPayload;
}) {
    return (
        <>
            <Head title="Inscripción de Materias · Portal Estudiantil UPEL" />

            <StudentLayout activeTab="inscripciones">
                <MyEnrollments enrollment={enrollment} />
            </StudentLayout>
        </>
    );
}
