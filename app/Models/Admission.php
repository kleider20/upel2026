<?php

namespace App\Models;

use App\Enums\AdmissionDocumentType;
use App\Enums\AdmissionStatus;
use App\Models\Concerns\BelongsToCampus;
use App\Support\AcademicOptions;
use App\Support\AdmissionRecordStorage;
use Database\Factories\AdmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property-read Career|null $career
 * @property-read User|null $convertedUser
 * @property string $code
 * @property int $period_year
 * @property string $first_name
 * @property string $last_name
 * @property string $nationality
 * @property string $id_number
 * @property Carbon $birth_date
 * @property string|null $gender
 * @property string|null $marital_status
 * @property string $email
 * @property string $phone
 * @property string|null $address
 * @property int|null $career_id
 * @property string $modality
 * @property string|null $schedule
 * @property string|null $shift
 * @property string $high_school
 * @property int $high_school_year
 * @property string $high_school_average
 * @property string $status
 * @property string|null $review_notes
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property int|null $converted_user_id
 * @property Carbon|null $converted_at
 * @property Carbon|null $submitted_at
 * @property int|null $campus_id
 * @property Carbon|null $deleted_at
 * @property string|null $trash_original_folder
 * @property string|null $trash_folder
 */
#[Fillable([
    'campus_id',
    'code',
    'period_year',
    'first_name',
    'last_name',
    'nationality',
    'id_number',
    'birth_date',
    'gender',
    'marital_status',
    'email',
    'phone',
    'address',
    'career_id',
    'modality',
    'schedule',
    'shift',
    'high_school',
    'high_school_year',
    'high_school_average',
    'status',
    'review_notes',
    'reviewed_by',
    'reviewed_at',
    'converted_user_id',
    'converted_at',
    'submitted_at',
    'trash_original_folder',
    'trash_folder',
])]
class Admission extends Model
{
    use BelongsToCampus;

