<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Models\User;
use App\Notifications\NewVendorOrderNotification;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class VendorController extends Controller
{
    // ===== WARGA =====

    public function index(): JsonResponse
    {
        $vendors = Vendor::where('is_active', true)
            ->orderBy('name')
            ->get();

        return response()->json($vendors);
    }

    public function show(Vendor $vendor): JsonResponse
    {
        return response()->json($vendor->load('user'));
    }

    public function createOrder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'vendor_id'   => 'required|exists:vendors,id',
            'description' => 'required|string|max:1000',
            'schedule_at' => 'nullable|date|after:now',
            'notes'       => 'nullable|string|max:500',
        ]);

        $order = VendorOrder::create([
            'vendor_id'   => $data['vendor_id'],
            'user_id'     => Auth::id(),
            'description' => $data['description'],
            'schedule_at' => $data['schedule_at'] ?? null,
            'notes'       => $data['notes'] ?? null,
            'status'      => 'pending',
        ]);

        // Notif ke akun vendor jika ada
        $vendor = Vendor::findOrFail($data['vendor_id']);
        if ($vendor->user_id) {
            $vendorUser = User::find($vendor->user_id);
            if ($vendorUser) {
                try {
                    $vendorUser->notify(new NewVendorOrderNotification($order));
                } catch (\Exception $e) {
                    // Abaikan error notifikasi
                }
            }
        }

        return response()->json([
            'message' => 'Pesanan berhasil dibuat',
            'order'   => $order->load('vendor'),
        ], 201);
    }

    public function myOrders(Request $request): JsonResponse
    {
        $orders = VendorOrder::with('vendor')
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(20);

        return response()->json($orders);
    }

    // ===== VENDOR USER =====

    public function vendorOrders(Request $request): JsonResponse
    {
        $vendor = Vendor::where('user_id', Auth::id())->first();

        if (!$vendor) {
            return response()->json([
                'data'         => [],
                'current_page' => 1,
                'last_page'    => 1,
                'total'        => 0,
            ]);
        }

        $orders = VendorOrder::with('user')
            ->where('vendor_id', $vendor->id)
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(50);

        return response()->json($orders);
    }

    public function getProfile(): JsonResponse
    {
        /** @var User $authUser */
        $authUser = Auth::user();

        $vendor = Vendor::where('user_id', $authUser->id)->first();

        if (!$vendor) {
            return response()->json([
                'id'          => null,
                'name'        => $authUser->name,
                'category'    => '',
                'description' => '',
                'phone'       => $authUser->phone ?? '',
                'whatsapp_number' => $authUser->whatsapp_number ?? '',
                'is_active'   => true,
            ]);
        }

        return response()->json($vendor);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'category'        => 'required|string',
            'description'     => 'nullable|string|max:1000',
            'phone'           => 'nullable|string|max:20',
            'whatsapp'        => 'nullable|string|max:20',
        ]);

        $vendor = Vendor::updateOrCreate(
            ['user_id' => Auth::id()],
            [
                'name'            => $data['name'],
                'category'        => $data['category'],
                'description'     => $data['description'] ?? null,
                'phone'           => $data['phone'] ?? null,
                'whatsapp_number' => $data['whatsapp'] ?? null,
                'is_active'       => true,
            ]
        );

        return response()->json([
            'message' => 'Profil berhasil disimpan',
            'vendor'  => $vendor,
        ]);
    }

    public function updateOrderStatus(Request $request, VendorOrder $order): JsonResponse
    {
        /** @var User $authUser */
        $authUser = Auth::user();

        // Cek apakah vendor ini milik user yang login
        $vendor = Vendor::where('user_id', $authUser->id)->first();

        if (!$vendor || $order->vendor_id !== $vendor->id) {
            // Pengurus juga boleh update
            if (!$authUser->hasAnyRole(['pengurus', 'bendahara'])) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        $data = $request->validate([
            'status' => 'required|in:pending,accepted,in_progress,completed,cancelled',
            'notes'  => 'nullable|string|max:500',
        ]);

        $order->update([
            'status' => $data['status'],
            'notes'  => $data['notes'] ?? $order->notes,
        ]);

        // Notif ke warga saat status berubah
        try {
            $orderUser = User::find($order->user_id);
            $orderUser?->notify(new \App\Notifications\VendorOrderStatusNotification($order));
        } catch (\Exception $e) {
            // Abaikan
        }

        return response()->json([
            'message' => 'Status pesanan diperbarui',
            'order'   => $order->fresh()->load('vendor', 'user'),
        ]);
    }

    // ===== PENGURUS/ADMIN =====

    public function indexAll(): JsonResponse
    {
        $vendors = Vendor::with('user')
            ->withCount('orders')
            ->orderBy('name')
            ->get();

        return response()->json($vendors);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'category'        => 'required|string',
            'description'     => 'nullable|string|max:1000',
            'phone'           => 'nullable|string|max:20',
            'whatsapp_number' => 'nullable|string|max:20',
            'email'           => 'nullable|email',
            'user_id'         => 'nullable|exists:users,id',
        ]);

        $vendor = Vendor::create([
            ...$data,
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Vendor berhasil ditambahkan',
            'vendor'  => $vendor->load('user'),
        ], 201);
    }

    public function update(Request $request, Vendor $vendor): JsonResponse
    {
        $data = $request->validate([
            'name'            => 'sometimes|string|max:255',
            'category'        => 'sometimes|string',
            'description'     => 'nullable|string|max:1000',
            'phone'           => 'nullable|string|max:20',
            'whatsapp_number' => 'nullable|string|max:20',
            'is_active'       => 'sometimes|boolean',
            'user_id'         => 'nullable|exists:users,id',
        ]);

        $vendor->update($data);

        return response()->json([
            'message' => 'Vendor berhasil diperbarui',
            'vendor'  => $vendor->fresh()->load('user'),
        ]);
    }

    public function destroy(Vendor $vendor): JsonResponse
    {
        $vendor->delete();
        return response()->json(['message' => 'Vendor berhasil dihapus']);
    }

    // ===== ALL ORDERS (pengurus) =====

    public function allOrders(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = Auth::user();

        if (!$authUser->hasAnyRole(['pengurus', 'bendahara'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $orders = VendorOrder::with('vendor', 'user')
            ->when($request->status,    fn($q) => $q->where('status', $request->status))
            ->when($request->vendor_id, fn($q) => $q->where('vendor_id', $request->vendor_id))
            ->latest()
            ->paginate(20);

        return response()->json($orders);
    }
}