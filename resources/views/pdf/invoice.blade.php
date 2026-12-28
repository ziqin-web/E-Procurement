<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; margin: 0; }
        .header { border-bottom: 3px double #333; padding-bottom: 8px; margin-bottom: 14px; }
        .company { font-size: 16px; font-weight: bold; }
        .muted { color: #555; }
        h1 { font-size: 15px; text-align: center; text-decoration: underline; margin: 14px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.meta td { padding: 3px 6px; vertical-align: top; }
        table.meta td.label { width: 160px; }
        th, td { border: 1px solid #999; padding: 6px 8px; }
        th { background: #f0f0f0; text-align: left; }
        .num { text-align: right; }
        .totals { width: 320px; float: right; }
        .totals td { border: none; padding: 3px 8px; }
        .totals td.line { border-top: 1px solid #999; }
        .totals .grand { font-weight: bold; font-size: 12px; }
        .clear { clear: both; }
        .banner { background: #fff7e6; border: 1px solid #f0c36d; padding: 8px; margin-bottom: 12px; }
        .footer { margin-top: 24px; font-size: 9px; color: #777; border-top: 1px solid #ccc; padding-top: 5px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">{{ $invoice->vendor->company_name ?? 'Vendor' }}</div>
        <div class="muted">{{ $invoice->vendor->address ?? '' }}</div>
        <div class="muted">NPWP: {{ $invoice->vendor->npwp ?? '-' }}</div>
    </div>

    <h1>INVOICE / TAGIHAN</h1>

    <table class="meta">
        <tr>
            <td class="label">No. Invoice</td><td>: <strong>{{ $invoice->number }}</strong></td>
            <td class="label">No. Invoice Vendor</td><td>: {{ $invoice->vendor_invoice_no }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Invoice</td><td>: {{ optional($invoice->invoice_date)->format('d/m/Y') }}</td>
            <td class="label">Jatuh Tempo</td><td>: {{ optional($invoice->due_date)->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td class="label">Tagih Kepada</td>
            <td>: <strong>{{ \App\Models\Setting::get('company_name', 'PT Contoh Nusantara') }}</strong><br>
                {{ \App\Models\Setting::get('company_address', '') }}</td>
            <td class="label">PO Terkait</td><td>: {{ $invoice->po->number ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Uraian</td><td colspan="3">: {{ $invoice->title }}</td>
        </tr>
    </table>

    @if ($invoice->items && $invoice->items->count())
    <table>
        <thead>
            <tr>
                <th style="width:30px">No</th>
                <th>Uraian</th>
                <th class="num">Qty</th>
                <th>Satuan</th>
                <th class="num">Harga Satuan</th>
                <th class="num">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $i => $item)
            <tr>
                <td class="num">{{ $i + 1 }}</td>
                <td>{{ $item->name }}</td>
                <td class="num">{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                <td>{{ $item->unit ?? 'unit' }}</td>
                <td class="num">{{ number_format($item->unit_price, 2, ',', '.') }}</td>
                <td class="num">{{ number_format($item->total_price, 2, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <div class="totals">
        <table>
            <tr><td>Subtotal</td><td class="num">Rp {{ number_format($invoice->subtotal, 2, ',', '.') }}</td></tr>
            <tr><td>PPN ({{ $invoice->tax_rate }}%)</td><td class="num">Rp {{ number_format($invoice->tax_amount, 2, ',', '.') }}</td></tr>
            @if ((float) $invoice->withholding > 0)
            <tr><td>Potongan PPh</td><td class="num">- Rp {{ number_format($invoice->withholding, 2, ',', '.') }}</td></tr>
            @endif
            <tr class="line grand"><td>Total Tagihan</td><td class="num">Rp {{ number_format($invoice->total_amount, 2, ',', '.') }}</td></tr>
            @if ((float) $invoice->paid_amount > 0)
            <tr><td>Sudah Dibayar</td><td class="num">Rp {{ number_format($invoice->paid_amount, 2, ',', '.') }}</td></tr>
            <tr class="line"><td>Sisa Tagihan</td><td class="num">Rp {{ number_format($invoice->total_amount - $invoice->paid_amount, 2, ',', '.') }}</td></tr>
            @endif
        </table>
    </div>
    <div class="clear"></div>

    @if ($invoice->match_po !== null)
    <div class="banner">
        <strong>Status Verifikasi Three-Way Matching:</strong>
        PO = {{ $invoice->match_po ? 'Cocok' : 'Tidak Cocok' }},
        Penerimaan = {{ $invoice->match_receipt ? 'Cocok' : 'Tidak Cocok' }},
        Harga = {{ $invoice->match_price ? 'Cocok' : 'Tidak Cocok' }}
        &middot; Status: <strong>{{ $invoice->status }}</strong>
    </div>
    @endif

    @if ($invoice->notes)
    <p><strong>Catatan:</strong><br>{!! nl2br(e($invoice->notes)) !!}</p>
    @endif

    <p style="margin-top: 30px">
        Hormat kami,<br><br><br>
        <strong>{{ $invoice->vendor->pic_name ?? '........................' }}</strong><br>
        <span class="muted">{{ $invoice->vendor->company_name ?? '' }}</span>
    </p>

    <div class="footer">
        Dokumen ini dibuat otom oleh sistem E-Procurement &middot; {{ $invoice->number }} &middot; dicetak {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
