<?php

namespace App\Models;

use App\Enums\SuspensionResolution;
use Database\Factories\StudentSuspensionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $nucleo_id
 * @property array<int, int> $subject_ids
 * @property SuspensionResolution $resolution
 * @property Carbon|null $ends_at
 * @property Carbon|null $resolved_at
 * @property int|null $resolved_by
 * @property string|null $notes
 * @property Carbon|null $notified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'nucleo_id', 'subject_ids', 'resolution', 'ends_at', 'resolved_at', 'resolved_by', 'notes', 'notified_at'])]
class StudentSuspension extends Model
{
    /** @use HasFactory<StudentSuspensionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'subject_ids' => 'array',
            'resolution' => SuspensionResolution::class,
            'ends_at' => 'datetime',
            'resolved_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * @param  Builder<self>  $query
     */
    protected function scopePending(Builder $query): void
    {
        $query->where('resolution', SuspensionResolution::Pendiente->value);
    }

    /**
     * Indica si la decisión mantiene al estudiante inactivo.
     */
    public function keepsStudentInactive(): bool
    {
        return in_array($this->resolution, SuspensionResolution::inactiveCases(), true);
    }
}
