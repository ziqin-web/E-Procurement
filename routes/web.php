<?php

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Route;

/*
 * Web cuma satu shell SPA Vue 3: semua path dilayani welcome.blade.php,
 * navigasinya ditangani router Vue di sisi klien.
 */

// buku panduan penggunaan — langsung diunduh sebagai PDF
Route::get('/panduan', function () {
    $pdf = Pdf::loadView('pdf.panduan')
        ->setPaper('A4', 'portrait');

    return $pdf->download('Panduan-Penggunaan-E-Procurement.pdf');
});

Route::get('/{any}', function () {
    return view('welcome');
})->where('any', '.*');
