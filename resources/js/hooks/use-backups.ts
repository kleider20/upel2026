import { useState } from 'react';
import type { FormEvent } from 'react';
import { router, useForm } from '@inertiajs/react';

/**
 * EN: Settings form of the automatic backup scheduler. Purely presentational
 * state: validation and persistence live in the backend settings route
 * (`/administracion/panel/respaldos/configuracion`).
 * ES: Formulario de configuración del programador automático de respaldos.
 * Estado puramente presentacional: la validación y la persistencia viven en la
 * ruta de configuración del backend
 * (`/administracion/panel/respaldos/configuracion`).
 */
export type BackupSettings = {
    enabled: boolean;
    frequency: 'daily' | 'weekly' | 'monthly';
    time: string;
    retention_count: number;
    auto_files: 'none' | 'private' | 'public' | 'both';
    disk: string;
    trash_retention_days: 15 | 30;
    disk_label: string;
};

export const BACKUP_SETTINGS_URL = '/administracion/panel/respaldos/configuracion';

export function useBackupSettings(settings: BackupSettings) {
    const form = useForm({
        enabled: settings.enabled,
        frequency: settings.frequency,
        time: settings.time,
        retention_count: settings.retention_count,
        auto_files: settings.auto_files ?? 'both',
        disk: (settings.disk === 'backup'
            ? 'local'
            : settings.disk === 'b2'
                ? 'b2_backups'
                : settings.disk) as 'local' | 'b2_backups',
        trash_retention_days: settings.trash_retention_days,
    });

    const saveSettings = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(BACKUP_SETTINGS_URL, { preserveScroll: true });
    };

    return { form, saveSettings };
}

/**
 * EN: Row shape of the backup trash as serialized by the backend. UI-only:
 * `restore_url` / `force_delete_url` are server-generated and the backend
 * re-authorizes every call.
 * ES: Forma de la fila de la papelera de respaldos tal como la serializa el
 * backend. Solo UI: `restore_url` / `force_delete_url` las genera el servidor
 * y el backend reautoriza cada llamada.
 */
export type BackupTrashRow = {
    id: number;
    name: string;
    type: string;
    type_label: string;
    disk: string;
    disk_label: string;
    path: string;
    size_bytes: number;
    created_by: string;
    created_at: string | null;
    deleted_by: string;
    deleted_at: string | null;
    purge_after: string | null;
    days_left: number;
    restore_url: string;
    force_delete_url: string;
};

/**
 * EN: Restore / permanent-delete flows of the backup trash, including the
 * confirmation state shared by both dialogs.
 * ES: Flujos de restauración / eliminación permanente de la papelera de
 * respaldos, incluido el estado de confirmación compartido por ambos diálogos.
 */
export function useBackupTrash() {
    const [restoring, setRestoring] = useState<BackupTrashRow | null>(null);
    const [purging, setPurging] = useState<BackupTrashRow | null>(null);
    const [processing, setProcessing] = useState(false);

    const confirmRestore = () => {
        if (!restoring) {
            return;
        }

        setProcessing(true);
        router.post(
            restoring.restore_url,
            {},
            {
                preserveScroll: true,
                onSuccess: () => setRestoring(null),
                onFinish: () => setProcessing(false),
            },
        );
    };

    const confirmPurge = () => {
        if (!purging) {
            return;
        }

        setProcessing(true);
        router.delete(purging.force_delete_url, {
            preserveScroll: true,
            onSuccess: () => setPurging(null),
            onFinish: () => setProcessing(false),
        });
    };

    return {
        restoring,
        setRestoring,
        purging,
        setPurging,
        processing,
        confirmRestore,
        confirmPurge,
    };
}
