import { Head } from '@inertiajs/react';
import { MyCareerCurriculum } from '@/components/student/modules/MyCareerCurriculum';
import StudentLayout from '@/layouts/student-layout';
import type { StudentDashboardProps } from '@/types/student';

export default function StudentCurriculum(props: StudentDashboardProps) {
    return (
        <>
            <Head title="Mi Carrera y Pénsum · Portal Estudiantil UPEL" />

            <StudentLayout activeTab="curriculum">
                <MyCareerCurriculum {...props} />
            </StudentLayout>
        </>
    );
}
