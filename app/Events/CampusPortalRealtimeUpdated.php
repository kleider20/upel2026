<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * EN: Real-time signal for an administrative campus channel. It carries no
 * sensitive payload; the frontend reacts by reloading admin badges and panels.
 * ES: Señal en tiempo real para el canal administrativo de una sede. No lleva
 * datos sensibles; el frontend reacciona recargando insignias y paneles.
 */
class CampusPortalRealtimeUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(public readonly int $campusId) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('campus.'.$this->campusId)];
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
        return ['kind' => 'campus'];
    }
}
