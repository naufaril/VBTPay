<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\EmergencyLog;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class EmergencyTriggered implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public EmergencyLog $emergency) {}

    public function broadcastOn(): array
    {
        return [new Channel('emergency-alerts')];
    }

    public function broadcastAs(): string
    {
        return 'emergency.triggered';
    }

    public function broadcastWith(): array
    {
        return [
            'id'           => $this->emergency->id,
            'user'         => $this->emergency->user->only('name', 'block_number', 'house_number'),
            'type'         => $this->emergency->type,
            'location_desc'=> $this->emergency->location_desc,
            'latitude'     => $this->emergency->latitude,
            'longitude'    => $this->emergency->longitude,
            'triggered_at' => $this->emergency->created_at->toISOString(),
        ];
    }
}