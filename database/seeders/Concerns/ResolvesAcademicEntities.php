<?php

namespace Database\Seeders\Concerns;

use App\Models\AcademicPeriod;
use App\Models\Career;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\Administration\AdminSeeder;

/**
 * Resolves academic entities that seeders query by code or name.
 *
 * Resuelve las entidades académicas que los seeders consultan por código o nombre.
 */
trait ResolvesAcademicEntities
{
    /**
     * Career by code; fails if it does not exist.
     *
     * Carrera por código; falla si no existe.
     */
    protected function getCareer(string $code): Career
    {
        return Career::query()->where('code', $code)->firstOrFail();
    }

    /**
     * Career by code; returns null if it does not exist.
     *
     * Carrera por código; devuelve null si no existe.
     */
    protected function getCareerOrNull(string $code): ?Career
    {
        return Career::query()->where('code', $code)->first();
    }

    /**
     * Academic period by name; fails if it does not exist.
     *
     * Período académico por nombre; falla si no existe.
     */
    protected function getAcademicPeriod(string $name): AcademicPeriod
    {
        return AcademicPeriod::query()->where('name', $name)->firstOrFail();
    }

    /**
     * Subject by career and name; fails if it does not exist.
     *
     * Materia por carrera y nombre; falla si no existe.
     */
    protected function getSubject(Career $career, string $name): Subject
    {
        return Subject::query()
            ->whereBelongsTo($career)
            ->where('name', $name)
            ->firstOrFail();
    }

    /**
     * System administrator user; fails if it does not exist.
     *
     * Usuario administrador del sistema; falla si no existe.
     */
    protected function getAdminUser(): User
    {
        return User::query()
            ->where('email', AdminSeeder::ADMIN_EMAIL)
            ->firstOrFail();
    }
}
