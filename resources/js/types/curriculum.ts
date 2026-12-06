export type CurriculumCareer = {
    id: number;
    name: string;
    code: string;
    icon: string;
    degree: string;
    duration_periods: number;
    subjects_count: number;
    credits_total: number;
};

export type CurriculumSubject = {
    id: number;
    code: string;
    name: string;
    credits: number;
    theory_hours: number;
    practice_hours: number;
    component: string | null;
    type: string | null;
    is_elective_slot?: boolean;
    area: string | null;
    level: string | null;
    modality: string;
    modality_label: string;
    prerequisites: string | null;
    is_active: boolean;
    edit_url: string;
    delete_url: string;
};

export type CurriculumPeriod = {
    period: number;
    label: string;
    credits: number;
    subjects: CurriculumSubject[];
};
