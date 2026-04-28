<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\Complaint;
use App\Models\EmergencyLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function adminOverview(): JsonResponse
    {
        return response()->json([
            'bills' => [
                'unpaid'  => Bill::where('status', 'unpaid')->count(),
                'paid'    => Bill::where('status', 'paid')->whereMonth('updated_at', now())->count(),
                'overdue' => Bill::where('status', 'overdue')->count(),
            ],
            'payments_pending'   => Payment::where('status', 'pending')
                ->with('user', 'bill')->latest()->take(10)->get(),
            'recent_complaints'  => Complaint::with('user')
                ->whereIn('status', ['open','in_progress'])
                ->latest()->take(5)->get(),
            'recent_emergencies' => EmergencyLog::with('user')
                ->whereNotIn('status', ['resolved'])
                ->latest()->take(5)->get(),
        ]);
    }

    public function collectionReport(Request $request): JsonResponse
    {
        $year = $request->get('year', now()->year);

        $monthly = Bill::selectRaw('
                billing_month,
                billing_year,
                SUM(final_amount) as total_billed,
                SUM(CASE WHEN status = "paid" THEN final_amount ELSE 0 END) as total_collected,
                COUNT(*) as total_bills,
                SUM(CASE WHEN status = "paid" THEN 1 ELSE 0 END) as paid_count
            ')
            ->where('billing_year', $year)
            ->groupBy('billing_year', 'billing_month')
            ->orderBy('billing_month')
            ->get();

        $totalBilled    = $monthly->sum('total_billed');
        $totalCollected = $monthly->sum('total_collected');

        return response()->json([
            'summary' => [
                'total_warga'       => User::role('warga')->count(),
                'total_billed'      => $totalBilled,
                'total_collected'   => $totalCollected,
                'total_outstanding' => Bill::where('status', 'unpaid')->sum('final_amount'),
                'overdue_count'     => Bill::where('status', 'overdue')->count(),
                'open_complaints'   => Complaint::whereIn('status', ['open','in_progress'])->count(),
                'active_emergencies'=> EmergencyLog::whereNotIn('status', ['resolved'])->count(),
            ],
            'monthly' => $monthly,
        ]);
    }
}