<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * EN: Real-time signal for a student's private portal channel. It carries no
 * sensitive payload; the frontend reacts by reloading its shared badges.
 * ES: Señal en tiempo real para el canal privado del portal del estudiante.
 * No lleva datos sensibles; el frontend reacciona recargando sus insignias.
 */
class StudentPortalRealtimeUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(public readonly int $studentId) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('App.Models.User.'.$this->studentId)];
    }

    public function broadcastAs(): string
    {
        return 'realtime.updated';
    }

    /**
     * @return array{kind: string}
     */
    public function broadcastWith(): array
    {
        return ['kind' => 'student'];
    }
}
