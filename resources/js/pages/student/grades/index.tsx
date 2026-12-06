import { Head } from '@inertiajs/react';
import { MyGrades } from '@/components/student/modules/MyGrades';
import StudentLayout from '@/layouts/student-layout';
import type { StudentDashboardProps } from '@/types/student';

export default function StudentGrades(props: StudentDashboardProps) {
    return (
        <>
            <Head title="Mis Calificaciones · Portal Estudiantil UPEL" />

            <StudentLayout activeTab="calificaciones">
                <MyGrades {...props} />
            </StudentLayout>
        </>
    );
}
