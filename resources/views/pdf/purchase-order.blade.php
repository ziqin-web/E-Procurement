<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Purchase Order {{ $po->number }}</title>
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
        .signatures { margin-top: 40px; }
        .signatures td { border: none; width: 33%; vertical-align: top; text-align: center; padding-top: 50px; }
        .footer { margin-top: 24px; font-size: 9px; color: #777; border-top: 1px solid #ccc; padding-top: 5px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">{{ \App\Models\Setting::get('company_name', 'PT Contoh Nusantara') }}</div>
        <div class="muted">{{ \App\Models\Setting::get('company_address', '') }}</div>
        <div class="muted">NPWP: {{ \App\Models\Setting::get('company_npwp', '') }} &middot; {{ \App\Models\Setting::get('company_email', '') }}</div>
    </div>

    <h1>PURCHASE ORDER</h1>

    <table class="meta">
        <tr>
            <td class="label">Nomor</td><td>: <strong>{{ $po->number }}</strong></td>
            <td class="label">Tanggal</td><td>: {{ optional($po->issue_date)->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td class="label">Kepada (Vendor)</td>
            <td>: <strong>{{ $po->vendor->company_name ?? '-' }}</strong><br>
                {{ $po->vendor->address ?? '' }}<br>
                NPWP: {{ $po->vendor->npwp ?? '-' }}
            </td>
            <td class="label">Termin Pembayaran</td><td>: {{ $po->payment_terms ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Divisi Pemohon</td><td>: {{ $po->division->name ?? '-' }}</td>
            <td class="label">Pengiriman</td><td>: {{ optional($po->delivery_date)->format('d/m/Y') }}</td>
        </tr>
        <tr>
            <td class="label">PR Terkait</td><td>: {{ $po->pr->number ?? '-' }}</td>
            <td class="label">Tempat Pengiriman</td><td>: {{ $po->delivery_place ?? '-' }}</td>
        </tr>
    </table>

    <p><strong>Uraian:</strong> {{ $po->subject }}</p>

    <table>
        <thead>
            <tr>
                <th style="width:30px">No</th>
                <th>Barang / Jasa</th>
                <th>Spesifikasi</th>
                <th class="num">Qty</th>
                <th>Satuan</th>
                <th class="num">Harga Satuan</th>
                <th class="num">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($po->items as $i => $item)
            <tr>
                <td class="num">{{ $i + 1 }}</td>
                <td>{{ $item->name }}</td>
                <td>{{ $item->specification ?? '-' }}</td>
                <td class="num">{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                <td>{{ $item->unit }}</td>
                <td class="num">{{ number_format($item->unit_price, 2, ',', '.') }}</td>
                <td class="num">{{ number_format($item->total_price, 2, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <table>
            <tr><td>Subtotal</td><td class="num">Rp {{ number_format($po->subtotal, 2, ',', '.') }}</td></tr>
            <tr><td>PPN ({{ $po->tax_rate }}%)</td><td class="num">Rp {{ number_format($po->tax_amount, 2, ',', '.') }}</td></tr>
            @if ((float) $po->discount > 0)
            <tr><td>Diskon</td><td class="num">- Rp {{ number_format($po->discount, 2, ',', '.') }}</td></tr>
            @endif
            <tr class="line grand"><td>Grand Total</td><td class="num">Rp {{ number_format($po->grand_total, 2, ',', '.') }}</td></tr>
        </table>
    </div>
    <div class="clear"></div>

    @if ($po->notes)
    <p><strong>Catatan:</strong><br>{!! nl2br(e($po->notes)) !!}</p>
    @endif

    <table class="signatures">
        <tr>
            <td>
                Hormat kami,<br><br><br><br>
                <strong>{{ $po->creator->name ?? '........................' }}</strong><br>
                <span class="muted">Procurement</span>
            </td>
            <td>
                Penerima Pesanan,<br><br><br><br>
                <strong>{{ $po->vendor->pic_name ?? '........................' }}</strong><br>
                <span class="muted">{{ $po->vendor->company_name ?? '' }}</span>
            </td>
            <td>
                Mengetahui,<br><br><br><br>
                <strong>........................</strong><br>
                <span class="muted">Manajer Pengadaan</span>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dokumen ini dibuat otomatis oleh sistem E-Procurement &middot; {{ $po->number }} &middot; dicetak {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
