import { Head } from '@inertiajs/react';
import { MySecurity } from '@/components/student/modules/MySecurity';
import StudentLayout from '@/layouts/student-layout';

type Props = {
    email: string;
    passwordRules: string;
    canManageTwoFactor: boolean;
    twoFactorEnabled: boolean;
    requiresConfirmation: boolean;
};

export default function StudentSecurity(props: Props) {
    return (
        <>
            <Head title="Seguridad de la Cuenta · Portal Estudiantil UPEL" />

            <StudentLayout activeTab="seguridad">
                <MySecurity {...props} />
            </StudentLayout>
        </>
    );
}
