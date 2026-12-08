/**
 * EN: Campus types shared by the landing selector and contact block.
 * ES: Tipos de sede compartidos por el selector y el bloque de contacto de la landing.
 */

export type CampusContact = {
    name: string;
    full_name: string;
    address: string | null;
    phone: string | null;
    contact_email: string | null;
    schedule: string | null;
};

export type MasterCampus = CampusContact & {
    id: number;
    code: string;
};

export type CampusOption = CampusContact & {
    id: number;
    code: string;
    slug: string;
    state: string | null;
    municipality: string | null;
    parish: string | null;
    display_label: string;
};

export type CampusScoped = {
    campus_id?: number | null;
};

/**
 * EN: A record is visible in the general view or when it belongs exactly to
 * the selected campus. Global records are not mixed into a campus view.
 * ES: Un registro es visible en la vista general o cuando pertenece
 * exactamente a la sede seleccionada. Los registros globales no se mezclan en
 * la vista de una sede.
 */
export function belongsToCampus(
    item: CampusScoped,
    selectedCampusId: number | null,
): boolean {
    if (selectedCampusId === null) {
        return true;
    }

    return item.campus_id === selectedCampusId;
}
