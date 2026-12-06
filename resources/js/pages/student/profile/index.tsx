import { Head } from '@inertiajs/react';
import { MyProfile } from '@/components/student/modules/MyProfile';
import StudentLayout from '@/layouts/student-layout';
import type { StudentDashboardProps } from '@/types/student';

export default function StudentProfile(props: StudentDashboardProps) {
    return (
        <>
            <Head title="Mi Perfil · Portal Estudiantil UPEL" />

            <StudentLayout activeTab="perfil">
                <MyProfile {...props} />
            </StudentLayout>
        </>
    );
}
