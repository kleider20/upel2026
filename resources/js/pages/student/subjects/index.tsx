import { Head } from '@inertiajs/react';
import { MySubjects } from '@/components/student/modules/MySubjects';
import StudentLayout from '@/layouts/student-layout';
import type { StudentDashboardProps } from '@/types/student';

export default function StudentSubjects(props: StudentDashboardProps) {
    return (
        <>
            <Head title="Mis Materias · Portal Estudiantil UPEL" />

            <StudentLayout activeTab="materias">
                <MySubjects {...props} />
            </StudentLayout>
        </>
    );
}
