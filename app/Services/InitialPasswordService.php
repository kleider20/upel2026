<?php

namespace App\Services;

use App\Mail\AdmissionConverted;
use App\Mail\PasswordResetByAdmin;
use App\Models\Admission;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Credenciales temporales de un solo uso (primer acceso y rescates).
 *
 * La contraseña en claro vive solo cifrada en caché durante unos minutos y se
 * consume en la primera lectura; nunca se guarda en texto plano en la BD ni se
 * expone en el enlace firmado de seguimiento. El superadministrador queda fuera
 * de este flujo: su resurrección se hace solo por Artisan.
 */
class InitialPasswordService
{
    private const TTL_MINUTES = 10;

    /**
     * Genera una contraseña temporal, avisa al usuario y prepara la revelación única.
     *
     * @return array{token: string, password: string}
     */
    public function issue(User $user, ?Admission $admission = null): array
    {
        $password = Str::password(16);
        $token = Str::random(48);

        $user->forceFill([
            'password' => Hash::make($password),
            'must_change_password' => true,
        ])->save();

        Cache::put($this->key($user->id), [
            'token_hash' => hash('sha256', $token),
            'password' => encrypt($password),
        ], Carbon::now()->addMinutes(self::TTL_MINUTES));

        Mail::to($user->email)->queue(
            $admission !== null
                ? new AdmissionConverted($admission, $user, $password)
                : new PasswordResetByAdmin($user, $password),
        );

        return ['token' => $token, 'password' => $password];
    }

    public function reveal(int $userId, string $token): ?string
    {
        $key = $this->key($userId);
        $payload = Cache::get($key);

        if (! is_array($payload)
            || ! isset($payload['token_hash'], $payload['password'])
            || ! hash_equals((string) $payload['token_hash'], hash('sha256', $token))
        ) {
            return null;
        }

        Cache::forget($key);

        return decrypt((string) $payload['password']);
    }

    private function key(int $userId): string
    {
        return 'initial-password:'.$userId;
    }
}
