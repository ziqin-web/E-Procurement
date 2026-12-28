<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>E-Procurement — {{ config('app.name', 'PT Contoh Nusantara') }}</title>
    @fonts
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>
            body { font-family: ui-sans-serif, system-ui, sans-serif; background: #0f172a; color: #cbd5e1;
                   display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
            .box { text-align: center; padding: 2rem; }
            code { background: #1e293b; padding: .15rem .5rem; border-radius: .375rem; color: #93c5fd; }
        </style>
    @endif
</head>
<body class="bg-slate-100 text-slate-800 antialiased">
    <div id="app">
        @if (!file_exists(public_path('build/manifest.json')) && !file_exists(public_path('hot')))
            <div class="box">
                <p style="font-size:1.1rem;color:#e2e8f0">Aset frontend belum dibuild.</p>
                <p style="margin-top:.75rem">Jalankan <code>npm run dev</code> (mode dev) atau <code>npm run build</code> (mode produksi), lalu muat ulang halaman ini.</p>
            </div>
        @endif
    </div>
</body>
</html>
