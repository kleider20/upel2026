import { Head } from '@inertiajs/react';
import { ScheduleTable } from '@/components/student/modules/MySchedule';
import StudentLayout from '@/layouts/student-layout';
import type { StudentDashboardProps } from '@/types/student';

export default function StudentSchedule(props: StudentDashboardProps) {
    return (
        <>
            <Head title="Mi Horario · Portal Estudiantil UPEL" />

            <StudentLayout activeTab="schedule">
                {props.schedule ? (
                    <ScheduleTable schedule={props.schedule} subjects={props.schedule.subjects} />
                ) : null}
            </StudentLayout>
        </>
    );
}
