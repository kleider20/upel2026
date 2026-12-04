<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $type
 * @property int|null $admission_id
 * @property int|null $user_id
 * @property int|null $actor_id
 * @property int|null $old_nucleo_id
 * @property int $new_nucleo_id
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
    'old_nucleo_id',
    'new_nucleo_id',
    'snapshot',
    'post_snapshot',
    'status',
    'forced',
    'rolled_back_at',
    'rolled_back_by',
])]
class NucleoMoveOperation extends Model
{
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
