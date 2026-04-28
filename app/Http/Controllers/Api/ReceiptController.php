<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

class ReceiptController extends Controller
{
    private function getPayment(Payment $payment): ?Payment
    {
        $authUser = Auth::user();

        if (!$authUser) {
            abort(403, 'Tidak terautentikasi');
        }

        /** @var \App\Models\User $authUser */
        if ($payment->user_id !== $authUser->id && !$authUser->hasAnyRole(['pengurus','bendahara'])) {
            abort(403, 'Anda tidak berhak mengakses kwitansi ini');
        }

        if ($payment->status !== 'confirmed') {
            abort(422, 'Kwitansi hanya tersedia untuk pembayaran yang sudah dikonfirmasi');
        }

        return $payment->load('bill', 'user', 'validator');
    }

    private function monthNames(): array
    {
        return [
            1=>'Januari', 2=>'Februari',  3=>'Maret',     4=>'April',
            5=>'Mei',     6=>'Juni',       7=>'Juli',       8=>'Agustus',
            9=>'September',10=>'Oktober', 11=>'November', 12=>'Desember',
        ];
    }

    public function generate(Payment $payment)
    {
        $payment = $this->getPayment($payment);

        $pdf = Pdf::loadView('receipts.payment', [
            'payment'      => $payment,
            'bill'         => $payment->bill,
            'user'         => $payment->user,
            'validator'    => $payment->validator,
            'monthNames'   => $this->monthNames(),
            'generated_at' => now()->format('d/m/Y H:i'),
        ]);

        $pdf->setPaper('a5', 'portrait');

        $filename = "kwitansi-VBT-" . str_pad($payment->id, 6, '0', STR_PAD_LEFT) . ".pdf";

        return $pdf->download($filename);
    }

    public function preview(Payment $payment)
    {
        $payment = $this->getPayment($payment);

        $pdf = Pdf::loadView('receipts.payment', [
            'payment'      => $payment,
            'bill'         => $payment->bill,
            'user'         => $payment->user,
            'validator'    => $payment->validator,
            'monthNames'   => $this->monthNames(),
            'generated_at' => now()->format('d/m/Y H:i'),
        ]);

        $pdf->setPaper('a5', 'portrait');

        return $pdf->stream("kwitansi-" . str_pad($payment->id, 6, '0', STR_PAD_LEFT) . ".pdf");
    }
}