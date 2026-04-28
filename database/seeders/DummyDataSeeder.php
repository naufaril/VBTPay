<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\Complaint;
use App\Models\Vendor;
use App\Models\PricingRule;
use App\Models\User;
use Carbon\Carbon;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $pengurus = User::role('pengurus')->first();
        $wargas   = User::role('warga')->get();

        // Pricing Rules
        $types = ['air', 'kebersihan', 'keamanan'];
        $prices = ['air' => 75000, 'kebersihan' => 50000, 'keamanan' => 100000];

        foreach ($types as $type) {
            PricingRule::firstOrCreate(
                ['bill_type' => $type, 'is_active' => true],
                [
                    'name'           => 'Iuran ' . ucfirst($type) . ' Standar',
                    'base_price'     => $prices[$type],
                    'rule_type'      => 'fixed',
                    'modifier_value' => 0,
                    'effective_from' => Carbon::now()->startOfYear(),
                    'is_active'      => true,
                    'description'    => 'Aturan harga standar untuk iuran ' . $type,
                    'created_by'     => $pengurus?->id ?? 1,
                ]
            );
        }

        // Bills untuk tiap warga - 3 bulan terakhir
        foreach ($wargas as $warga) {
            for ($m = 0; $m < 3; $m++) {
                $month = now()->subMonths($m);
                foreach ($types as $type) {
                    $exists = Bill::where('user_id', $warga->id)
                        ->where('type', $type)
                        ->where('billing_month', $month->month)
                        ->where('billing_year', $month->year)
                        ->exists();

                    if (!$exists) {
                        $amount = $prices[$type];
                        $status = $m === 0 ? 'unpaid' : 'paid';
                        $bill = Bill::create([
                            'user_id'        => $warga->id,
                            'type'           => $type,
                            'base_amount'    => $amount,
                            'final_amount'   => $amount,
                            'billing_month'  => $month->month,
                            'billing_year'   => $month->year,
                            'due_date'       => $month->copy()->endOfMonth(),
                            'status'         => $status,
                            'invoice_number' => Bill::generateInvoiceNumber($type, $month->month, $month->year),
                            'pricing_breakdown' => [
                                ['label' => 'Iuran dasar', 'amount' => $amount]
                            ],
                        ]);

                        // Buat payment untuk yang paid
                        if ($status === 'paid') {
                            Payment::create([
                                'bill_id'      => $bill->id,
                                'user_id'      => $warga->id,
                                'amount'       => $amount,
                                'method'       => collect(['transfer','qris','cash'])->random(),
                                'status'       => 'confirmed',
                                'validated_by' => $pengurus?->id,
                                'paid_at'      => $month->copy()->addDays(rand(1,25)),
                                'validated_at' => $month->copy()->addDays(rand(1,25)),
                            ]);
                        }
                    }
                }
            }
        }

        // Complaints
        $complaintData = [
            ['title' => 'Lampu jalan mati di blok B', 'category' => 'fasilitas', 'status' => 'open'],
            ['title' => 'Sampah tidak diangkut 3 hari', 'category' => 'kebersihan', 'status' => 'in_progress'],
            ['title' => 'Satpam tidak ada di pos', 'category' => 'keamanan', 'status' => 'resolved'],
        ];

        foreach ($wargas as $i => $warga) {
            if ($i < count($complaintData)) {
                Complaint::firstOrCreate(
                    ['user_id' => $warga->id, 'title' => $complaintData[$i]['title']],
                    [
                        'ticket_number' => Complaint::generateTicketNumber(),
                        'description'   => 'Keluhan mengenai ' . $complaintData[$i]['title'],
                        'category'      => $complaintData[$i]['category'],
                        'priority'      => 'medium',
                        'status'        => $complaintData[$i]['status'],
                    ]
                );
            }
        }

        // Vendors
        $vendorData = [
            ['name' => 'CV Bersih Jaya', 'category' => 'kebersihan', 'phone' => '081234560001', 'description' => 'Layanan kebersihan dan perawatan taman perumahan'],
            ['name' => 'Security Pro', 'category' => 'keamanan', 'phone' => '081234560002', 'description' => 'Jasa keamanan dan CCTV'],
            ['name' => 'Tukang Listrik 24 Jam', 'category' => 'listrik', 'phone' => '081234560003', 'description' => 'Instalasi dan perbaikan listrik'],
            ['name' => 'Taman Indah', 'category' => 'taman', 'phone' => '081234560004', 'description' => 'Perawatan taman dan tanaman hias'],
        ];

        foreach ($vendorData as $vd) {
            Vendor::firstOrCreate(
                ['name' => $vd['name']],
                [...$vd, 'is_active' => true]
            );
        }

        $this->command->info('✅ Data dummy berhasil dibuat!');
    }
}