import { createInertiaApp } from '@inertiajs/react';
import { PrimeReactProvider } from 'primereact/api';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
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
                            className:
                                'p-badge p-badge-danger inline-flex min-h-5 min-w-[20px] items-center justify-center rounded-full bg-red-600 px-1.5 text-[11px] font-bold leading-none text-white shadow-sm',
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
