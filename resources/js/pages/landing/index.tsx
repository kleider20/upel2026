import { useMemo } from 'react';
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
import { StatsBand, type InstitutionalStats } from '@/components/landing/stats-band';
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
import { useSelectedCampus } from '@/hooks/use-selected-campus';
import type { PreEnrollmentStatus } from '@/lib/pre-enrollment';
import type { LandingTeacher } from '@/data/teachers';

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
    initialCampusId?: number | null;
    careers: LandingCareer[];
    teachers: LandingTeacher[];
    heroSlides: HeroSlide[];
    newsPosts: NewsItem[];
    courses: Course[];
    institutionalStats?: InstitutionalStats | null;
};

/**
 * Landing pÃºblica de la Universidad PedagÃ³gica Experimental Libertador.
 * ComposiciÃ³n de secciones + navegaciÃ³n al login.
 */
export default function LandingIndex({
    canRegister,
    preEnrollmentOpensAt,
    preEnrollmentClosesAt,
    preEnrollmentStatus,
    graduationDate,
    masterCampus,
    campuses,
    initialCampusId = null,
    careers,
    teachers,
    heroSlides,
    newsPosts,
    courses,
    institutionalStats = null,
}: LandingProps) {
    const navigate = (url: string) => router.visit(url);
    const { selectedCampusId, selectedCampus, selectCampus } =
        useSelectedCampus(campuses, initialCampusId);
    const hasSelectedCampus = selectedCampusId !== null;

    const contactCampus: CampusContact | undefined =
        selectedCampus ?? masterCampus ?? undefined;

    // EN: Global institutional stats (whole institution, not filtered by campus).
    // ES: EstadÃ­sticas institucionales globales (toda la instituciÃ³n, sin filtrar por nÃºcleo).
    const visibleStats = institutionalStats ?? null;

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

    return (
        <>
            <Head title="EducaciÃ³n que transforma">
                <meta
                    name="description"
                    content="Universidad PedagÃ³gica Experimental Libertador (UPEL): carreras de pregrado, formaciÃ³n online, cursos certificados y postgrados para educadores en Venezuela."
                />
                <meta name="theme-color" content="#0a2540" />
                <meta property="og:type" content="website" />
                <meta property="og:site_name" content="UPEL" />
                <meta
                    property="og:title"
                    content="UPEL | EducaciÃ³n que transforma"
                />
                <meta
                    property="og:description"
                    content="MÃ¡s de 40 aÃ±os formando a los educadores de Venezuela. Explora carreras, cursos y programas 100% online."
                />
                <meta property="og:locale" content="es_VE" />
                <meta name="twitter:card" content="summary_large_image" />
                <meta
                    name="twitter:title"
                    content="UPEL | EducaciÃ³n que transforma"
                />
                <meta
                    name="twitter:description"
                    content="Carreras, cursos y formaciÃ³n online de la Universidad PedagÃ³gica Experimental Libertador."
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
                        <StatsBand stats={visibleStats} />
                        <About />
                        <Careers
                            careers={visibleCareers}
                            hasSelectedCampus={hasSelectedCampus}
                        />
                        <OnlineMode />
                        <Courses
                            courses={visibleCourses}
                            hasSelectedCampus={hasSelectedCampus}
                        />
                        <Teachers
                            teachers={visibleTeachers}
                            hasSelectedCampus={hasSelectedCampus}
                        />
                        <News
                            items={visibleNews}
                            hasSelectedCampus={hasSelectedCampus}
                        />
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