    /** @use HasFactory<AdmissionFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * States civiles aceptados en la preinscripción y su etiqueta legible.
     *
     * @var array<string, string>
     */
    public const MARITAL_STATUSES = [
        'soltero' => 'Soltero(a)',
        'casado' => 'Casado(a)',
        'divorciado' => 'Divorciado(a)',
        'viudo' => 'Viudo(a)',
        'concubino' => 'Concubino(a)',
        'otro' => 'Otro',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_year' => 'integer',
            'birth_date' => 'date',
            'high_school_year' => 'integer',
            'high_school_average' => 'decimal:2',
            'reviewed_at' => 'datetime',
            'converted_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Career, $this>
     */
    public function career(): BelongsTo
    {
        return $this->belongsTo(Career::class);
    }

    /**
     * EN: Study campus (sede) chosen in the application.
     * ES: Sede de estudio elegida en la solicitud.
     *
     * @return BelongsTo<Campus, $this>
     */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /**
     * @return HasMany<AdmissionDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(AdmissionDocument::class);
    }

    /**
     * @return HasMany<AdmissionDocumentRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(AdmissionDocumentRevision::class);
    }

    /**
     * Directorio privado del expediente: admissions/{campus_id}/{cedula}.
     *
     * El núcleo va en la ruta para aislar los expedientes; se usa el id y no el
     * código porque el código es editable. El directorio admite rutas legadas
     * (sin el núcleo) en los documentos creados antes de este esquema.
     */
    public function documentsDirectoryPath(): string
    {
        return AdmissionRecordStorage::admissionDirectory($this);
    }

    /**
     * Student record root directory (approved students).
     * Directorio raíz del expediente estudiantil (estudiantes aprobados).
     */
    public function studentDocumentsDirectoryPath(): string
    {
        return AdmissionRecordStorage::studentDirectory($this);
    }

    /**
     * @return HasMany<AdmissionStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(AdmissionStatusHistory::class)
            ->latest()
            ->orderByDesc('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function convertedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'converted_user_id');
    }

    /**
     * State tipado de la solicitud.
     */
    public function statusEnum(): AdmissionStatus
    {
        return AdmissionStatus::tryFrom($this->status) ?? AdmissionStatus::Recibida;
    }

    /**
     * Etiqueta del estado.
     */
    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    /**
     * Tono visual del estado.
     */
    public function statusTone(): string
    {
        return $this->statusEnum()->tone();
    }

    /**
     * Normaliza `first_name` a Title Case al guardar y al mostrar.
     */
    protected function firstName(): Attribute
    {
        return Attribute::make(
            get: static fn (?string $value): ?string => $value === null ? null : Str::title($value),
            set: static fn (?string $value): ?string => $value === null ? null : Str::title($value),
        );
    }

    /**
     * Normaliza `last_name` a Title Case al guardar y al mostrar.
     */
    protected function lastName(): Attribute
    {
        return Attribute::make(
            get: static fn (?string $value): ?string => $value === null ? null : Str::title($value),
            set: static fn (?string $value): ?string => $value === null ? null : Str::title($value),
        );
    }

    /**
     * Nombre completo del aspirante.
     */
    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    /**
     * Cédula con formato venezolano.
     */
    public function formattedIdNumber(): string
    {
        return $this->nationality.'-'.$this->id_number;
    }

    /**
     * Edad calculada a la fecha actual.
     */
    public function age(): int
    {
        return (int) $this->birth_date->age;
    }

    /**
     * Etiqueta de la modalidad solicitada.
     */
    public function modalityLabel(): string
    {
        return AcademicOptions::modalityLabel($this->modality);
    }

    /**
     * Etiqueta del horario solicitado.
     */
    public function scheduleLabel(): string
    {
        return $this->schedule === null
            ? 'No registrado'
            : AcademicOptions::scheduleLabel($this->schedule);
    }

    /**
     * Etiqueta del turno solicitado.
     */
    public function shiftLabel(): string
    {
        return AcademicOptions::shiftLabel($this->shift);
    }

    /**
     * Etiqueta legible de la nacionalidad de la cédula (V o E).
     */
    public function nationalityLabel(): ?string
    {
        return match ($this->nationality) {
            'V' => 'Venezolano',
            'E' => 'Extranjero',
            default => $this->nationality,
        };
    }

    /**
     * Etiqueta legible del género declarado en la solicitud.
     */
    public function genderLabel(): ?string
    {
        return match ($this->gender) {
            'masculino' => 'Masculino',
            'femenino' => 'Femenino',
            'otro' => 'Otro',
            'prefiero_no_decir' => 'Prefiero no decir',
            default => null,
        };
    }

    /**
     * Etiqueta legible del estado civil declarado en la solicitud.
     */
    public function maritalStatusLabel(): ?string
    {
        return $this->marital_status !== null
            ? (self::MARITAL_STATUSES[$this->marital_status] ?? null)
            : null;
    }

    /**
     * Opciones de estado civil para los formularios.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function maritalStatusOptions(): array
    {
        return collect(self::MARITAL_STATUSES)
            ->map(static fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    /**
     * Documentos indexados por tipo.
     *
     * @return array<string, AdmissionDocument>
     */
    public function documentsByType(): array
    {
        return $this->documents->keyBy(
            static fn (AdmissionDocument $document): string => $document->type,
        )->all();
    }

    /**
     * Tipos obligatorios que aún no tienen un documento aceptado.
     *
     * @return array<int, AdmissionDocumentType>
     */
    public function missingRequiredDocuments(): array
    {
        $uploaded = $this->documents
            ->where('status', '!=', 'rechazado')
            ->pluck('type')
            ->all();

        return array_values(array_filter(
            AdmissionDocumentType::cases(),
            static fn (AdmissionDocumentType $type): bool => $type->isRequired()
                && ! in_array($type->value, $uploaded, true),
        ));
    }

    /**
     * Indica si el expediente está listo para aprobarse.
     */
    public function hasCompleteDocuments(): bool
    {
        return $this->missingRequiredDocuments() === [];
    }

    /**
     * Indica si la solicitud puede convertirse en estudiante.
     */
    public function canBeConverted(): bool
    {
        return $this->statusEnum() === AdmissionStatus::Aprobada
            && $this->converted_user_id === null;
    }

    /**
     * Enlace firmado para que el aspirante consulte su solicitud.
     */
    public function trackingUrl(int $days = 60): string
    {
        return URL::temporarySignedRoute(
            'admissions.show',
            now()->addDays($days),
            ['admission' => $this->code],
        );
    }

    /**
     * Filtra por estado de la solicitud.
     *
     * @param  Builder<Admission>  $query
     * @return Builder<Admission>
     */
    public function scopeOfStatus(Builder $query, ?string $status): Builder
    {
        return $status !== null && $status !== ''
            ? $query->where('status', $status)
            : $query;
    }

    /**
     * Excluye del flujo de admisiones las solicitudes convertidas en estudiantes.
     *
     * @param  Builder<Admission>  $query
     * @return Builder<Admission>
     */
    public function scopeNotConverted(Builder $query): Builder
    {
        return $query
            ->where('status', '!=', AdmissionStatus::Convertida->value)
            ->whereNull('converted_user_id');
    }

    /**
     * Busca por código, cédula, nombre o correo.
     *
     * @param  Builder<Admission>  $query
     * @return Builder<Admission>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query
                ->where('code', 'like', "%{$term}%")
                ->orWhere('id_number', 'like', "%{$term}%")
                ->orWhere('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%");
        });
    }

    /**
     * Genera el siguiente código de aspirante del período.
     */
    public static function nextCode(int $year): string
    {
        $prefix = sprintf('ASP-%d-', $year);

        $lastCode = static::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->value('code');

        $sequence = $lastCode !== null
            ? ((int) substr($lastCode, strlen($prefix))) + 1
            : 1;

        return $prefix.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }
}
