<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * EN: Default course factory state.
     * ES: Estado por defecto de la f?brica de cursos.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'campus_id' => 1,
            'name' => fake()->unique()->sentence(3),
            'category' => fake()->randomElement(array_keys(Course::categories())),
            'vicerrectorado' => fake()->randomElement(array_keys(Course::vicerrectorados())),
            'description' => fake()->sentence(12),
            'modality' => fake()->randomElement(array_keys(Course::modalities())),
            'duration_weeks' => fake()->numberBetween(2, 16),
            'workload_hours' => fake()->numberBetween(20, 160),
            'price' => fake()->randomElement(['Certificado', 'Bs. 1.200']),
            'icon' => fake()->randomElement(array_keys(Course::icons())),
            'audience' => 'publico',
            'color' => fake()->randomElement(array_keys(Course::colors())),
            'is_active' => true,
        ];
    }
}
