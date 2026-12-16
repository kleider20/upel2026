<?php

namespace App\Http\Controllers\Settings;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Services\SignatureImageProcessor;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'signatureImageUrl' => $user?->signature_image_path
                ? Storage::disk('public')->url($user->signature_image_path)
                : null,
            'canUploadSignature' => $user?->hasAnyRole([
                Role::Decano->value,
                Role::SuperAdmin->value,
                Role::Admin->value,
            ]) ?? false,
        ]);
    }

    /**
     * EN: Upload/update the user's signature image (used for signing certificates).
     * ES: Carga/actualiza la imagen de firma del usuario (usada para firmar constancias).
     */
    public function updateSignature(Request $request, SignatureImageProcessor $processor): RedirectResponse
    {
        $validated = $request->validate([
            'signature_image' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $old = $user->signature_image_path;
        $path = $processor->process($validated['signature_image'], 'signatures/users/'.$user->id, 'public', 400);

        if (is_string($old) && $old !== '' && $old !== $path) {
            Storage::disk('public')->delete($old);
        }

        $user->forceFill(['signature_image_path' => $path])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Firma actualizada correctamente.']);

        return to_route('profile.edit');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
