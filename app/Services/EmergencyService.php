<?php
namespace App\Services;

use App\Models\EmergencyLog;
use App\Models\User;
use App\Events\EmergencyTriggered;
use App\Notifications\EmergencyAlertNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EmergencyService
{
    public function trigger(User $user, array $data): EmergencyLog
    {
        $emergency = EmergencyLog::create([
            'user_id'       => $user->id,
            'type'          => $data['type'] ?? 'other',
            'description'   => $data['description'] ?? 'Darurat dari panic button',
            'latitude'      => $data['latitude'] ?? null,
            'longitude'     => $data['longitude'] ?? null,
            'location_desc' => $data['location_desc'] ?? $user->block_number ?? null,
            'status'        => 'triggered',
        ]);

        // Broadcast hanya kalau Reverb berjalan
        try {
            broadcast(new EmergencyTriggered($emergency))->toOthers();
        } catch (\Exception $e) {
            Log::warning('Emergency broadcast gagal: ' . $e->getMessage());
        }

        // Kirim notifikasi
        try {
            $this->notifySecurityGuards($emergency);
            $this->notifyManagement($emergency);
        } catch (\Exception $e) {
            Log::warning('Notifikasi gagal: ' . $e->getMessage());
        }

        return $emergency;
    }

    private function notifySecurityGuards(EmergencyLog $emergency): void
    {
        $guards = User::role('satpam')->where('is_active', true)->get();

        foreach ($guards as $guard) {
            if ($guard->whatsapp_number) {
                $this->sendWhatsApp(
                    $guard->whatsapp_number,
                    "🚨 *DARURAT VBTPay!*\n" .
                    "Dari: {$emergency->user->name} - {$emergency->user->block_number}/{$emergency->user->house_number}\n" .
                    "Jenis: " . strtoupper($emergency->type) . "\n" .
                    "Lokasi: {$emergency->location_desc}\n" .
                    "Waktu: " . now()->format('d/m/Y H:i:s') . "\n" .
                    "Segera tangani!"
                );
            }
        }
    }

    private function notifyManagement(EmergencyLog $emergency): void
    {
        $managers = User::role('pengurus')->get();

        foreach ($managers as $manager) {
            $manager->notify(new EmergencyAlertNotification($emergency));
        }
    }

    private function sendWhatsApp(string $number, string $message): void
    {
        Http::withHeaders(['Authorization' => config('services.whatsapp.token')])
            ->post(config('services.whatsapp.url'), [
                'target'  => $number,
                'message' => $message,
            ]);
    }
}