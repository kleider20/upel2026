<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;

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
        ->toContain('cid:upel-logo@upel-impm')
        ->toContain('cid:impm-logo@upel-impm')
        ->not->toContain('Hello!')
        ->not->toContain('Reset Password Notification')
        ->not->toContain('data:image')
        ->not->toContain('base64,');

    expect(strlen($rendered))->toBeLessThan(20000);
});

test('outgoing mail html embeds UPEL and IMPM logos inline on send', function () {
    config()->set('mail.default', 'array');

    $user = User::factory()->create([
        'name' => 'Kleider Rosamilia',
        'email' => 'kleider@example.com',
    ]);

    $captured = null;
    Event::listen(MessageSending::class, function (MessageSending $event) use (&$captured): void {
        $captured = $event->message;
    });

    $user->notify(new ResetPassword('token-de-prueba'));

    expect($captured)->not->toBeNull();

    $html = (string) $captured->getHtmlBody();
    expect($html)
        ->toContain('cid:upel-logo@upel-impm')
        ->toContain('cid:impm-logo@upel-impm')
        ->not->toContain('data:image');

    $body = $captured->getBody();
    $parts = method_exists($body, 'getParts') ? $body->getParts() : [];

    $embeddedCids = [];
    foreach ($parts as $part) {
        if (! method_exists($part, 'getPreparedHeaders')) {
            continue;
        }

        $headers = $part->getPreparedHeaders();
        if ($headers->has('Content-ID')) {
            $embeddedCids[] = trim((string) $headers->get('Content-ID')->getBodyAsString(), '<>');
        }
    }

    expect($embeddedCids)->toContain('upel-logo@upel-impm')
        ->toContain('impm-logo@upel-impm');
});
