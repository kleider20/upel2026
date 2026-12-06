import { Head } from '@inertiajs/react';
import { MyApplication } from '@/components/student/modules/MyApplication';
import StudentLayout from '@/layouts/student-layout';
import type { StudentDashboardProps } from '@/types/student';

export default function StudentApplication(props: StudentDashboardProps) {
    return (
        <>
            <Head title="Mi Solicitud de Admisión · Portal Estudiantil UPEL" />

            <StudentLayout activeTab="solicitud">
                <MyApplication {...props} />
            </StudentLayout>
        </>
    );
}
