import { Head, router } from '@inertiajs/react';
import { Award, Medal, Trophy } from 'lucide-react';
import { PageHeader } from '@/components/portal/page-header';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index as honorRollIndex } from '@/routes/admin/honor-roll';

type CareerOption = {
    id: number;
    code: string;
    name: string;
};

type TopStudent = {
    user_id: number;
    name: string;
    cedula: string | null;
    expediente: string | null;
    avatar_url: string | null;
    indice_general: number;
    creditos_cursados: number;
};

type Props = {
    topStudents: TopStudent[];
    careers: CareerOption[];
    selectedCareer: CareerOption | null;
    cohorts: string[];
    selectedCohort: string | null;
};

const PODIUM = [
    {
        rank: 1,
        label: '1.ª posición',
        Icon: Trophy,
        accent: 'text-upel-gold',
        border: 'border-upel-gold',
        medal: 'bg-upel-gold text-white',
    },
    {
        rank: 2,
        label: '2.ª posición',
        Icon: Medal,
        accent: 'text-slate-400',
        border: 'border-slate-400',
        medal: 'bg-slate-400 text-white',
    },
    {
        rank: 3,
        label: '3.ª posición',
        Icon: Award,
        accent: 'text-amber-600',
        border: 'border-amber-600',
        medal: 'bg-amber-600 text-white',
    },
] as const;

/** Iniciales nombre1 + apellido1 a partir de `users.name`. */
function initials(name: string): string {
    const tokens = name.trim().split(/\s+/).filter(Boolean);

    if (tokens.length === 0) {
        return '?';
    }

    if (tokens.length === 1) {
        return tokens[0].charAt(0).toUpperCase();
    }

    const firstName = tokens[0];
    const firstSurname = tokens.length === 2 ? tokens[1] : tokens[2];

    return (
        firstName.charAt(0).toUpperCase() +
        (firstSurname?.charAt(0).toUpperCase() ?? '')
    );
}

/**
 * Cuadro de Honor: Top 3 estudiantes activos por Carrera y Cohorte según
 * Índice Académico General (promedio ponderado por créditos académicos).
 */
export default function HonorRoll({
    topStudents,
    careers,
    selectedCareer,
    cohorts,
    selectedCohort,
}: Props) {
    const only = ['topStudents', 'selectedCareer', 'selectedCohort', 'cohorts'];

    const selectCareer = (code: string) => {
        router.get(
            honorRollIndex({ query: { career: code } }),
            {},
            { preserveState: true, preserveScroll: true, only },
        );
    };

    const selectCohort = (cohort: string) => {
        router.get(
            honorRollIndex({
                query: {
                    career: selectedCareer?.code ?? 'EDPRI',
                    cohort,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true, only },
        );
    };

    return (
        <>
            <Head title="Cuadro de Honor" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Académico"
                    title="Cuadro de Honor"
                    description="Top 3 estudiantes activos por Carrera y Cohorte según el Índice Académico General."
                />

                <div className="grid gap-4 sm:max-w-xl sm:grid-cols-2">
                    <div className="flex flex-col gap-1.5">
                        <label htmlFor="career" className="text-xs font-medium">
                            Carrera
                        </label>
                        <Select
                            value={selectedCareer?.code ?? ''}
                            onValueChange={selectCareer}
                        >
                            <SelectTrigger id="career" className="w-full">
                                <SelectValue placeholder="Selecciona una carrera" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    {careers.map((career) => (
                                        <SelectItem
                                            key={career.id}
                                            value={career.code}
                                        >
                                            {career.name}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="flex flex-col gap-1.5">
                        <label htmlFor="cohort" className="text-xs font-medium">
                            Cohorte
                        </label>
                        <Select
                            value={selectedCohort ?? ''}
                            onValueChange={selectCohort}
                            disabled={cohorts.length === 0}
                        >
                            <SelectTrigger id="cohort" className="w-full">
                                <SelectValue placeholder="Sin cohortes" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    {cohorts.map((cohort) => (
                                        <SelectItem key={cohort} value={cohort}>
                                            {cohort}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                {topStudents.length === 0 ? (
                    <Card>
                        <CardContent className="py-10 text-center text-sm text-muted-foreground">
                            No hay estudiantes activos con notas suficientes en
                            esta Carrera y Cohorte.
                        </CardContent>
                    </Card>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {topStudents.map((student, index) => {
                            const podium = PODIUM[index] ?? PODIUM[2];
                            const Icon = podium.Icon;

                            return (
                                <Card
                                    key={student.user_id}
                                    className={`border-t-4 ${podium.border}`}
                                >
                                    <CardHeader>
                                        <div className="flex items-center justify-between gap-2">
                                            <span
                                                className={`inline-flex size-6 items-center justify-center rounded-full text-xs font-bold ${podium.medal}`}
                                                aria-label={podium.label}
                                            >
                                                {podium.rank}
                                            </span>
                                            <Badge variant="secondary">
                                                {podium.label}
                                            </Badge>
                                            <Icon
                                                className={`size-5 ${podium.accent}`}
                                                aria-hidden="true"
                                            />
                                        </div>
                                        <div className="mt-3 flex items-center gap-3">
                                            <Avatar className="size-12">
                                                <AvatarImage
                                                    src={
                                                        student.avatar_url ??
                                                        undefined
                                                    }
                                                    alt={student.name}
                                                />
                                                <AvatarFallback>
                                                    {initials(student.name)}
                                                </AvatarFallback>
                                            </Avatar>
                                            <div className="min-w-0">
                                                <CardTitle className="truncate">
                                                    {student.name}
                                                </CardTitle>
                                                <CardDescription>
                                                    {student.cedula
                                                        ? `Cédula ${student.cedula}`
                                                        : 'Sin cédula'}
                                                </CardDescription>
                                            </div>
                                        </div>
                                    </CardHeader>
                                    <CardContent className="space-y-1">
                                        <p
                                            className={`font-display text-3xl leading-none font-bold ${podium.accent}`}
                                        >
                                            {student.indice_general.toFixed(2)}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            Índice Académico General
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {student.creditos_cursados} créditos
                                            cursados
                                        </p>
                                    </CardContent>
                                </Card>
                            );
                        })}
                    </div>
                )}
            </div>
        </>
    );
}
