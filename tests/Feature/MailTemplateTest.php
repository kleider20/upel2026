<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;

test('password reset mail uses institutional UPEL IMPM template in spanish', function () {
    $user = User::factory()->create([
        'name' => 'Kleider Rosamilia',
        'email' => 'kleider@example.com',
    ]);

    $notification = new ResetPassword('token-de-prueba');
    $mail = $notification->toMail($user);
    $rendered = (string) $mail->render();

    expect($rendered)
        ->toContain('UPEL')
        ->toContain('IMPM')
        ->toContain('Universidad Pedagógica Experimental Libertador')
        ->toContain('Instituto de Mejoramiento Profesional del Magisterio')
        ->toContain('Restablecer contraseña')
        ->toContain('Este es un mensaje automático generado por la Plataforma Académica UPEL')
        ->toContain('Todos los derechos reservados.')
        ->not->toContain('Hello!')
        ->not->toContain('Reset Password Notification');
});
