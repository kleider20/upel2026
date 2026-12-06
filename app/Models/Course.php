<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCampus;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Continuing-education offering published on the landing page.
 * Oferta de formaci?n continua publicada en la landing.
 */
#[Fillable([
    'campus_id',
    'name',
    'category',
    'vicerrectorado',
    'description',
    'modality',
    'duration_weeks',
    'workload_hours',
    'price',
    'icon',
    'audience',
    'color',
    'image_path',
    'is_active',
])]
class Course extends Model
{
    use BelongsToCampus;

    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    /**
     * EN: Available offer categories.
     * ES: Categor?as disponibles de la oferta.
     *
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'diplomado' => 'Diplomado / Programa',
            'curso' => 'Curso',
            'taller' => 'Taller',
        ];
    }

    /**
     * EN: Available vice-rectorates (organizational owners).
     * ES: Vicerrectorados disponibles (responsables organizacionales).
     *
     * @return array<string, string>
     */
    public static function vicerrectorados(): array
    {
        return [
            'extension' => 'Extensi?n',
            'docencia' => 'Docencia',
            'investigacion_postgrado' => 'Investigaci?n y Postgrado',
        ];
    }

    /**
     * EN: Target audiences.
     * ES: P?blico objetivo.
     *
     * @return array<string, string>
     */
    public static function audiences(): array
    {
        return [
            'publico' => 'Todo p?blico',
            'profesionales_no_docentes' => 'Profesionales no docentes',
            'docente' => 'Exclusivo docentes',
            'postgrado' => 'Postgrado',
        ];
    }

    /**
     * EN: Banner colors for the card.
     * ES: Colores disponibles para el banner de la tarjeta.
     *
     * @return array<string, string>
     */
    public static function colors(): array
    {
        return [
            'upel' => 'Azul UPEL',
            'verde' => 'Verde',
            'azul' => 'Azul claro',
            'dorado' => 'Dorado',
            'violeta' => 'Violeta',
            'rojo' => 'Rojo',
        ];
    }

    /**
     * EN: Available modalities.
     * ES: Modalidades disponibles.
     *
     * @return array<string, string>
     */
    public static function modalities(): array
    {
        return [
            'online' => 'Online',
            'presencial' => 'Presencial',
            'mixta' => 'Mixta',
        ];
    }

    /**
     * EN: Available card icons.
     * ES: Iconos disponibles para la tarjeta.
     *
     * @return array<string, string>
     */
    public static function icons(): array
    {
        return [
            'monitor' => 'Monitor (docencia virtual)',
            'brain' => 'Cerebro (neuroeducaci?n)',
            'checklist' => 'Lista (evaluaci?n)',
            'mic' => 'Micr?fono (oratoria)',
            'sparkles' => 'Destellos (inteligencia artificial)',
            'heart' => 'Coraz?n (primeros auxilios)',
        ];
    }

    /**
     * EN: Gradient used when there is no custom image.
     * ES: Degradado aplicado cuando no hay imagen propia.
     */
    public function gradient(): string
    {
        return match ($this->color) {
            'verde' => 'linear-gradient(135deg, #113a63 0%, #12876f 100%)',
            'azul' => 'linear-gradient(135deg, #1e5fa8 0%, #6da8e8 100%)',
            'dorado' => 'linear-gradient(135deg, #8a6c0d 0%, #c9a227 100%)',
            'violeta' => 'linear-gradient(135deg, #3b1e63 0%, #1e5fa8 100%)',
            'rojo' => 'linear-gradient(135deg, #7a1f2b 0%, #c94f5e 100%)',
            default => 'linear-gradient(135deg, #0a2540 0%, #1e5fa8 100%)',
        };
    }

    /**
     * EN: Public URL for the banner image.
     * ES: URL p?blica de la imagen del banner.
     */
    public function imageUrl(): ?string
    {
        return $this->image_path !== null
            ? '/storage/'.ltrim($this->image_path, '/')
            : null;
    }

    /**
     * EN: Human label for category.
     * ES: Etiqueta legible de la categor?a.
     */
    public function categoryLabel(): string
    {
        return self::categories()[$this->category] ?? 'Curso';
    }

    /**
     * EN: Human label for vicerrectorado.
     * ES: Etiqueta legible del vicerrectorado.
     */
    public function vicerrectoradoLabel(): string
    {
        return self::vicerrectorados()[$this->vicerrectorado] ?? 'Extensi?n';
    }

    /**
     * EN: Human label for audience.
     * ES: Etiqueta legible del p?blico objetivo.
     */
    public function audienceLabel(): string
    {
        return self::audiences()[$this->audience] ?? 'Todo p?blico';
    }

    /**
     * EN: Human label for modality.
     * ES: Etiqueta legible de la modalidad.
     */
    public function modalityLabel(): string
    {
        return self::modalities()[$this->modality] ?? 'Online';
    }

    /**
     * EN: Short requirement label shown on public cards.
     * ES: Etiqueta corta de requisito mostrada en tarjetas p?blicas.
     */
    public function audienceRequirementLabel(): string
    {
        return match ($this->audience) {
            'profesionales_no_docentes' => 'Para profesionales no docentes',
            'docente' => 'Exclusivo docentes',
            'postgrado' => 'Postgrado (t?tulo docente)',
            default => 'Todo p?blico',
        };
    }

    /**
     * EN: Courses with null campus belong to the principal campus.
     * ES: Los cursos con sede nula pertenecen a la sede principal.
     */
    public function inheritsPrincipalCampus(): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_weeks' => 'integer',
            'workload_hours' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
