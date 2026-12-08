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
    is_global?: boolean;
};

/**
 * EN: A record is visible when the general view is active, when it is global,
 * or when it belongs to the selected campus.
 * ES: Un registro es visible en vista general, cuando es global o cuando
 * pertenece a la sede seleccionada.
 */
export function belongsToCampus(
    item: CampusScoped,
    selectedCampusId: number | null,
): boolean {
    return (
        selectedCampusId === null ||
        item.is_global === true ||
        item.campus_id === null ||
        item.campus_id === undefined ||
        item.campus_id === selectedCampusId
    );
}
