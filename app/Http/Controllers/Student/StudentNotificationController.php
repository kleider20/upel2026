<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StudentBadgeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudentNotificationController extends Controller
{
    /**
     * Mark one of the authenticated student's notifications as read.
     * Marca una notificación del estudiante autenticado como leída.
     */
    public function __invoke(Request $request, string $notification): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        $user
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail()
            ->markAsRead();

        // EN: The unread counter feeds the cached student badge; refresh it.
        // ES: El contador de no leídas alimenta la insignia cacheada del estudiante; refréscala.
        StudentBadgeService::flush();

        return back();
    }

    /**
     * Mark every notification of the authenticated student as read.
     * Marca todas las notificaciones del estudiante autenticado como leídas.
     */
    public function readAll(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->isStudent(), 403);

        $user->unreadNotifications->each(static fn ($notification) => $notification->markAsRead());

        // EN: The unread counter feeds the cached student badge; refresh it.
        // ES: El contador de no leídas alimenta la insignia cacheada del estudiante; refréscala.
        StudentBadgeService::flush();

        return back();
    }
}
