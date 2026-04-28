<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\User;
use App\Events\PaymentSubmitted;
use App\Notifications\PaymentStatusNotification;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
{
    /** @var \App\Models\User $authUser */
    $authUser = Auth::user();

    // Bendahara & Pengurus lihat semua payment
    if ($authUser->hasAnyRole(['bendahara', 'pengurus'])) {
        $payments = Payment::with('bill', 'user', 'validator')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->per_page !== 'all', fn($q) => $q->latest())
            ->latest()
            ->paginate($request->per_page ?? 50);

        return response()->json($payments);
    }

    // Warga hanya lihat milik sendiri
    $payments = Payment::with('bill')
        ->where('user_id', Auth::id())
        ->when($request->status, fn($q) => $q->where('status', $request->status))
        ->latest()
        ->paginate($request->per_page ?? 15);

    return response()->json($payments);
}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bill_id'     => 'required|exists:bills,id',
            'amount'      => 'required|numeric|min:0',
            'method'      => 'required|in:transfer,cash,qris,midtrans',
            'proof_image' => 'nullable|image|max:2048',
            'notes'       => 'nullable|string|max:500',
        ]);

        $bill = Bill::findOrFail($data['bill_id']);

        if ($bill->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $proofPath = null;
        if ($request->hasFile('proof_image')) {
            $proofPath = $request->file('proof_image')
                ->store('payments/proofs/' . now()->format('Y/m'), 'public');
        }

        $payment = Payment::create([
            'bill_id'     => $bill->id,
            'user_id'     => Auth::id(),
            'amount'      => $data['amount'],
            'method'      => $data['method'],
            'proof_image' => $proofPath,
            'notes'       => $data['notes'] ?? null,
            'status'      => 'pending',
            'paid_at'     => now(),
        ]);

        // Broadcast hanya kalau Reverb berjalan
        try {
            broadcast(new PaymentSubmitted($payment))->toOthers();
        } catch (\Exception $e) {
            Log::warning('Broadcast gagal: ' . $e->getMessage());
        }

        return response()->json([
            'message' => 'Pembayaran berhasil disubmit, menunggu konfirmasi bendahara',
            'payment' => $payment,
        ], 201);
    }

    public function confirmPayment(Request $request, Payment $payment): JsonResponse
    {
        /** @var User $authUser */
        $authUser = Auth::user();

        if (!$authUser->hasAnyRole(['bendahara', 'pengurus'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'action' => 'required|in:confirm,reject',
            'notes'  => 'nullable|string|max:500',
        ]);

        $status = $data['action'] === 'confirm' ? 'confirmed' : 'rejected';

        $payment->update([
            'status'       => $status,
            'validated_by' => Auth::id(),
            'validated_at' => now(),
            'notes'        => $data['notes'] ?? null,
        ]);

        if ($status === 'confirmed') {
            $payment->bill()->update(['status' => 'paid']);
        }

        /** @var User $paymentUser */
        $paymentUser = User::findOrFail($payment->user_id);
        $paymentUser->notify(new PaymentStatusNotification($payment));

        return response()->json([
            'message' => $status === 'confirmed'
                ? 'Pembayaran berhasil dikonfirmasi'
                : 'Pembayaran berhasil ditolak',
        ]);
    }

    public function show(Payment $payment): JsonResponse
    {
        /** @var User $authUser */
        $authUser = Auth::user();

        if ($payment->user_id !== Auth::id() && !$authUser->hasAnyRole(['bendahara', 'pengurus'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($payment->load('bill', 'user', 'validator'));
    }
}