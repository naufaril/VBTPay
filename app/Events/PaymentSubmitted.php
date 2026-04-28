<?php
namespace App\Events;

use App\Models\Payment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentSubmitted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Payment $payment) {}

    public function broadcastOn(): array
    {
        return [new Channel('payments')];
    }

    public function broadcastAs(): string
    {
        return 'payment.submitted';
    }

    public function broadcastWith(): array
    {
        return [
            'id'      => $this->payment->id,
            'bill_id' => $this->payment->bill_id,
            'user'    => $this->payment->user->only('name', 'block_number'),
            'amount'  => $this->payment->amount,
            'method'  => $this->payment->method,
            'paid_at' => $this->payment->paid_at?->toISOString(),
        ];
    }
}