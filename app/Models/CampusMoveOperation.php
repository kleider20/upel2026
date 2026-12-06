<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Campus-move operation audit record (admission/student record transfer between campuses).
 * Registro de auditoría de movimiento de sede (traslado de expediente/estudiante entre núcleos).
 *
 * Business rule / Regla de negocio: moving a record between campuses must keep a
 * snapshot for traceability and support rollback; forced rollback is only allowed
 * when the record changed after the move and requires manual review.
 * Mover un expediente entre sedes debe conservar snapshot para trazabilidad y
 * permitir reversión; la reversión forzada solo se permite cuando el expediente
 * cambió después del movimiento y requiere revisión manual.
 *
 * Legacy table/columns kept until Step 5. | Tabla/columnas legacy hasta Paso 5.
 *
 * @property string $id
 * @property string $type
 * @property int|null $admission_id
 * @property int|null $user_id
 * @property int|null $actor_id
 * @property int|null $old_campus_id
 * @property int $new_campus_id
 * @property array<string, mixed> $snapshot
 * @property array<string, mixed>|null $post_snapshot
 * @property string $status
 * @property bool $forced
 * @property Carbon|null $rolled_back_at
 * @property int|null $rolled_back_by
 */
#[Fillable([
    'id',
    'type',
    'admission_id',
    'user_id',
    'actor_id',
    'old_campus_id',
    'new_campus_id',
    'snapshot',
    'post_snapshot',
    'status',
    'forced',
    'rolled_back_at',
    'rolled_back_by',
])]
class CampusMoveOperation extends Model
{
    /** @var string */
    protected $table = 'campus_move_operations';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'post_snapshot' => 'array',
            'forced' => 'boolean',
            'rolled_back_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Admission, $this>
     */
    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function rolledBackBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rolled_back_by');
    }
}
