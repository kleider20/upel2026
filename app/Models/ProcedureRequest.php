<?php

namespace App\Models;

use App\Enums\ProcedureRequestStatus;
use App\Enums\ProcedureRequestType;
use App\Models\Concerns\BelongsToCampus;
use Database\Factories\ProcedureRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Academic procedure requested by a student.
 * Trámite académico solicitado por un estudiante.
 *
 * @property int $id
 * @property string $tracking_code
 * @property int $student_id
 * @property int $user_id
 * @property int|null $campus_id
 * @property int|null $career_id
 * @property string $type
 * @property string $reason
 * @property string $status
 * @property string|null $student_attachment_path
 * @property string|null $response_document_path
 * @property string|null $admin_notes
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $student_seen_at
 * @property-read User $student
 * @property-read User $user
 * @property-read Career|null $career
 * @property-read User|null $reviewer
 */
#[Fillable([
    'tracking_code',
    'student_id',
    'user_id',
    'campus_id',
    'career_id',
    'type',
    'reason',
    'status',
    'student_attachment_path',
    'payment_receipt_path',
    'payment_verified_by',
    'payment_verified_at',
    'response_document_path',
    'admin_notes',
    'reviewed_by',
    'reviewed_at',
    'signed_by',
    'signed_at',
    'verification_code',
    'document_hash',
    'issued_at',
    'completed_at',
    'student_seen_at',
])]
class ProcedureRequest extends Model
{
    use BelongsToCampus;

    /** @use HasFactory<ProcedureRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
            'student_seen_at' => 'datetime',
            'payment_verified_at' => 'datetime',
            'signed_at' => 'datetime',
            'issued_at' => 'datetime',
        ];
    }

    /**
     * Student account that owns the request.
     * Cuenta estudiantil dueña de la solicitud.
     *
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * Account that created the request.
     * Cuenta que creó la solicitud.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Career associated with the request at creation time.
     * Carrera asociada a la solicitud al momento de crearla.
     *
     * @return BelongsTo<Career, $this>
     */
    public function career(): BelongsTo
    {
        return $this->belongsTo(Career::class);
    }

    /**
     * Administrative user that resolved the request.
     * Usuario administrativo que resolvió la solicitud.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * EN: Control de Estudios user who verified the payment.
     * ES: Usuario de Control de Estudios que verificó el pago.
     *
     * @return BelongsTo<User, $this>
     */
    public function paymentVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_verified_by');
    }

    /**
     * EN: Dean/authority user who signed the official certificate.
     * ES: Decano/autoridad que firmó la constancia oficial.
     *
     * @return BelongsTo<User, $this>
     */
    public function signer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    /**
     * Typed request type.
     * Tipo de trámite tipado.
     */
    public function typeEnum(): ProcedureRequestType
    {
        return ProcedureRequestType::tryFrom($this->type) ?? ProcedureRequestType::Otro;
    }

    /**
     * Typed request status.
     * Estado tipado de la solicitud.
     */
    public function statusEnum(): ProcedureRequestStatus
    {
        return ProcedureRequestStatus::tryFrom($this->status) ?? ProcedureRequestStatus::Pendiente;
    }

    /**
     * Human-readable type label.
     * Etiqueta legible del tipo de trámite.
     */
    public function typeLabel(): string
    {
        return $this->typeEnum()->label();
    }

    /**
     * Human-readable status label.
     * Etiqueta legible del estado.
     */
    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    /**
     * Traffic-light tone of the status.
     * Tono de semáforo del estado.
     */
    public function statusTone(): string
    {
        return $this->statusEnum()->tone();
    }

    /**
     * Whether the request already has an official response document.
     * Indica si la solicitud ya tiene un documento oficial de respuesta.
     */
    public function hasResponseDocument(): bool
    {
        return $this->response_document_path !== null && $this->response_document_path !== '';
    }

    /**
     * EN: Whether the student uploaded a payment receipt.
     * ES: Indica si el estudiante cargó un comprobante de pago.
     */
    public function hasPaymentReceipt(): bool
    {
        return $this->payment_receipt_path !== null && $this->payment_receipt_path !== '';
    }

    /**
     * EN: Only signed/approved certificates can be downloaded by the student.
     * ES: Solo las constancias firmadas/aprobadas pueden descargarlas los estudiantes.
     */
    public function isDownloadableByStudent(): bool
    {
        return $this->statusEnum() === ProcedureRequestStatus::Aprobado && $this->hasResponseDocument();
    }

    /**
     * Filter by status.
     * Filtra por estado.
     *
     * @param  Builder<ProcedureRequest>  $query
     * @return Builder<ProcedureRequest>
     */
    public function scopeOfStatus(Builder $query, ?string $status): Builder
    {
        return $status !== null && $status !== ''
            ? $query->where('status', $status)
            : $query;
    }

    /**
     * Filter by procedure type.
     * Filtra por tipo de trámite.
     *
     * @param  Builder<ProcedureRequest>  $query
     * @return Builder<ProcedureRequest>
     */
    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        return $type !== null && $type !== ''
            ? $query->where('type', $type)
            : $query;
    }

    /**
     * Search by tracking code, student name, email or national id.
     * Busca por código de seguimiento, nombre, correo o cédula del estudiante.
     *
     * @param  Builder<ProcedureRequest>  $query
     * @return Builder<ProcedureRequest>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('tracking_code', 'like', "%{$term}%")
                ->orWhereHas('student', static function (Builder $student) use ($term): void {
                    $student->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhereHas('studentProfile', static function (Builder $profile) use ($term): void {
                            $profile->where('student_code', 'like', "%{$term}%")
                                ->orWhere('identity_document', 'like', "%{$term}%");
                        });
                });
        });
    }

    /**
     * Generate the next sequential tracking code for a year.
     * Genera el siguiente código de seguimiento secuencial para un año.
     *
     * EN: The sequence is derived from the highest stored code of that year so
     * codes never repeat even after requests are deleted.
     * ES: La secuencia se deriva del código más alto de ese año para que nunca
     * se repita aunque se eliminen solicitudes.
     */
    public static function nextTrackingCode(?int $year = null): string
    {
        $year ??= (int) now()->year;
        $prefix = sprintf('TRA-%d-', $year);

        $lastCode = static::query()
            ->withoutGlobalScopes()
            ->where('tracking_code', 'like', $prefix.'%')
            ->orderByDesc('tracking_code')
            ->value('tracking_code');

        $sequence = $lastCode !== null
            ? ((int) substr($lastCode, strlen($prefix))) + 1
            : 1;

        return $prefix.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }

    /**
     * EN: Generate a unique public verification code for signed certificates.
     * ES: Genera un código público único de verificación para constancias firmadas.
     */
    public static function nextVerificationCode(?int $year = null): string
    {
        $year ??= (int) now()->year;
        $prefix = sprintf('VER-%d-', $year);

        $lastCode = static::query()
            ->withoutGlobalScopes()
            ->where('verification_code', 'like', $prefix.'%')
            ->orderByDesc('verification_code')
            ->value('verification_code');

        $sequence = $lastCode !== null
            ? ((int) substr($lastCode, strlen($prefix))) + 1
            : 1;

        return $prefix.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }
}
