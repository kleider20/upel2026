import type { Auth } from '@/types/auth';
import type { AdminBadges, AdminReviewRequestsData } from '@/types/admin';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            adminReviewRequests: AdminReviewRequestsData;
            adminBadges: AdminBadges;
            [key: string]: unknown;
        };
    }
}
