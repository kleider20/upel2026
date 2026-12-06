import { Head } from '@inertiajs/react';
import { MyProfessors } from '@/components/student/modules/MyProfessors';
import StudentLayout from '@/layouts/student-layout';
import type { StudentDashboardProps } from '@/types/student';

export default function StudentProfessors(props: StudentDashboardProps) {
    return (
        <>
            <Head title="Mis Profesores · Portal Estudiantil UPEL" />

            <StudentLayout activeTab="profesores">
                <MyProfessors {...props} />
            </StudentLayout>
        </>
    );
}
