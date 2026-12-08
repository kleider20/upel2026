import { useEffect, useMemo, useState } from 'react';
import { router } from '@inertiajs/react';
import { Head } from '@inertiajs/react';
import { About } from '@/components/landing/about';
import { Careers } from '@/components/landing/careers';
import { Courses } from '@/components/landing/courses';
import { CTA } from '@/components/landing/cta';
import { Footer } from '@/components/landing/footer';
import { Graduations } from '@/components/landing/graduations';
import { HeroSlider, type HeroSlide } from '@/components/landing/hero-slider';
import { LandingErrorBoundary } from '@/components/landing/landing-error-boundary';
import { Navbar } from '@/components/landing/navbar';
import { News } from '@/components/landing/news';
import { OnlineMode } from '@/components/landing/online-mode';
import { StatsBand } from '@/components/landing/stats-band';
import { Teachers } from '@/components/landing/teachers';
import type { LandingCareer } from '@/data/careers';
import {
    belongsToCampus,
    type CampusContact,
    type CampusOption,
    type MasterCampus,
} from '@/data/campuses';
import type { Course } from '@/data/courses';
import type { NewsItem } from '@/data/news';
import type { PreEnrollmentStatus } from '@/lib/pre-enrollment';
import type { LandingTeacher } from '@/data/teachers';

const CAMPUS_STORAGE_KEY = 'upel_selected_campus';
const CAMPUS_COOKIE_MAX_AGE = 60 * 60 * 24 * 365;

type LandingProps = {
    canRegister: boolean;
    canEnroll: boolean;
    preEnrollmentOpensAt: string;
    preEnrollmentClosesAt: string;
    preEnrollmentStatus: PreEnrollmentStatus;
    enrollmentOpensAt: string;
    graduationDate: string;
    masterCampus: MasterCampus | null;
    campuses: CampusOption[];
    careers: LandingCareer[];
    teachers: LandingTeacher[];
    heroSlides: HeroSlide[];
    newsPosts: NewsItem[];
    courses: Course[];
};

/**
 * EN: Resolve the saved campus from the query string, cookie or local storage.
 * ES: Resuelve la sede guardada desde la URL, la cookie o el almacenamiento local.
 */
function resolveInitialCampusId(campuses: CampusOption[]): number | null {
    if (typeof window === 'undefined') {
        return null;
    }

    const queryValue = new URLSearchParams(window.location.search).get('sede');
    const cookieValue = document.cookie
        .split('; ')
        .find((entry) => entry.startsWith(`${CAMPUS_STORAGE_KEY}=`))
        ?.split('=')[1];
    const storedValue = window.localStorage.getItem(CAMPUS_STORAGE_KEY);
    const rawValue = queryValue ?? cookieValue ?? storedValue;

    if (!rawValue) {
        return null;
    }

    const campus = campuses.find(
        (candidate) =>
            String(candidate.id) === rawValue ||
            candidate.slug === rawValue ||
            candidate.code === rawValue,
    );

    return campus?.id ?? null;
}

/**
 * EN: Persist the selection permanently in local storage + cookie and keep the URL in sync.
 * ES: Guarda la selección de forma permanente en localStorage + cookie y sincroniza la URL.
 */
function persistCampus(campus: CampusOption | null): void {
    if (typeof window === 'undefined') {
        return;
    }

    const url = new URL(window.location.href);

    if (campus === null) {
        window.localStorage.removeItem(CAMPUS_STORAGE_KEY);
        document.cookie = `${CAMPUS_STORAGE_KEY}=; path=/; max-age=0; samesite=lax`;
        url.searchParams.delete('sede');
        window.history.replaceState({}, '', url.toString());

        return;
    }

    window.localStorage.setItem(CAMPUS_STORAGE_KEY, String(campus.id));
    document.cookie = `${CAMPUS_STORAGE_KEY}=${campus.id}; path=/; max-age=${CAMPUS_COOKIE_MAX_AGE}; samesite=lax`;
    url.searchParams.set('sede', campus.slug);
    window.history.replaceState({}, '', url.toString());
}

/**
 * Landing pública de la Universidad Pedagógica Experimental Libertador.
 * Composición de secciones + navegación al login.
 */
