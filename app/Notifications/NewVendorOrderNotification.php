<?php
namespace App\Notifications;

use App\Models\VendorOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class NewVendorOrderNotification extends Notification
{
    use Queueable;

    public function __construct(public VendorOrder $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'        => 'new_vendor_order',
            'order_id'    => $this->order->id,
            'from'        => $this->order->user->name ?? 'Warga',
            'description' => $this->order->description,
            'status'      => $this->order->status,
        ];
    }
}