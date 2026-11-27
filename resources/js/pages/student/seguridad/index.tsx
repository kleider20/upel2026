import { Head } from '@inertiajs/react';
import { MiSeguridad } from '@/components/student/modules/MiSeguridad';
import StudentLayout from '@/layouts/student-layout';

type Props = {
    email: string;
    passwordRules: string;
    canManageTwoFactor: boolean;
    twoFactorEnabled: boolean;
    requiresConfirmation: boolean;
};

export default function StudentSeguridad(props: Props) {
    return (
        <>
            <Head title="Seguridad de la Cuenta · Portal Estudiantil UPEL" />

            <StudentLayout activeTab="seguridad">
                <MiSeguridad {...props} />
            </StudentLayout>
        </>
    );
}
