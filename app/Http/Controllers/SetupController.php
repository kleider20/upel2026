<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Nucleo;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\SetupStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Asistente de configuración inicial de la instancia.
 */
class SetupController extends Controller
{
    public function __construct(private readonly SetupStatusService $setup) {}

    public function step1(): Response
    {
        return Inertia::render('setup/step1', [
            'nucleo' => session('setup.nucleo', []),
        ]);
    }

    public function storeStep1(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'codigo' => ['required', 'string', 'max:10', 'regex:/^[A-Z]{2,5}$/'],
            'nombre_completo' => ['required', 'string', 'max:200'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email_contacto' => ['nullable', 'email', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:500'],
            'horario' => ['nullable', 'string', 'max:120'],
        ]);

        $request->session()->put('setup.nucleo', $data);

        return redirect()->route('setup.step2');
    }

    public function step2(): Response
    {
        return Inertia::render('setup/step2', [
            'nucleo' => session('setup.nucleo', []),
            'nucleos' => Nucleo::query()->orderBy('nombre')->get(['id', 'nombre'])->all(),
        ]);
    }

    public function storeStep2(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tipo' => ['required', 'in:principal,secundario,independiente'],
            'nucleo_padre_id' => ['nullable', 'integer', 'exists:nucleos,id'],
        ]);

        $request->session()->put('setup.jerarquia', $data);

        return redirect()->route('setup.step3');
    }

    public function step3(): Response
    {
        return Inertia::render('setup/step3', [
            'nucleo' => session('setup.nucleo', []),
        ]);
    }

    public function storeStep3(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $nucleoData = session('setup.nucleo', []);
        $jerarquia = session('setup.jerarquia', []);

        abort_if($nucleoData === [], 422, 'Faltan los datos del núcleo del paso 1.');

        $nucleo = Nucleo::query()->create([
            ...$nucleoData,
            'slug' => Str::slug((string) $nucleoData['nombre']),
            'nombre_completo' => $nucleoData['nombre_completo'],
            'tipo' => $jerarquia['tipo'] ?? 'independiente',
            'nucleo_padre_id' => $jerarquia['nucleo_padre_id'] ?? null,
            'activo' => true,
        ]);

        $decano = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'nucleo_id' => $nucleo->id,
            'must_change_password' => true,
            'email_verified_at' => now(),
        ]);
        $decano->assignRole(Role::Decano->value);

        SystemSetting::set('nucleo_id', $nucleo->id, 'nucleo');
        SystemSetting::set('nucleo_codigo', $nucleo->codigo, 'nucleo');
        SystemSetting::set('nucleo_nombre', $nucleo->nombre, 'nucleo');
        SystemSetting::set('nucleo_nombre_completo', $nucleo->nombre_completo, 'nucleo');
        $this->setup->markAsConfigured();

        $request->session()->forget(['setup.nucleo', 'setup.jerarquia']);
        Log::channel('database')->info('Instancia configurada', ['nucleo_id' => $nucleo->id]);

        return redirect()->route('admin.login')->with('success', 'La instancia quedó configurada.');
    }
}
