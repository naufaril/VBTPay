<?php
namespace App\Notifications;

use App\Models\VendorOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class VendorOrderStatusNotification extends Notification
{
    use Queueable;

    public function __construct(public VendorOrder $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $statusLabel = [
            'accepted'    => 'Diterima oleh vendor',
            'in_progress' => 'Sedang dikerjakan',
            'completed'   => 'Telah selesai',
            'cancelled'   => 'Dibatalkan',
        ][$this->order->status] ?? $this->order->status;

        return [
            'type'         => 'vendor_order_status',
            'order_id'     => $this->order->id,
            'vendor_name'  => $this->order->vendor->name ?? 'Vendor',
            'status'       => $this->order->status,
            'status_label' => $statusLabel,
        ];
    }
}