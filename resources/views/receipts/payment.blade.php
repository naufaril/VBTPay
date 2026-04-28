<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Kwitansi Pembayaran</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; color: #1a1a1a; background: #fff; }
        .container { padding: 32px; max-width: 600px; margin: 0 auto; }

        /* Header */
        .header { text-align: center; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 2px solid #1d4ed8; }
        .logo-area { display: flex; align-items: center; justify-content: center; gap: 12px; margin-bottom: 8px; }
        .logo-box { width: 44px; height: 44px; background: #1d4ed8; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
        .logo-text { color: white; font-size: 20px; font-weight: bold; }
        .app-name { font-size: 22px; font-weight: bold; color: #1d4ed8; }
        .app-sub { font-size: 11px; color: #6b7280; margin-top: 2px; }
        .receipt-title { font-size: 13px; font-weight: bold; color: #374151; margin-top: 8px; letter-spacing: 2px; text-transform: uppercase; }

        /* Status Badge */
        .status-badge { display: inline-block; background: #dcfce7; color: #166534; padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: bold; margin: 12px 0; }

        /* Info Grid */
        .info-grid { display: table; width: 100%; margin-bottom: 20px; }
        .info-row { display: table-row; }
        .info-label { display: table-cell; width: 40%; color: #6b7280; padding: 4px 0; font-size: 11px; }
        .info-value { display: table-cell; color: #111827; padding: 4px 0; font-size: 11px; font-weight: 500; }

        /* Section */
        .section { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px; margin-bottom: 16px; }
        .section-title { font-size: 10px; font-weight: bold; color: #9ca3af; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; }

        /* Amount */
        .amount-box { background: #eff6ff; border: 2px solid #bfdbfe; border-radius: 8px; padding: 16px; text-align: center; margin-bottom: 16px; }
        .amount-label { font-size: 11px; color: #3b82f6; margin-bottom: 4px; }
        .amount-value { font-size: 22px; font-weight: bold; color: #1d4ed8; }

        /* Breakdown */
        .breakdown-row { display: flex; justify-content: space-between; padding: 3px 0; font-size: 11px; }
        .breakdown-label { color: #6b7280; }
        .breakdown-value { color: #111827; font-weight: 500; }
        .breakdown-total { border-top: 1px solid #e5e7eb; margin-top: 6px; padding-top: 6px; font-weight: bold; }

        /* Proof */
        .proof-section { margin-bottom: 16px; }
        .proof-img { width: 100%; max-height: 160px; object-fit: cover; border-radius: 6px; border: 1px solid #e5e7eb; }

        /* Footer */
        .footer { border-top: 1px solid #e5e7eb; padding-top: 16px; }
        .sign-area { display: flex; justify-content: space-between; margin-bottom: 16px; }
        .sign-box { text-align: center; width: 45%; }
        .sign-line { border-bottom: 1px solid #9ca3af; margin: 40px 0 4px; }
        .sign-name { font-size: 10px; color: #6b7280; }
        .watermark { text-align: center; font-size: 9px; color: #d1d5db; margin-top: 12px; }
        .valid-badge { background: #f0fdf4; border: 1px solid #86efac; border-radius: 6px; padding: 8px; text-align: center; margin-bottom: 12px; }
        .valid-text { font-size: 10px; color: #166534; }

        .divider { border: none; border-top: 1px dashed #d1d5db; margin: 16px 0; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .text-blue { color: #1d4ed8; }
        .text-gray { color: #6b7280; }
        .text-green { color: #166534; }
        .text-sm { font-size: 10px; }
    </style>
</head>
<body>
<div class="container">

    <!-- Header -->
    <div class="header">
        <div class="logo-area">
            <div class="logo-box">
                <span class="logo-text">V</span>
            </div>
            <div>
                <div class="app-name">VBTPay</div>
                <div class="app-sub">Villa Bukit Tidar Payment System</div>
            </div>
        </div>
        <div class="receipt-title">Kwitansi Pembayaran</div>
        <div class="status-badge">✓ LUNAS / CONFIRMED</div>
    </div>

    <!-- No Kwitansi & Tanggal -->
    <div class="section">
        <div class="section-title">Informasi Kwitansi</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">No. Kwitansi</div>
                <div class="info-value font-bold text-blue">KWT-{{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">No. Invoice</div>
                <div class="info-value">{{ $bill->invoice_number ?? '-' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Tanggal Bayar</div>
                <div class="info-value">{{ $payment->paid_at ? \Carbon\Carbon::parse($payment->paid_at)->format('d/m/Y H:i') : '-' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Tanggal Konfirmasi</div>
                <div class="info-value">{{ $payment->validated_at ? \Carbon\Carbon::parse($payment->validated_at)->format('d/m/Y H:i') : '-' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Dikonfirmasi Oleh</div>
                <div class="info-value">{{ $validator?->name ?? 'Bendahara' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Dicetak</div>
                <div class="info-value">{{ $generated_at }}</div>
            </div>
        </div>
    </div>

    <!-- Info Warga -->
    <div class="section">
        <div class="section-title">Data Warga</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Nama</div>
                <div class="info-value font-bold">{{ $user->name }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Alamat</div>
                <div class="info-value">Blok {{ $user->block_number }} / No. {{ $user->house_number }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">No. HP</div>
                <div class="info-value">{{ $user->phone ?? '-' }}</div>
            </div>
        </div>
    </div>

    <!-- Detail Tagihan -->
    <div class="section">
        <div class="section-title">Detail Tagihan</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Jenis Iuran</div>
                <div class="info-value font-bold" style="text-transform: capitalize">{{ $bill->type ?? '-' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Periode</div>
                <div class="info-value">{{ $monthNames[$bill->billing_month] ?? '-' }} {{ $bill->billing_year ?? '-' }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Metode Bayar</div>
                <div class="info-value" style="text-transform: capitalize">{{ $payment->method }}</div>
            </div>
            @if($payment->notes)
            <div class="info-row">
                <div class="info-label">Catatan</div>
                <div class="info-value">{{ $payment->notes }}</div>
            </div>
            @endif
        </div>

        @if($bill->pricing_breakdown && count($bill->pricing_breakdown) > 0)
        <hr class="divider">
        <div class="section-title">Rincian Harga</div>
        @foreach($bill->pricing_breakdown as $item)
        <div class="breakdown-row">
            <span class="breakdown-label">{{ $item['label'] }}</span>
            <span class="breakdown-value">Rp {{ number_format($item['amount'], 0, ',', '.') }}</span>
        </div>
        @endforeach
        <div class="breakdown-row breakdown-total">
            <span>Total</span>
            <span class="text-blue">Rp {{ number_format($bill->final_amount, 0, ',', '.') }}</span>
        </div>
        @endif
    </div>

    <!-- Jumlah Dibayar -->
    <div class="amount-box">
        <div class="amount-label">JUMLAH YANG DIBAYARKAN</div>
        <div class="amount-value">Rp {{ number_format($payment->amount, 0, ',', '.') }}</div>
    </div>

    <!-- Bukti Pembayaran -->
    @if($payment->proof_image)
    <div class="proof-section">
        <div class="section-title" style="margin-bottom: 6px; font-size: 10px; font-weight: bold; color: #9ca3af; text-transform: uppercase; letter-spacing: 1px;">Bukti Pembayaran</div>
        <img src="{{ public_path('storage/' . $payment->proof_image) }}"
             class="proof-img" alt="Bukti Pembayaran"/>
    </div>
    @endif

    <hr class="divider">

    <!-- Tanda Tangan -->
    <div class="sign-area">
        <div class="sign-box">
            <div class="text-sm text-gray">Warga</div>
            <div class="sign-line"></div>
            <div class="sign-name font-bold">{{ $user->name }}</div>
            <div class="sign-name">Blok {{ $user->block_number }}/{{ $user->house_number }}</div>
        </div>
        <div class="sign-box">
            <div class="text-sm text-gray">Bendahara</div>
            <div class="sign-line"></div>
            <div class="sign-name font-bold">{{ $validator?->name ?? 'Bendahara' }}</div>
            <div class="sign-name">Villa Bukit Tidar</div>
        </div>
    </div>

    <!-- Valid Badge -->
    <div class="valid-badge">
        <div class="valid-text">
            ✓ Dokumen ini sah sebagai bukti pembayaran resmi Villa Bukit Tidar
        </div>
    </div>

    <!-- Watermark -->
    <div class="watermark">
        Dicetak otomatis oleh sistem VBTPay — {{ $generated_at }} —
        ID: KWT-{{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}
    </div>

</div>
</body>
</html>