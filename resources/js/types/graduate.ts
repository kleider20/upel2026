/** Datos del expediente del graduado compartidos por las páginas del portal. */

export type GraduateProfile = {
    student_code: string;
    career: string | null;
    career_code: string | null;
    status: string;
    status_label: string;
    status_tone: string;
    graduation_year: number | null;
};

export type GraduateEnrollment = {
    id: number;
    subject: string | null;
    code: string | null;
    curriculum_period: number | null;
    credits: number | null;
    career: string | null;
    period: string | null;
    grade: number | null;
    status: string;
    status_label: string;
    status_tone: string;
};

export type GraduateProgram = {
    id: number;
    name: string;
    description: string | null;
    duration: string | null;
    modality: string;
};

export type GraduateProgramGroup = {
    type: string;
    label: string;
    items: GraduateProgram[];
};

export type GraduateCourse = {
    id: number;
    name: string;
    description: string;
    modality: string;
    duration: string;
    hours: number;
    price: string;
    audience_label: string;
    image_url: string | null;
    gradient: string;
};

export type GraduateSummary = {
    average: number | null;
    subjects_count: number;
    credits_total: number;
    programs_count: number;
};
