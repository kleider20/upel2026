import { Head } from '@inertiajs/react';
import { MyProcedures } from '@/components/student/modules/MyProcedures';
import StudentLayout from '@/layouts/student-layout';
import type { StudentDashboardProps } from '@/types/student';

export default function StudentProcedures(props: StudentDashboardProps) {
    return (
        <>
            <Head title="Mis Trámites y Constancias · Portal Estudiantil UPEL" />

            <StudentLayout activeTab="tramites">
                <MyProcedures {...props} />
            </StudentLayout>
        </>
    );
}
