<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SystemBackup extends Model
{
    use HasFactory;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'type',
        'disk',
        'path',
        'size_bytes',
        'origin',
        'status',
        'error_message',
        'user_id',
        'deleted_by',
        'purge_after',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'purge_after' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * EN: Human label for the backup author; automatic runs have no user.
     * ES: Etiqueta legible del autor; los respaldos automáticos no tienen usuario.
     */
    public function creatorName(): string
    {
        if ($this->origin === 'automatic') {
            return 'Sistema automático';
        }

        return $this->creator?->name ?? 'Sistema automático';
    }

    /**
     * EN: Human label for the actor who deleted the backup.
     * ES: Etiqueta legible del actor que eliminó el respaldo.
     */
    public function deleterName(): string
    {
        return $this->deleter?->name ?? 'Sistema automático';
    }

    /**
     * EN: Friendly type label used by the trash and history tables.
     * ES: Etiqueta de tipo usada por las tablas de papelera e historial.
     */
    public function typeLabel(): string
    {
        return match ($this->type) {
            'files_private' => 'Archivos Private',
            'files_public' => 'Archivos Public',
            default => 'Base de Datos',
        };
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}