export default function LandingIndex({
    canRegister,
    preEnrollmentOpensAt,
    preEnrollmentClosesAt,
    preEnrollmentStatus,
    graduationDate,
    masterCampus,
    campuses,
    careers,
    teachers,
    heroSlides,
    newsPosts,
    courses,
}: LandingProps) {
    const navigate = (url: string) => router.visit(url);
    const [selectedCampusId, setSelectedCampusId] = useState<number | null>(
        null,
    );

    useEffect(() => {
        setSelectedCampusId(
            (current) => current ?? resolveInitialCampusId(campuses),
        );
    }, [campuses]);

    const selectedCampus = useMemo(
        () => campuses.find((campus) => campus.id === selectedCampusId) ?? null,
        [campuses, selectedCampusId],
    );

    const contactCampus: CampusContact | undefined =
        selectedCampus ?? masterCampus ?? undefined;

    const visibleCareers = useMemo(
        () =>
            careers.filter((career) =>
                belongsToCampus(career, selectedCampusId),
            ),
        [careers, selectedCampusId],
    );

    const visibleCourses = useMemo(
        () =>
            courses.filter((course) =>
                belongsToCampus(course, selectedCampusId),
            ),
        [courses, selectedCampusId],
    );

    const visibleTeachers = useMemo(
        () =>
            teachers.filter((teacher) =>
                belongsToCampus(teacher, selectedCampusId),
            ),
        [teachers, selectedCampusId],
    );

    const visibleNews = useMemo(
        () =>
            newsPosts.filter((post) =>
                belongsToCampus(post, selectedCampusId),
            ),
        [newsPosts, selectedCampusId],
    );

    const selectCampus = (campus: CampusOption | null) => {
        setSelectedCampusId(campus?.id ?? null);
        persistCampus(campus);
    };

    return (
        <>
            <Head title="Educación que transforma">
                <meta
                    name="description"
                    content="Universidad Pedagógica Experimental Libertador (UPEL): carreras de pregrado, formación online, cursos certificados y postgrados para educadores en Venezuela."
                />
                <meta name="theme-color" content="#0a2540" />
                <meta property="og:type" content="website" />
                <meta property="og:site_name" content="UPEL" />
                <meta
                    property="og:title"
                    content="UPEL | Educación que transforma"
                />
                <meta
                    property="og:description"
                    content="Más de 40 años formando a los educadores de Venezuela. Explora carreras, cursos y programas 100% online."
                />
                <meta property="og:locale" content="es_VE" />
                <meta name="twitter:card" content="summary_large_image" />
                <meta
                    name="twitter:title"
                    content="UPEL | Educación que transforma"
                />
                <meta
                    name="twitter:description"
                    content="Carreras, cursos y formación online de la Universidad Pedagógica Experimental Libertador."
                />
            </Head>

            <div className="landing-page min-h-screen">
                <a href="#contenido" className="skip-link">
                    Saltar al contenido principal
                </a>

                <Navbar
                    onLoginClick={() => router.visit('/login')}
                    canRegister={canRegister}
                    registrationOpensAt={preEnrollmentOpensAt}
                    registrationClosesAt={preEnrollmentClosesAt}
                    registrationStatus={preEnrollmentStatus}
                    campuses={campuses}
                    selectedCampusId={selectedCampusId}
                    onSelectCampus={selectCampus}
                />

                <LandingErrorBoundary>
                    <main id="contenido">
                        <HeroSlider slides={heroSlides} />
                        <StatsBand />
                        <About />
                        <Careers careers={visibleCareers} />
                        <OnlineMode />
                        <Courses courses={visibleCourses} />
                        <Teachers teachers={visibleTeachers} />
                        <News items={visibleNews} />
                        <Graduations graduationDate={graduationDate} />
                        <CTA
                            canRegister={canRegister}
                            registrationOpensAt={preEnrollmentOpensAt}
                            registrationClosesAt={preEnrollmentClosesAt}
                            registrationStatus={preEnrollmentStatus}
                            onLoginClick={() => navigate('/login')}
                        />
                    </main>

                    <Footer
                        onLoginClick={() => navigate('/login')}
                        contact={contactCampus}
                    />
                </LandingErrorBoundary>
            </div>
        </>
    );
}
