<?php

namespace App\Http\Controllers;

use App\Models\BannerSlide;
use App\Models\Campus;
use App\Models\Career;
use App\Models\CareerOffering;
use App\Models\Course;
use App\Models\NewsPost;
use App\Models\ProfessorProfile;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Services\StudentEnrollmentStatusService;
use App\Support\AdmissionWindow;
use App\Support\StudentSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class LandingController extends Controller
{
    public function __construct(
        private AdmissionWindow $window,
        private readonly StudentEnrollmentStatusService $enrollmentStatus,
    ) {}

    /**
     * Show the public UPEL landing page.
     *
     * The full active catalogue is sent to the client, which filters each
     * section strictly by the selected campus id. Without a selection (master
     * campus view) every record is shown with the Rectorado contact data.
     *
     * Muestra la landing pública de la UPEL.
     *
     * Se envía el catálogo activo completo y el cliente filtra cada sección
     * estrictamente por el id de la sede elegida. Sin selección (vista de la
     * sede maestra) se muestran todos los registros con los datos de contacto
     * del Rectorado.
     *
     * Las fechas se calculan en la zona horaria de Venezuela (GMT-4) y se
     * envían al frontend como cadenas ISO-8601 para que los contadores y los
     * estados de los botones se mantengan sincronizados con el servidor.
     */
    public function index(Request $request): Response
    {
        $selectedCampusId = $this->selectedCampusId($request);

        return Inertia::render('landing/index', [
            ...$this->admissionWindowContext(),
            'canEnroll' => $this->enrollmentStatus->windowIsOpen(),
            'admissionWindow' => $this->window->bannerWindow(),
            'enrollmentOpensAt' => $this->enrollmentStatus->windowOpensAtIso(),
            'graduationDate' => $this->window->graduationAt()->toIso8601String(),
            'masterCampus' => $this->masterCampusPayload(),
            'campuses' => $this->campusOptions(),
            'initialCampusId' => $selectedCampusId,
            'careers' => $this->offeredCareers(),
            'teachers' => $this->professors(),
            'heroSlides' => $this->heroSlides(),
            'newsPosts' => $this->newsPosts($request),
            'courses' => $this->courses(),
            'institutionalStats' => $this->landingStats(),
        ]);
    }

    /**
     * EN: Public campus directory rendered with the landing layout.
     * ES: Directorio público de sedes renderizado con el layout de la landing.
     */
    public function campusesIndex(Request $request): Response
    {
        return Inertia::render('campuses/index', [
            ...$this->admissionWindowContext(),
            'masterCampus' => $this->masterCampusPayload(),
            'campuses' => $this->campusOptions(),
            'initialCampusId' => $this->selectedCampusId($request),
        ]);
    }

    /**
     * Campus-specific landing with its information.
     * Landing particular de una sede con su información.
     */
    public function campusShow(Request $request, Campus $campus): Response
    {
        abort_unless($campus->is_active, 404);

        return Inertia::render('landing/index', [
            ...$this->admissionWindowContext(),
            'campus' => [
                'code' => $campus->code,
                'name' => $campus->name,
                'full_name' => $campus->full_name,
            ],
            'canEnroll' => $this->enrollmentStatus->windowIsOpen(),
            'admissionWindow' => $this->window->bannerWindow(),
            'enrollmentOpensAt' => $this->enrollmentStatus->windowOpensAtIso(),
            'graduationDate' => $this->window->graduationAt()->toIso8601String(),
            'masterCampus' => $this->masterCampusPayload(),
            'campuses' => $this->campusOptions(),
            'initialCampusId' => $campus->is_master ? null : $campus->id,
            'careers' => $this->offeredCareers(),
            'teachers' => $this->professors(),
            'heroSlides' => $this->heroSlides(),
            'newsPosts' => $this->newsPosts($request),
            'courses' => $this->courses(),
            'institutionalStats' => $this->landingStats(),
        ]);
    }

    /**
     * Estado de la preinscripción compartido por las páginas públicas.
     *
     * @return array{canRegister: bool, preEnrollmentOpensAt: string, preEnrollmentClosesAt: string, preEnrollmentStatus: string}
     */
    private function admissionWindowContext(): array
    {
        $closure = $this->window->closureContext();
        $isOpen = $this->window->isOpen();

        return [
            'canRegister' => $isOpen,
            'preEnrollmentOpensAt' => $closure['opens_at'],
            'preEnrollmentClosesAt' => $closure['closes_at'],
            'preEnrollmentStatus' => $isOpen ? 'open' : $closure['reason'],
        ];
    }

    /**
     * EN: Real landing metrics from the database, cached for 5 minutes.
     * ES: MǸtricas reales de la landing desde la base de datos, cacheadas por 5 minutos.
     *
     * @return array{global: array{graduates: int, active_students: int, professors: int, campuses: int}, by_campus: array<int, array{graduates: int, active_students: int, professors: int, campuses: int}>}
     */
    private function landingStats(): array
    {
        return Cache::remember('landing.stats.v1', now()->addMinutes(5), function (): array {
            $activeCampuses = (int) Campus::query()
                ->where('is_active', true)
                ->count();

            $graduatesByCampus = StudentProfile::query()
                ->where('status', 'egresado')
                ->whereNotNull('campus_id')
                ->selectRaw('campus_id, count(*) as aggregate')
                ->groupBy('campus_id')
                ->pluck('aggregate', 'campus_id');

            $activeStudentsByCampus = StudentProfile::query()
                ->where('status', 'activo')
                ->whereNotNull('campus_id')
                ->selectRaw('campus_id, count(*) as aggregate')
                ->groupBy('campus_id')
                ->pluck('aggregate', 'campus_id');

            $professorsByCampus = ProfessorProfile::query()
                ->whereNotNull('campus_id')
                ->selectRaw('campus_id, count(*) as aggregate')
                ->groupBy('campus_id')
                ->pluck('aggregate', 'campus_id');

            $campusIds = Campus::query()
                ->where('is_active', true)
                ->where('is_master', false)
                ->pluck('id');

            $byCampus = [];

            foreach ($campusIds as $campusId) {
                $id = (int) $campusId;

                $byCampus[$id] = [
                    'graduates' => (int) ($graduatesByCampus[$id] ?? 0),
                    'active_students' => (int) ($activeStudentsByCampus[$id] ?? 0),
                    'professors' => (int) ($professorsByCampus[$id] ?? 0),
                    'campuses' => $activeCampuses,
                ];
            }

            return [
                'global' => [
                    'graduates' => (int) StudentProfile::query()->where('status', 'egresado')->count(),
                    'active_students' => (int) StudentProfile::query()->where('status', 'activo')->count(),
                    'professors' => (int) ProfessorProfile::query()->count(),
                    'campuses' => $activeCampuses,
                ],
                'by_campus' => $byCampus,
            ];
        });
    }

    /**
     * EN: Master campus (Rectorado) used by the general contact block.
     * ES: Sede maestra (Rectorado) usada por el bloque de contacto general.
     *
     * @return array<string, mixed>|null
     */
    private function masterCampusPayload(): ?array
    {
        $master = Campus::master()
            ?? Campus::query()->where('is_active', true)->orderBy('id')->first();

        if ($master === null) {
            return null;
        }

        return [
            'id' => $master->id,
            'code' => $master->code,
            'name' => $master->name,
            'full_name' => $master->full_name,
            'address' => $master->address,
            'phone' => $master->phone,
            'contact_email' => $master->contact_email,
            'schedule' => $master->schedule,
        ];
    }

    /**
     * EN: Read the campus selected by the visitor from the cookie for the first render.
     * ES: Lee la sede elegida por el visitante desde la cookie para el primer render.
     */
    private function selectedCampusId(Request $request): ?int
    {
        $stored = $request->cookie('upel_selected_campus');

        if (! is_string($stored) || ! ctype_digit($stored)) {
            return null;
        }

        $campusId = Campus::query()
            ->whereKey((int) $stored)
            ->where('is_active', true)
            ->where('is_master', false)
            ->value('id');

        return $campusId === null ? null : (int) $campusId;
    }

    /**
     * EN: Active campuses available in the "Sedes" selector (master excluded).
     * ES: Sedes activas disponibles en el selector "Sedes" (sin la sede maestra).
     *
     * @return array<int, array<string, mixed>>
     */
    private function campusOptions(): array
    {
        return Campus::query()
            ->with(['state', 'municipality', 'parish'])
            ->where('is_active', true)
            ->where('is_master', false)
            ->orderByRaw('case when code = ? then 0 else 1 end', ['LG-01'])
            ->orderByRaw('case when campuses.id = (select principal_campus_id from states where states.id = campuses.state_id) then 0 else 1 end')
            ->orderBy('state_id')
            ->orderBy('name')
            ->get()
            ->map(static function (Campus $campus): array {
                $state = $campus->state?->name;

                return [
                    'id' => $campus->id,
                    'code' => $campus->code,
                    'name' => $campus->name,
                    'full_name' => $campus->full_name,
                    'slug' => $campus->slug,
                    'state' => $state,
                    'municipality' => $campus->municipality?->name,
                    'parish' => $campus->parish?->name,
                    'display_label' => $state !== null
                        ? $state.' - '.$campus->name
                        : $campus->name,
                    'address' => $campus->address,
                    'phone' => $campus->phone,
                    'contact_email' => $campus->contact_email,
                    'schedule' => $campus->schedule,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * EN: Active continuing-education offers for the landing (excludes postgrado-only).
     * ES: Ofertas de formación continua activas para la landing (excluye postgrado).
     *
     * @return array<int, array<string, mixed>>
     */
    private function courses(): array
    {
        return Course::query()
            ->where('is_active', true)
            ->whereIn('audience', ['publico', 'profesionales_no_docentes', 'docente'])
            ->latest()
            ->orderByDesc('id')
            ->get()
            ->map(static fn (Course $course, int $index): array => [
                'id' => $course->id,
                'campus_id' => $course->campus_id,
                'is_global' => $course->campus_id === null,
                'name' => $course->name,
                'category' => $course->category,
                'category_label' => $course->categoryLabel(),
                'vicerrectorado' => $course->vicerrectorado,
                'vicerrectorado_label' => $course->vicerrectoradoLabel(),
                'audience' => $course->audience,
                'audience_label' => $course->audienceLabel(),
                'audience_requirement' => $course->audienceRequirementLabel(),
                'description' => $course->description,
                'modality' => $course->modalityLabel(),
                'duration' => $course->duration_weeks.' semanas',
                'hours' => $course->workload_hours,
                'price' => $course->price,
                'icon' => $course->icon,
                'number' => $index + 1,
                'image_url' => $course->imageUrl(),
                'gradient' => $course->gradient(),
            ])
            ->all();
    }

    /**
     * Publicaciones activas del baner, en el orden definido desde el panel.
     *
     * @return array<int, array<string, mixed>>
     */
    private function heroSlides(): array
    {
        return BannerSlide::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (BannerSlide $slide): array => [
                'id' => $slide->id,
                'tag' => $slide->tag,
                'title_start' => $slide->title_start,
                'title_highlight' => $slide->title_highlight,
                'title_end' => $slide->title_end,
                'description' => $slide->description,
                'visual' => $slide->visual,
                'image_url' => $slide->imageUrl(),
                'countdown_at' => $slide->countdown_at,
                'countdown_label' => $slide->countdown_label,
                'primary_label' => $slide->primary_label,
                'primary_url' => $slide->primary_url,
                'secondary_label' => $slide->secondary_label,
                'secondary_url' => $slide->secondary_url,
            ])
            ->values()
            ->all();
    }

    /**
     * Noticias publicadas más recientes que se muestran en la landing.
     *
     * @return array<int, array<string, mixed>>
     */
    private function newsPosts(Request $request): array
    {
        return NewsPost::query()
            ->with('images')
            ->published()
            ->visibleTo($request->user())
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (NewsPost $post): array => $this->newsPayload($post))
            ->values()
            ->all();
    }

    /**
     * Página pública con todas las noticias, filtros por mes/año y paginación.
     */
    public function news(Request $request): Response
    {
        $month = $request->integer('month');
        $year = $request->integer('year');

        $month = $month >= 1 && $month <= 12 ? $month : null;
        $year = $year >= 2000 && $year <= 2100 ? $year : null;

        $base = NewsPost::query()
            ->with('images')
            ->published()
            ->visibleTo($request->user());

        $posts = (clone $base)
            ->when($month !== null, static fn ($query) => $query->whereMonth('date', $month))
            ->when($year !== null, static fn ($query) => $query->whereYear('date', $year))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (NewsPost $post): array => $this->newsPayload($post));

        $years = (clone $base)
            ->pluck('date')
            ->map(static fn ($date): int => (int) Carbon::parse($date)->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return Inertia::render('landing/news/index', [
            ...$this->admissionWindowContext(),
            'posts' => $posts,
            'filters' => [
                'month' => $month,
                'year' => $year,
            ],
            'months' => $this->monthOptions(),
            'years' => $years,
            'shows_private' => $request->user() !== null,
        ]);
    }

    /**
     * Datos de una noticia enviados al frontend.
     *
     * @return array<string, mixed>
     */
    private function newsPayload(NewsPost $post): array
    {
        return [
            'id' => $post->id,
            'campus_id' => $post->campus_id,
            'is_global' => $post->campus_id === null,
            'category' => $post->category,
            'date' => $post->date->toDateString(),
            'title' => $post->title,
            'excerpt' => $post->excerpt,
            'icon' => $post->icon,
            'slug' => $post->slug,
            'show_url' => $post->showUrl(),
            'link_url' => $post->link_url,
            'visibility' => $post->visibility,
            'cover_url' => $post->coverUrl(),
        ];
    }

    /**
     * Meses del año para el filtro del listado de noticias.
     *
     * @return array<int, array{value: int, label: string}>
     */
    private function monthOptions(): array
    {
        $labels = [
            1 => 'Enero',
            2 => 'Febrero',
            3 => 'Marzo',
            4 => 'Abril',
            5 => 'Mayo',
            6 => 'Junio',
            7 => 'Julio',
            8 => 'Agosto',
            9 => 'Septiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre',
        ];

        return collect($labels)
            ->map(static fn (string $label, int $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    /**
     * Claustro docente registrado, publicado en la sección "Profesionales que
     * inspiran".
     *
     * @return array<int, array<string, mixed>>
     */
    private function professors(): array
    {
        return ProfessorProfile::query()
            ->with('user:id,name,email')
            ->orderBy('id')
            ->get()
            ->map(static fn (ProfessorProfile $professor): array => [
                'id' => $professor->id,
                'campus_id' => $professor->campus_id,
                'is_global' => $professor->campus_id === null,
                'name' => $professor->user->name,
                'role' => $professor->landingRole(),
                'bio' => $professor->landingBio(),
                'email' => $professor->user->email,
                'avatar_url' => $professor->photoUrl(),
            ])
            ->values()
            ->all();
    }

    /**
     * Public page with the extended information and pensum of a career.
     *
     * Página pública con la información ampliada y el pensum de una carrera.
     */
    public function career(Career $career): Response
    {
        abort_unless($career->is_active, 404);

        $career->load([
            'campus',
            'offerings' => static fn ($query) => $query
                ->where('is_active', true)
                ->orderBy('schedule')
                ->orderBy('shift'),
            'subjects' => static fn ($query) => $query
                ->curriculumBase()
                ->where('is_active', true)
                ->orderBy('period')
                ->orderBy('name'),
        ]);

        return Inertia::render('landing/career', [
            ...$this->admissionWindowContext(),
            'career' => [
                'id' => $career->id,
                'name' => $career->name,
                'code' => $career->code,
                'description' => $career->description,
                'degree' => $career->degree,
                'icon' => $career->icon ?? '🎓',
                'image_url' => $career->imageUrl(),
                'modality' => $this->modalityFor(
                    $career->offerings,
                    $career->modality,
                ),
                'duration' => $this->durationLabel($career->duration_periods),
                'duration_periods' => $career->duration_periods,
                'subjects_count' => $career->subjects->count(),
                'credits_total' => $career->subjects->sum('credits'),
                'offerings' => $career->offerings
                    ->map(static fn (CareerOffering $offering): array => [
                        'id' => $offering->id,
                        'modality' => $offering->modality,
                        'modality_label' => $offering->modalityLabel(),
                        'schedule' => $offering->schedule,
                        'schedule_label' => $offering->scheduleLabel(),
                        'shift' => $offering->shift,
                        'shift_label' => $offering->shiftLabel(),
                    ])
                    ->values()
                    ->all(),
            ],
            'curricula' => $this->curriculum($career->subjects),
            'offeringCampuses' => $this->offeringCampuses($career),
        ]);
    }

    /**
     * Active campuses where the career is offered.
     *
     * Sedes activas donde se imparte la carrera.
     *
     * The list merges the campuses of the active offerings with the campus
     * that owns the career, and keeps only active campuses.
     *
     * La lista une las sedes de las ofertas activas con la sede propietaria de
     * la carrera, y conserva solo las sedes activas.
     *
     * @return array<int, array<string, mixed>>
     */
    private function offeringCampuses(Career $career): array
    {
        $campusIds = $career->offerings
            ->pluck('campus_id')
            ->push($career->campus_id)
            ->filter()
            ->unique()
            ->values();

        if ($campusIds->isEmpty()) {
            return [];
        }

        return Campus::query()
            ->with('state')
            ->whereIn('id', $campusIds)
            ->where('is_active', true)
            ->orderBy('state_id')
            ->orderBy('name')
            ->get()
            ->map(static function (Campus $campus) use ($career): array {
                $offerings = $career->offerings
                    ->where('campus_id', $campus->id)
                    ->values();

                $stateName = $campus->state?->name;

                return [
                    'id' => $campus->id,
                    'code' => $campus->code,
                    'name' => $campus->name,
                    'full_name' => $campus->full_name,
                    'slug' => $campus->slug,
                    'state_name' => $stateName,
                    'display_label' => $stateName !== null
                        ? $stateName.' - '.$campus->name
                        : $campus->name,
                    'address' => $campus->address,
                    'phone' => $campus->phone,
                    'offerings' => $offerings
                        ->map(static fn (CareerOffering $offering): array => [
                            'id' => $offering->id,
                            'modality' => $offering->modality,
                            'modality_label' => $offering->modalityLabel(),
                            'schedule' => $offering->schedule,
                            'schedule_label' => $offering->scheduleLabel(),
                            'shift' => $offering->shift,
                            'shift_label' => $offering->shiftLabel(),
                        ])
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Página pública con el contenido ampliado de una noticia.
     */
    public function showNews(Request $request, NewsPost $newsPost): Response
    {
        abort_unless($newsPost->isPublished(), 404);
        abort_if($newsPost->isPrivate() && $request->user() === null, 404);

        $newsPost->load('images');

        $gallery = $newsPost->galleryImages();

        $related = NewsPost::query()
            ->with('images')
            ->published()
            ->visibleTo($request->user())
            ->whereKeyNot($newsPost->id)
            ->where('category', $newsPost->category)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(3)
            ->get()
            ->map(fn (NewsPost $post): array => $this->newsPayload($post))
            ->values()
            ->all();

        return Inertia::render('landing/news/show', [
            ...$this->admissionWindowContext(),
            'post' => [
                ...$this->newsPayload($newsPost),
                'body' => $newsPost->body,
                'icon_label' => $newsPost->iconLabel(),
                'visibility_label' => $newsPost->visibilityLabel(),
            ],
            'related' => $related,
            'gallery' => $gallery,
        ]);
    }

    /**
     * Carreras activas con al menos una oferta activa.
     *
     * @return array<int, array<string, mixed>>
     */
    private function offeredCareers(): array
    {
        return Career::query()
            ->where('is_active', true)
            ->whereHas('offerings', static fn ($query) => $query->where('is_active', true))
            ->with(['offerings' => static fn ($query) => $query
                ->where('is_active', true)
                ->orderBy('schedule')
                ->orderBy('shift')])
            ->orderBy('name')
            ->get()
            ->map(fn (Career $career): array => [
                'id' => $career->id,
                'campus_id' => $career->campus_id,
                'is_global' => $career->campus_id === null,
                'name' => $career->name,
                'code' => $career->code,
                'description' => $career->description,
                'degree' => $career->degree,
                'icon' => $career->icon ?? '🎓',
                'image_url' => $career->imageUrl(),
                'modality' => $this->modalityFor(
                    $career->offerings,
                    $career->modality,
                ),
                'duration' => $this->durationLabel($career->duration_periods),
                'show_url' => route('careers.show', ['career' => $career->code]),
            ])
            ->values()
            ->all();
    }

    /**
     * Agrupa las materias activas por período académico.
     *
     * @param  Collection<int, Subject>  $subjects
     * @return array<int, array<string, mixed>>
     */
    private function curriculum(Collection $subjects): array
    {
        return $subjects
            ->groupBy('period')
            ->sortKeys()
            ->map(static fn (Collection $group, int $period): array => [
                'period' => $period,
                'label' => StudentSchedule::roman($period),
                'credits' => $group->sum('credits'),
                'subjects' => $group
                    ->map(static function (Subject $subject): array {
                        $label = $subject->curriculumLabel();

                        return [
                            'id' => $subject->id,
                            'code' => $label['code'],
                            'name' => $label['name'],
                            'credits' => $subject->credits,
                            'theory_hours' => $subject->theory_hours,
                            'practice_hours' => $subject->practice_hours,
                            'component' => $subject->component,
                            'type' => $subject->type,
                            'area' => $subject->area,
                            'level' => $subject->level,
                            'is_elective_slot' => $subject->isElectiveSlot(),
                            'modality' => $subject->modality,
                            'modality_label' => $subject->modalityLabel(),
                            'prerequisites' => $subject->prerequisites,
                        ];
                    })
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Modalidad mostrada según las ofertas activas de la carrera.
     *
     * @param  Collection<int, CareerOffering>  $offerings
     */
    private function modalityFor(Collection $offerings, string $fallback): string
    {
        $modalities = $offerings
            ->pluck('modality')
            ->filter()
            ->unique()
            ->values();

        return match ($modalities->count()) {
            0 => $fallback,
            1 => (string) $modalities->first(),
            default => 'mixta',
        };
    }

    /**
     * Duración legible en años a partir de los períodos de la carrera.
     */
    private function durationLabel(int $periods): string
    {
        $years = max(1, (int) ceil($periods / 2));

        return $years.' '.($years === 1 ? 'año' : 'años');
    }
}
