/**
 * EN: Types for continuing-education offers published on the landing page.
 * ES: Tipos de los cursos/talleres/diplomados publicados en la landing.
 * The content is managed from the admin panel. / El contenido se gestiona desde el panel administrativo.
 */

import type { CampusScoped } from '@/data/campuses';

export type CourseIcon =
    | 'monitor'
    | 'brain'
    | 'checklist'
    | 'mic'
    | 'sparkles'
    | 'heart';

export type Course = CampusScoped & {
    id: number;
    name: string;
    category: string;
    category_label: string;
    vicerrectorado: string;
    vicerrectorado_label: string;
    audience: string;
    audience_label: string;
    audience_requirement: string;
    description: string;
    modality: 'Online' | 'Presencial' | 'Mixta';
    duration: string;
    hours: number;
    price: string;
    icon: CourseIcon;
    number: number;
    image_url: string | null;
    gradient: string;
};
