<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; margin: 0; }
        .header { border-bottom: 3px double #333; padding-bottom: 8px; margin-bottom: 12px; }
        .company { font-size: 15px; font-weight: bold; }
        .muted { color: #555; }
        h1 { font-size: 14px; text-align: center; text-decoration: underline; margin: 12px 0 4px; }
        .period { text-align: center; margin-bottom: 14px; color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 4px 6px; word-break: break-word; }
        th { background: #f0f0f0; text-align: left; font-size: 9px; }
        td { font-size: 9px; }
        .num { text-align: right; }
        .footer { margin-top: 16px; font-size: 9px; color: #777; border-top: 1px solid #ccc; padding-top: 5px; }
        .empty { text-align: center; padding: 20px; color: #999; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">{{ \App\Models\Setting::get('company_name', 'PT Contoh Nusantara') }}</div>
        <div class="muted">{{ \App\Models\Setting::get('company_address', '') }}</div>
    </div>

    <h1>{{ $title }}</h1>
    <div class="period">Dicetak: {{ $generatedAt }}</div>

    @if ($rows->count())
    <table>
        <thead>
            <tr>
                <th style="width:26px">No</th>
                @foreach ($headers as $header)
                <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $i => $row)
            <tr>
                <td class="num">{{ $i + 1 }}</td>
                @foreach ($headers as $header)
                <td>{{ $row[$header] ?? '-' }}</td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <div class="empty">Tidak ada data untuk periode ini.</div>
    @endif

    <div class="footer">
        Total data: {{ $rows->count() }} baris &middot; Dihasilkan otomatis oleh modul Reporting &amp; Analytics E-Procurement.
    </div>
</body>
</html>
