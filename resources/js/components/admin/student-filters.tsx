import { Search } from 'lucide-react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

export const STUDENT_FILTER_ALL = '__all__';

export type StudentFiltersValue = {
    search: string;
    career: string;
    cohort: string;
    period: string;
};

type StudentFiltersProps = {
    value: StudentFiltersValue;
    onChange: (next: StudentFiltersValue) => void;
    careers: string[];
    cohorts: string[];
    periods: string[];
};

/** Search and filters for the student list (client-side, over already loaded data). | Buscador y filtros del listado de estudiantes (cliente, sobre datos ya cargados). */
export function StudentFilters({
    value,
    onChange,
    careers,
    cohorts,
    periods,
}: StudentFiltersProps) {
    const set = (key: keyof StudentFiltersValue, next: string) =>
        onChange({ ...value, [key]: next });

    return (
        <div className="grid gap-3 border-b border-border px-5 py-4 sm:grid-cols-2 lg:grid-cols-[1fr_repeat(3,minmax(0,12rem))]">
            <div className="flex flex-col gap-1.5">
                <Label htmlFor="student-search" className="text-xs">
                    Buscar
                </Label>
                <div className="relative">
                    <Search
                        className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        id="student-search"
                        type="search"
                        value={value.search}
                        onChange={(event) => set('search', event.target.value)}
                        placeholder="Nombre o cédula…"
                        className="pl-9"
                        aria-label="Buscar por nombre o cédula"
                    />
                </div>
            </div>

            <FilterSelect
                id="student-career"
                label="Carrera"
                value={value.career}
                onChange={(next) => set('career', next)}
                options={careers}
                placeholder="Todas"
            />
            <FilterSelect
                id="student-cohort"
                label="Cohorte"
                value={value.cohort}
                onChange={(next) => set('cohort', next)}
                options={cohorts}
                placeholder="Todos"
            />
            <FilterSelect
                id="student-period"
                label="Período"
                value={value.period}
                onChange={(next) => set('period', next)}
                options={periods}
                placeholder="Todos"
            />
        </div>
    );
}

type FilterSelectProps = {
    id: string;
    label: string;
    value: string;
    onChange: (next: string) => void;
    options: string[];
    placeholder: string;
};

function FilterSelect({
    id,
    label,
    value,
    onChange,
    options,
    placeholder,
}: FilterSelectProps) {
    return (
        <div className="flex flex-col gap-1.5">
            <Label htmlFor={id} className="text-xs">
                {label}
            </Label>
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger id={id} className="w-full">
                    <SelectValue placeholder={placeholder} />
                </SelectTrigger>
                <SelectContent>
                    <SelectGroup>
                        <SelectItem value={STUDENT_FILTER_ALL}>
                            {placeholder}
                        </SelectItem>
                        {options.map((option) => (
                            <SelectItem key={option} value={option}>
                                {option}
                            </SelectItem>
                        ))}
                    </SelectGroup>
                </SelectContent>
            </Select>
        </div>
    );
}
