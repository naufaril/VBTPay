<?php
namespace App\Services;

use App\Models\Bill;
use App\Models\PricingRule;
use App\Models\User;

class DynamicPricingService
{
    public function calculateBill(User $user, string $type, int $month, int $year): array
    {
        $rule = PricingRule::where('bill_type', $type)
            ->where('is_active', true)
            ->where('effective_from', '<=', now())
            ->latest('effective_from')
            ->first();

        if (!$rule) {
            return ['base' => 0, 'final' => 0, 'breakdown' => []];
        }

        $baseAmount = $rule->base_price;
        $breakdown = [
            ['label' => 'Iuran dasar', 'amount' => $baseAmount],
        ];

        // Late payment penalty
        $lastBill = $user->bills()
            ->where('type', $type)
            ->where('status', 'overdue')
            ->latest()
            ->first();

        $penalty = 0;
        if ($lastBill) {
            $penalty = $baseAmount * 0.05; // 5% denda
            $breakdown[] = ['label' => 'Denda keterlambatan (5%)', 'amount' => $penalty];
        }

        // High consumption tier (untuk air)
        $tierSurcharge = 0;
        if ($type === 'air') {
            $consumption = $this->getWaterConsumption($user, $month, $year);
            if ($consumption > 20) {
                $tierSurcharge = ($consumption - 20) * 500;
                $breakdown[] = ['label' => "Kelebihan pemakaian air ({$consumption}m³)", 'amount' => $tierSurcharge];
            }
        }

        // Seasonal adjustment
        $seasonal = $this->getSeasonalMultiplier($month);
        if ($seasonal !== 1.0) {
            $seasonalAdj = ($baseAmount * $seasonal) - $baseAmount;
            $breakdown[] = ['label' => 'Penyesuaian musiman', 'amount' => $seasonalAdj];
        }

        $finalAmount = $baseAmount + $penalty + $tierSurcharge + (($baseAmount * $seasonal) - $baseAmount);

        return [
            'base' => $baseAmount,
            'final' => max(0, $finalAmount),
            'breakdown' => $breakdown,
        ];
    }

    private function getWaterConsumption(User $user, int $month, int $year): float
    {
        // Bisa diambil dari meter reading table
        return 15.0; // placeholder
    }

    private function getSeasonalMultiplier(int $month): float
    {
        // Musim kemarau (Jun-Sep) harga air naik 10%
        return in_array($month, [6, 7, 8, 9]) ? 1.10 : 1.0;
    }

    public function generateMonthlyBills(int $month, int $year): array
    {
        $users = User::where('is_active', true)->role('warga')->get();
        $billTypes = ['air', 'kebersihan', 'keamanan'];
        $results = ['created' => 0, 'skipped' => 0];

        foreach ($users as $user) {
            foreach ($billTypes as $type) {
                $exists = Bill::where('user_id', $user->id)
                    ->where('type', $type)
                    ->where('billing_month', $month)
                    ->where('billing_year', $year)
                    ->exists();

                if ($exists) { $results['skipped']++; continue; }

                $calculated = $this->calculateBill($user, $type, $month, $year);
                Bill::create([
                    'user_id'          => $user->id,
                    'type'             => $type,
                    'base_amount'      => $calculated['base'],
                    'final_amount'     => $calculated['final'],
                    'billing_month'    => $month,
                    'billing_year'     => $year,
                    'due_date'         => now()->setMonth($month)->setYear($year)->endOfMonth(),
                    'invoice_number'   => Bill::generateInvoiceNumber($type, $month, $year),
                    'pricing_breakdown'=> $calculated['breakdown'],
                ]);
                $results['created']++;
            }
        }

        return $results;
    }
}