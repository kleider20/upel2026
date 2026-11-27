<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateStudentAvatarRequest;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class StudentAvatarController extends Controller
{
    /**
     * Actualiza el avatar público del estudiante sin afectar la fotografía
     * del expediente, que sigue sujeta a revisión del personal autorizado.
     */
    public function update(UpdateStudentAvatarRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $profile = StudentProfile::query()->where('user_id', $user->id)->firstOrFail();

        $avatar = $request->file('avatar');

        if ($avatar !== null) {
            if ($profile->avatar_path !== null) {
                Storage::disk('public')->delete($profile->avatar_path);
            }

            $profile->update([
                'avatar_path' => $avatar->store('students/'.$user->id.'/avatar', 'public'),
            ]);

            return back()->with('success', 'Tu avatar fue actualizado.');
        }

        if ($request->boolean('remove_avatar') && $profile->avatar_path !== null) {
            Storage::disk('public')->delete($profile->avatar_path);
            $profile->update(['avatar_path' => null]);

            return back()->with('success', 'Ahora se mostrarán tus iniciales como avatar.');
        }

        return back();
    }
}
