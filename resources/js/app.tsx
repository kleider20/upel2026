import { createInertiaApp } from '@inertiajs/react';
import { PrimeReactProvider } from 'primereact/api';
import { badgeRootClassName } from '@/components/ui/count-badge';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';

// EN: Load Echo/Reverb only when credentials exist; otherwise the realtime hook
// falls back to polling. ES: Carga Echo/Reverb solo cuando hay credenciales;
// en caso contrario el hook de tiempo real usa sondeo.
if (import.meta.env.VITE_REVERB_APP_KEY) {
    void import('@/echo').then(({ bootEcho }) => bootEcho());
}
import AdminLayout from '@/layouts/admin-layout';
import AdmissionsLayout from '@/layouts/admissions-layout';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import ProfessorLayout from '@/layouts/professor-layout';
import SettingsLayout from '@/layouts/settings/layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name.startsWith('landing/'):
            case name.startsWith('campuses/'):
            case name.startsWith('nucleos/'):
            case name === 'admin/login':
            case name === 'auth/login':
            case name === 'auth/forgot-password':
            case name === 'auth/reset-password':
            case name === 'auth/define-password':
            case name.startsWith('student/'):
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('admissions/'):
                return AdmissionsLayout;
            case name.startsWith('admin/'):
                return AdminLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            case name === 'dashboard/professor':
            case name.startsWith('dashboard/professor/'):
            case name.startsWith('professor/'):
                return ProfessorLayout;
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp: (app) => (
        <PrimeReactProvider
            value={{
                unstyled: true,
                pt: {
                    badge: {
                        root: {
                            className: badgeRootClassName,
                        },
                    },
                },
            }}
        >
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        </PrimeReactProvider>
    ),
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load... | Esto establecerá el modo claro / oscuro al cargar...
initializeTheme();
