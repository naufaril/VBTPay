<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmergencyLog;
use App\Services\EmergencyService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class EmergencyController extends Controller
{
    public function __construct(private EmergencyService $emergencyService) {}

    public function trigger(Request $request): JsonResponse
    {
        $request->validate([
            'type'        => 'required|in:medical,fire,security,accident,other',
            'description' => 'nullable|string|max:500',
            'latitude'    => 'nullable|numeric',
            'longitude'   => 'nullable|numeric',
            'location_desc'=> 'nullable|string|max:255',
        ]);

        $emergency = $this->emergencyService->trigger($request->user(), $request->all());

        return response()->json([
            'message'   => 'Darurat berhasil dilaporkan! Satpam sedang dihubungi.',
            'emergency' => $emergency,
        ], 201);
    }

    public function respond(Request $request, EmergencyLog $emergency): JsonResponse
    {
        $this->authorize('respond-emergency');
        $emergency->update([
            'handled_by'   => $request->user()->id,
            'status'       => 'responded',
            'responded_at' => now(),
        ]);

        // Notif ke warga bahwa satpam sudah merespons
        $emergency->user->notify(new \App\Notifications\EmergencyResponseNotification($emergency));

        return response()->json(['message' => 'Anda telah menandai darurat ini sebagai direspons']);
    }

    public function resolve(Request $request, EmergencyLog $emergency): JsonResponse
    {
        $this->authorize('respond-emergency');
        $emergency->update(['status' => 'resolved', 'resolved_at' => now()]);
        return response()->json(['message' => 'Kedaruratan telah diselesaikan']);
    }

    public function index(): JsonResponse
    {
        $emergencies = EmergencyLog::with('user', 'handler')
            ->latest()
            ->paginate(20);
        return response()->json($emergencies);
    }
}