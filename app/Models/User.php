<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Concerns\BelongsToCampus;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $must_change_password
 * @property int|null $campus_id
 * @property bool $sees_all_campuses
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['campus_id', 'sees_all_campuses', 'name', 'email', 'password', 'must_change_password', 'signature_image_path'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    use BelongsToCampus;

    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Normaliza el nombre a Title Case al guardar y al mostrar.
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: static fn (?string $value): ?string => $value === null ? null : Str::title($value),
            set: static fn (?string $value): ?string => $value === null ? null : Str::title($value),
        );
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'sees_all_campuses' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return HasOne<StudentProfile, $this>
     */
    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    /**
     * @return HasOne<ProfessorProfile, $this>
     */
    public function professorProfile(): HasOne
    {
        return $this->hasOne(ProfessorProfile::class);
    }

    /**
     * Solicitud de admisión que originó la cuenta del estudiante.
     *
     * @return HasOne<Admission, $this>
     */
    public function admission(): HasOne
    {
        return $this->hasOne(Admission::class, 'converted_user_id');
    }

    /**
     * Indica si el usuario debe definir una contraseña propia.
     */
    public function needsPasswordChange(): bool
    {
        return (bool) $this->must_change_password;
    }

    /**
     * Materias que imparte el profesor.
     *
     * @return BelongsToMany<Subject, $this>
     */
    public function taughtSubjects(): BelongsToMany
    {
        return $this->belongsToMany(
            Subject::class,
            'professor_subjects',
            'professor_id',
            'subject_id',
        )->withTimestamps();
    }

    /**
     * Planes de evaluación creados por el docente.
     *
     * @return HasMany<EvaluationPlan, $this>
     */
    public function evaluationPlans(): HasMany
    {
        return $this->hasMany(EvaluationPlan::class, 'professor_id');
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'student_id');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'student_id');
    }

    /**
     * Institutional hierarchy of roles, highest rank first. Portal resolution
     * and label composition always follow this order, never the database
     * insertion order of Spatie's role assignments.
     * Jerarquía institucional de roles, del rango más alto al más bajo. La
     * resolución del portal y la composición de la etiqueta siguen siempre
     * este orden, nunca el orden de inserción de los roles en base de datos.
     *
     * @return array<int, Role>
     */
    public static function roleHierarchy(): array
    {
        return [
            Role::SuperAdmin,
            Role::Admin,
            Role::Decano,
            Role::CoordinadorAcademico,
            Role::PersonalAdministrativo,
            Role::Profesor,
            Role::Graduado,
            Role::Estudiante,
        ];
    }

    /**
     * Principal role of the user: the highest-ranked active role according to
     * the institutional hierarchy. Stable for multi-role users (e.g. dean +
     * professor always resolves to dean) regardless of assignment order.
     * Rol principal del usuario: el rol activo de mayor rango según la
     * jerarquía institucional. Estable para usuarios multi-rol (p. ej. decano
     * + profesor resuelve siempre a decano) sin importar el orden de asignación.
     */
    public function portalRole(): ?Role
    {
        foreach (self::roleHierarchy() as $rank) {
            if ($this->hasRole($rank->value)) {
                return $rank;
            }
        }

        return null;
    }

    /**
     * Human-readable label of the user's portal roles, ordered by the
     * institutional hierarchy. Multi-role users get a composed label
     * (e.g. "Decano · Profesor"); single-role users get the plain label.
     * Etiqueta legible de los roles del portal del usuario, ordenada por la
     * jerarquía institucional. Los usuarios multi-rol reciben una etiqueta
     * compuesta (p. ej. "Decano · Profesor"); los de un solo rol, la simple.
     */
    public function portalRoleLabel(): ?string
    {
        $labels = [];

        foreach (self::roleHierarchy() as $rank) {
            if ($this->hasRole($rank->value)) {
                $labels[] = $rank->label();
            }
        }

        return $labels === [] ? null : implode(' · ', $labels);
    }

    /**
     * Indica si el usuario puede entrar al portal administrativo.
     *
     * Se resuelve por permisos: cualquier rol que reciba al menos un permiso
     * administrativo entra. El superadministrador entra siempre por Gate.
     */
    public function isAdminPortalUser(): bool
    {
        return $this->canAny(Permission::values(Permission::administrative()));
    }

    /**
     * Indica si el usuario administra la plataforma (administrador o superadministrador).
     */
    public function isAdministrator(): bool
    {
        return $this->hasAnyRole([
            Role::Admin->value,
            Role::SuperAdmin->value,
        ]);
    }

    /**
     * Indica si el usuario es estudiante.
     */
    public function isStudent(): bool
    {
        return $this->can(Permission::StudentPortal->value);
    }

    /**
     * Indica si el usuario es profesor.
     */
    public function isProfessor(): bool
    {
        return $this->can(Permission::ProfessorPortal->value);
    }

    /**
     * Indica si el usuario es graduado.
     */
    public function isGraduate(): bool
    {
        return $this->can(Permission::GraduatePortal->value);
    }
}
