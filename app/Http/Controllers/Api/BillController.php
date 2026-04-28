<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\User;
use App\Services\DynamicPricingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class BillController extends Controller
{
    public function __construct(private DynamicPricingService $pricingService) {}

    // Warga - lihat tagihan sendiri
    public function index(Request $request): JsonResponse
    {
        $bills = Bill::with('payment')
            ->where('user_id', Auth::id())
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->year,   fn($q) => $q->where('billing_year', $request->year))
            ->when($request->month,  fn($q) => $q->where('billing_month', $request->month))
            ->orderByDesc('billing_year')
            ->orderByDesc('billing_month')
            ->paginate($request->per_page ?? 12);

        return response()->json($bills);
    }

    // Admin - semua tagihan
    public function indexAll(Request $request): JsonResponse
    {
        $bills = Bill::with('user', 'payment')
            ->when($request->status,  fn($q) => $q->where('status', $request->status))
            ->when($request->type,    fn($q) => $q->where('type', $request->type))
            ->when($request->month,   fn($q) => $q->where('billing_month', $request->month))
            ->when($request->year,    fn($q) => $q->where('billing_year', $request->year))
            ->when($request->search,  fn($q) => $q->whereHas('user', fn($u) =>
                $u->where('name', 'like', "%{$request->search}%")
            ))
            ->orderByDesc('billing_year')
            ->orderByDesc('billing_month')
            ->paginate($request->per_page ?? 15);

        return response()->json($bills);
    }

    public function show(Bill $bill): JsonResponse
    {
        /** @var User $authUser */
        $authUser = Auth::user();
        if ($bill->user_id !== Auth::id() && !$authUser->hasAnyRole(['pengurus','bendahara'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        return response()->json($bill->load('payment', 'user'));
    }

    public function dashboard(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = Auth::user();

        if ($authUser->hasAnyRole(['pengurus', 'bendahara'])) {
            return response()->json([
                'total_collected'   => Bill::where('status','paid')->whereMonth('updated_at', now())->sum('final_amount'),
                'total_outstanding' => Bill::where('status','unpaid')->sum('final_amount'),
                'overdue_count'     => Bill::where('status','overdue')->count(),
                'collection_rate'   => $this->getCollectionRate(),
                'monthly_summary'   => $this->getMonthlySummary(),
                'open_complaints'   => \App\Models\Complaint::whereIn('status',['open','in_progress'])->count(),
                'active_emergencies'=> \App\Models\EmergencyLog::whereNotIn('status',['resolved'])->count(),
                'total_warga'       => User::role('warga')->count(),
            ]);
        }

        // Warga
        $unpaidBills = Bill::with('payment')
            ->where('user_id', Auth::id())
            ->whereIn('status', ['unpaid', 'overdue'])
            ->get();

        return response()->json([
            'unpaid_bills'     => $unpaidBills,
            'total_outstanding'=> $unpaidBills->sum('final_amount'),
            'payment_history'  => \App\Models\Payment::with('bill')
                ->where('user_id', Auth::id())
                ->latest()->take(5)->get(),
        ]);
    }

    public function generateMonthly(Request $request): JsonResponse
    {
        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year'  => 'required|integer|min:2020',
        ]);
        $result = $this->pricingService->generateMonthlyBills($request->month, $request->year);
        return response()->json([
            'message' => "Tagihan berhasil dibuat: {$result['created']} baru, {$result['skipped']} sudah ada",
            'result'  => $result,
        ]);
    }

    public function waive(Bill $bill): JsonResponse
    {
        $bill->update(['status' => 'waived']);
        return response()->json(['message' => 'Tagihan berhasil dibebaskan']);
    }

    private function getCollectionRate(): float
    {
        $total = Bill::whereMonth('created_at', now())->count();
        $paid  = Bill::whereMonth('created_at', now())->where('status','paid')->count();
        return $total > 0 ? round(($paid / $total) * 100, 1) : 0;
    }

    private function getMonthlySummary(): array
    {
        return Bill::selectRaw('billing_month, billing_year, SUM(final_amount) as total, COUNT(*) as count, SUM(CASE WHEN status="paid" THEN final_amount ELSE 0 END) as collected')
            ->groupBy('billing_year', 'billing_month')
            ->orderByDesc('billing_year')
            ->orderByDesc('billing_month')
            ->take(12)->get()->toArray();
    }
}