/**
 * Tipos de los cursos y talleres publicados en la landing.
 * El contenido se gestiona desde el panel administrativo.
 */

export type CourseIcon =
    | 'monitor'
    | 'brain'
    | 'checklist'
    | 'mic'
    | 'sparkles'
    | 'heart';

export type Course = {
    id: number;
    name: string;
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
