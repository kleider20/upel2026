<?php

namespace Database\Factories;

use App\Models\EmailTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailTemplate>
 */
class EmailTemplateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $key = $this->faker->unique()->slug(2);

        return [
            'key' => $key,
            'name' => 'Plantilla '.$key,
            'subject' => 'Asunto {{codigo}}',
            'title' => 'Título de prueba',
            'body' => 'Hola {{estudiante}}, este es un mensaje de prueba.',
            'button_text' => 'Ver detalle',
            'available_variables' => [
                'estudiante' => 'Nombre del estudiante',
                'codigo' => 'Código de referencia',
            ],
            'is_active' => true,
        ];
    }
}
