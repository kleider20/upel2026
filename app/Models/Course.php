<?php

namespace App\Models;

use App\Models\Concerns\BelongsToNucleo;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Curso, taller o diplomado de formación continua publicado en la landing.
 */
#[Fillable([
    'nucleo_id',
    'name',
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
    use BelongsToNucleo;

    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    /**
     * Público al que va dirigida la oferta.
     *
     * @return array<string, string>
     */
    public static function audiences(): array
    {
        return [
            'publico' => 'Todo público',
            'docente' => 'Docentes en servicio',
            'postgrado' => 'Egresados con título de docente',
        ];
    }

    /**
     * Colores disponibles para el banner de la tarjeta.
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
     * Modalidades disponibles en el formulario administrativo.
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
     * Iconos disponibles para la tarjeta de la landing.
     *
     * @return array<string, string>
     */
    public static function icons(): array
    {
        return [
            'monitor' => 'Monitor (docencia virtual)',
            'brain' => 'Cerebro (neuroeducación)',
            'checklist' => 'Lista (evaluación)',
            'mic' => 'Micrófono (oratoria)',
            'sparkles' => 'Destellos (inteligencia artificial)',
            'heart' => 'Corazón (primeros auxilios)',
        ];
    }

    /**
     * Degradado aplicado cuando no hay imagen propia.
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
     * URL de la imagen del banner, si se subió una.
     */
    public function imageUrl(): ?string
    {
        return $this->image_path !== null
            ? '/storage/'.ltrim($this->image_path, '/')
            : null;
    }

    public function audienceLabel(): string
    {
        return self::audiences()[$this->audience] ?? 'Todo público';
    }

    /** Los cursos con núcleo nulo pertenecen al núcleo principal. */
    public function inheritsPrincipalNucleo(): bool
    {
        return true;
    }

    public function modalityLabel(): string
    {
        return self::modalities()[$this->modality] ?? 'Online';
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
