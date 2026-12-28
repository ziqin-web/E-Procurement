<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { size: A4; margin: 2cm 1.8cm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #1e293b; line-height: 1.55; }
    h1.bab { font-size: 15pt; color: #1d4ed8; border-bottom: 2px solid #1d4ed8; padding-bottom: 4px; margin-bottom: 10px; page-break-before: always; }
    h2 { font-size: 11.5pt; color: #0f172a; margin-top: 14px; margin-bottom: 4px; }
    h3 { font-size: 10pt; color: #334155; margin-top: 10px; margin-bottom: 3px; }
    table { border-collapse: collapse; width: 100%; margin: 8px 0; font-size: 9pt; }
    th, td { border: 1px solid #94a3b8; padding: 5px 7px; text-align: left; vertical-align: top; }
    th { background: #e2e8f0; font-weight: bold; }
    .cover { text-align: center; margin-top: 130px; }
    .cover .judul { font-size: 25pt; color: #1d4ed8; font-weight: bold; line-height: 1.3; }
    .cover .sub { font-size: 13pt; color: #334155; margin-top: 14px; }
    .cover .meta { font-size: 10pt; color: #64748b; margin-top: 60px; line-height: 1.8; }
    .cover .garis { border: none; border-top: 3px solid #1d4ed8; width: 60%; margin: 22px auto; }
    .tip { background: #eff6ff; border-left: 4px solid #3b82f6; padding: 6px 10px; margin: 8px 0; }
    .shot { margin: 10px 0 14px; text-align: center; page-break-inside: avoid; }
    .shot img { width: 100%; border: 1px solid #cbd5e1; }
    .shot .ket { font-size: 8.5pt; color: #64748b; margin: 4px 0 0; }
    .catatan { background: #fffbeb; border-left: 4px solid #f59e0b; padding: 6px 10px; margin: 8px 0; }
    .peringatan { background: #fef2f2; border-left: 4px solid #ef4444; padding: 6px 10px; margin: 8px 0; }
    ol, ul { margin: 6px 0; padding-left: 22px; }
    li { margin-bottom: 3px; }
    .toc { list-style: none; padding-left: 0; }
    .toc li { margin-bottom: 5px; }
    .toc .bab-no { display: inline-block; width: 78px; color: #1d4ed8; font-weight: bold; }
    .kotak { background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 10px; font-family: 'DejaVu Sans Mono', monospace; font-size: 9pt; margin: 6px 0; }
    .halaman kosong { page-break-before: always; }
    strong { color: #0f172a; }
</style>
</head>
<body>

<!-- ============================== SAMPUL ============================== -->
<div class="cover">
    <div style="font-size: 11pt; letter-spacing: 3px; color: #64748b;">PT CONTOH NUSANTARA</div>
    <hr class="garis">
    <div class="judul">PANDUAN PENGGUNAAN<br>APLIKASI E-PROCUREMENT</div>
    <div class="sub">Sistem Pengadaan Elektronik Perusahaan</div>
    <hr class="garis">
    <div class="meta">
        Versi 1.0 &mdash; Desember 2026<br>
        Disusun oleh: Tim Information Technology<br>
        Berlaku untuk: Seluruh karyawan &amp; vendor terdaftar<br>
        Klasifikasi: Internal
    </div>
</div>

<!-- ============================== DAFTAR ISI ============================== -->
<h1 class="bab">Daftar Isi</h1>
<ul class="toc">
    <li><span class="bab-no">Bab 1</span> Pendahuluan &mdash; Tentang Aplikasi dan Istilah</li>
    <li><span class="bab-no">Bab 2</span> Memulai: Login, Akun, dan Notifikasi</li>
    <li><span class="bab-no">Bab 3</span> Dashboard</li>
    <li><span class="bab-no">Bab 4</span> Procurement Planning (Perencanaan Pengadaan)</li>
    <li><span class="bab-no">Bab 5</span> Purchase Requisition (Permintaan Pembelian)</li>
    <li><span class="bab-no">Bab 6</span> Approval Management (Persetujuan)</li>
    <li><span class="bab-no">Bab 7</span> Vendor Management (Kelola Vendor)</li>
    <li><span class="bab-no">Bab 8</span> Vendor Portal (Khusus Vendor)</li>
    <li><span class="bab-no">Bab 9</span> E-Sourcing / RFQ (Permintaan Penawaran)</li>
    <li><span class="bab-no">Bab 10</span> E-Tendering (Pelelangan)</li>
    <li><span class="bab-no">Bab 11</span> Bid Evaluation (Evaluasi Penawaran)</li>
    <li><span class="bab-no">Bab 12</span> Purchase Order (Surat Perintah Kerja)</li>
    <li><span class="bab-no">Bab 13</span> Contract Management (Kontrak)</li>
    <li><span class="bab-no">Bab 14</span> Penerimaan Barang &amp; Jasa (BAST)</li>
    <li><span class="bab-no">Bab 15</span> Invoice (Tagihan &amp; Pembayaran)</li>
    <li><span class="bab-no">Bab 16</span> Vendor Performance (Kinerja Vendor)</li>
    <li><span class="bab-no">Bab 17</span> Reporting &amp; Analytics (Pelaporan)</li>
    <li><span class="bab-no">Bab 18</span> Master Data</li>
    <li><span class="bab-no">Bab 19</span> System Administration (Administrasi Sistem)</li>
    <li><span class="bab-no">Bab 20</span> Sembilan Alur Pengadaan Lengkap</li>
    <li><span class="bab-no">Bab 21</span> Peran &amp; Hak Akses Pengguna</li>
    <li><span class="bab-no">Bab 22</span> Status Dokumen (Panduan Status)</li>
    <li><span class="bab-no">Bab 23</span> Troubleshooting &amp; Pertanyaan Umum</li>
    <li><span class="bab-no">Lampiran</span> Akun Demo &amp; Kartu Cepat (Quick Reference)</li>
</ul>

<!-- ============================== BAB 1 ============================== -->
<h1 class="bab">Bab 1 &mdash; Pendahuluan</h1>

<h2>1.1 Tentang Aplikasi</h2>
<p>Aplikasi <strong>E-Procurement</strong> adalah sistem pengadaan elektronik milik PT Contoh Nusantara
yang dipakai untuk mengelola seluruh siklus pengadaan &mdash; dari perencanaan, permintaan pembelian,
persetujuan, pemilihan vendor, sampai pembayaran &mdash; dalam satu sistem yang tercatat dan teraudit.</p>

<p>Aplikasi ini terdiri dari 16 modul utama, dapat diakses melalui peramban (browser) di alamat
aplikasi, dan terdiri dari dua bagian antarmuka:</p>
<table>
    <tr><th style="width:30%">Bagian</th><th>Dipakai oleh</th><th>Isi</th></tr>
    <tr><td><strong>Aplikasi Internal</strong></td><td>Karyawan (requester, officer, manajemen, keuangan, gudang, legal, auditor)</td>
        <td>Dashboard, perencanaan, PR, approval, pengadaan, PO, kontrak, BAST, invoice, laporan, administrasi</td></tr>
    <tr><td><strong>Vendor Portal</strong></td><td>Vendor / pemasok terdaftar</td>
        <td>Peluang pengadaan, penawaran RFQ &amp; tender, PO, kontrak, invoice, profil &amp; legalitas</td></tr>
</table>

<h2>1.2 Cakupan Fitur</h2>
<table>
    <tr><th style="width:6%">No</th><th style="width:34%">Modul</th><th>Fungsi singkat</th></tr>
    <tr><td>1</td><td>Dashboard</td><td>Ringkasan anggaran, aktivitas, dan dokumen dalam satu layar</td></tr>
    <tr><td>2</td><td>Procurement Planning</td><td>Rencana pengadaan tahunan per divisi &amp; sumber anggaran</td></tr>
    <tr><td>3</td><td>Purchase Requisition</td><td>Pengajuan kebutuhan barang/jasa oleh unit kerja</td></tr>
    <tr><td>4</td><td>Approval Management</td><td>Persetujuan berjenjang sesuai modul &amp; nilai</td></tr>
    <tr><td>5</td><td>Vendor Management</td><td>Verifikasi vendor, daftar vendor layak (AVL), blacklist</td></tr>
    <tr><td>6</td><td>Vendor Portal</td><td>Gerbang vendor: penawaran, dokumen, tagihan</td></tr>
    <tr><td>7</td><td>E-Sourcing / RFQ</td><td>Permintaan penawaran ke vendor terpilih</td></tr>
    <tr><td>8</td><td>E-Tendering</td><td>Pelelangan terbuka/terbatas dengan penawaran tersegel</td></tr>
    <tr><td>9</td><td>Bid Evaluation</td><td>Kriteria, skor, peringkat, rekomendasi pemenang</td></tr>
    <tr><td>10</td><td>Purchase Order</td><td>Penerbitan PO hasil konversi pengadaan</td></tr>
    <tr><td>11</td><td>Contract</td><td>Kontrak, termin pembayaran, addendum, progres</td></tr>
    <tr><td>12</td><td>Penerimaan (BAST)</td><td>Verifikasi serah terima barang/jasa</td></tr>
    <tr><td>13</td><td>Invoice</td><td>Verifikasi tagihan 3-way matching &amp; pembayaran</td></tr>
    <tr><td>14</td><td>Vendor Performance</td><td>Skorcard kinerja vendor &amp; peringkat</td></tr>
    <tr><td>15</td><td>Reporting</td><td>Laporan ringkasan, anggaran, efisiensi + ekspor CSV/PDF</td></tr>
    <tr><td>16</td><td>System Administration</td><td>Pengaturan, peran, template, jejak audit, cadangan data</td></tr>
</table>

<h2>1.3 Istilah yang Sering Dipakai</h2>
<table>
    <tr><th style="width:24%">Istilah</th><th>Arti</th></tr>
    <tr><td>RFQ</td><td><em>Request for Quotation</em> &mdash; permintaan penawaran harga ke sejumlah vendor</td></tr>
    <tr><td>Tender</td><td>Pelelangan; penawaran vendor bersifat <strong>tersegel</strong> sampai waktu pembukaan</td></tr>
    <tr><td>Aanwijzing</td><td>Penjelasan teknis/rapat pra-penawaran kepada peserta tender</td></tr>
    <tr><td>PR</td><td><em>Purchase Requisition</em> &mdash; permintaan pembelian dari unit kerja</td></tr>
    <tr><td>PO</td><td><em>Purchase Order</em> &mdash; surat perintah pembelian resmi ke vendor</td></tr>
    <tr><td>BAST</td><td>Berita Acara Serah Terima &mdash; bukti penerimaan barang/jasa</td></tr>
    <tr><td>3-Way Matching</td><td>Pencocokan tagihan terhadap PO, penerimaan (BAST), dan harga</td></tr>
    <tr><td>AVL</td><td><em>Approved Vendor List</em> &mdash; daftar vendor yang sudah lolos verifikasi</td></tr>
    <tr><td>Addendum</td><td>Perubahan/penambahan klausul kontrak setelah ditandatangani</td></tr>
    <tr><td>Milestone/Termin</td><td>Tahapan pembayaran kontrak (mis.40% di muka, 60% setelah serah terima)</td></tr>
</table>

<h2>1.4 Kebutuhan Sistem</h2>
<ul>
    <li>Peramban: Google Chrome, Microsoft Edge, atau Mozilla Firefox versi terbaru.</li>
    <li>Koneksi internet stabil (halaman daftar memuat data dari server).</li>
    <li>Untuk mengunduh hasil ekspor (CSV/PDF), izinkan pop-up pada peramban.</li>
</ul>

<!-- ============================== BAB 2 ============================== -->
<h1 class="bab">Bab 2 &mdash; Memulai: Login, Akun, dan Notifikasi</h1>

<h2>2.1 Login</h2>
<ol>
    <li>Buka alamat aplikasi di peramban. Anda akan tampil di halaman <strong>Masuk ke Akun Anda</strong>.</li>
    <li>Masukkan <strong>Email</strong> dan <strong>Password</strong> yang diberikan administrator.</li>
    <li>Klik tombol <strong>Masuk</strong>.</li>
    <li>Anda akan diarahkan ke <strong>Dashboard</strong> (karyawan) atau <strong>Vendor Portal</strong> (vendor).</li>
</ol>
@include('pdf.shot', ['f' => '01-login', 'k' => 'Gambar 2.1 — Halaman login aplikasi'])
<div class="tip"><strong>Tips:</strong> Status login tersimpan di peramban. Jangan centang "ingat saya" di komputer
bersama. Selalu klik <strong>Keluar</strong> saat selesai bekerja.</div>

<h2>2.2 Registrasi Vendor Baru</h2>
<ol>
    <li>Di halaman login, klik tautan <strong>Daftar Vendor</strong>.</li>
    <li>Isi data perusahaan: nama, email, telepon, NPWP, klasifikasi (Kecil/Menengah/Besar), bidang usaha, alamat, dan nama PIC.</li>
    <li>Tentukan password (minimal 8 karakter) lalu klik <strong>Daftar Sekarang</strong>.</li>
    <li>Akun langsung dapat dipakai masuk, tetapi status vendor masih <strong>Menunggu Verifikasi</strong>.
        Vendor baru baru bisa mengikuti pengadaan setelah administrator memverifikasi dokumen legalitasnya (Bab 7).</li>
</ol>
@include('pdf.shot', ['f' => '02-register', 'k' => 'Gambar 2.2 — Formulir registrasi vendor baru'])

<h2>2.3 Notifikasi</h2>
<p>Setiap perubahan status yang menyangkut Anda (ada PR menunggu persetujuan, invoice jatuh tempo, vendor
diverifikasi, dsb.) memunculkan notifikasi. Cara melihat:</p>
<ol>
    <li>Klik ikon <strong>lonceng</strong> di pojok kanan atas. Angka merah menandai jumlah notifikasi yang belum dibaca.</li>
    <li>Klik satu notifikasi untuk membukanya &mdash; Anda akan langsung diarahkan ke halaman terkait.</li>
    <li>Klik <strong>Tandai semua</strong> untuk menandai seluruh notifikasi sudah dibaca.</li>
    <li>Daftar lengkap ada di menu <strong>Notifikasi</strong> (ikon lonceng di sidebar), dengan tab Semua dan Belum Dibaca.</li>
</ol>
@include('pdf.shot', ['f' => '19-notifications', 'k' => 'Gambar 2.3 — Halaman Notifikasi dengan tab Semua / Belum Dibaca'])
<p>Lonceng di sidebar juga menampilkan angka notifikasi belum dibaca dan menyegarkan diri otomatis setiap menit.</p>

<!-- ============================== BAB 3 ============================== -->
<h1 class="bab">Bab 3 &mdash; Dashboard</h1>
<p>Dashboard adalah halaman pertama setelah login. Fungsinya: memberi gambaran kondisi pengadaan dalam sekali lihat.</p>
@include('pdf.shot', ['f' => '03-dashboard', 'k' => 'Gambar 3.1 — Dashboard utama: kartu statistik pengadaan tahun berjalan'])

<h2>3.1 Kartu Statistik (baris atas)</h2>
<table>
    <tr><th style="width:32%">Kartu</th><th>Arti</th></tr>
    <tr><td>Total Anggaran Rencana</td><td>Jumlah seluruh rencana pengadaan tahun berjalan, beserta persentase realisasi</td></tr>
    <tr><td>Menunggu Approval</td><td>Jumlah dokumen yang menjadi tanggung jawab Anda untuk disetujui (klik untuk ke Bab 6)</td></tr>
    <tr><td>Tender Aktif</td><td>Tender yang sedang berjalan, disertai jumlah RFQ berjalan</td></tr>
    <tr><td>Nilai PO Terbit</td><td>Total nilai purchase order terbit tahun ini</td></tr>
    <tr><td>Invoice Menunggu</td><td>Invoice yang belum dibayar, termasuk yang sudah jatuh tempo</td></tr>
    <tr><td>Vendor Terdaftar</td><td>Jumlah vendor, dengan rincian disetujui &amp; blacklist</td></tr>
    <tr><td>Kontrak Aktif</td><td>Kontrak berjalan, termasuk yang jatuh tempo dalam 30 hari</td></tr>
    <tr><td>Skor Vendor Rata-rata</td><td>Rata-rata kinerja vendor (lihat Bab 16)</td></tr>
</table>

<h2>3.2 Grafik Nilai PR &amp; PO per Bulan</h2>
<p> Batang biru = nilai Purchase Order, batang kuning = nilai PR, sepanjang Januari&ndash;Desember tahun yang dipilih.
Ganti tahun menggunakan dropdown di kanan atas halaman.</p>

<h2>3.3 Panel Lainnya</h2>
<ul>
    <li><strong>Aktivitas Terakhir</strong> &mdash;10 tindakan terakhir oleh pengguna sistem (siapa, apa, kapan).</li>
    <li><strong>Status Dokumen Pengadaan</strong> &mdash; jumlah dokumen per status untuk PR, RFQ, tender, PO, invoice, dan kontrak.</li>
    <li><strong>Vendor Teratas</strong> &mdash;5 vendor dengan skor tertinggi.</li>
    <li><strong>Kontrak Jatuh Tempo (30 hari)</strong> &mdash; daftar kontrak yang segera berakhir, agar bisa dipersiapkan perpanjangan.</li>
    <li><strong>Rencana Pengadaan Terbesar</strong> &mdash;5 rencana dengan nilai terbesar, lengkap dengan bar realisasi anggaran.</li>
</ul>

<!-- ============================== BAB 4 ============================== -->
<h1 class="bab">Bab 4 &mdash; Procurement Planning (Perencanaan Pengadaan)</h1>
<p>Modul ini dipakai <strong>Bagian Pengadaan</strong> untuk menyusun rencana pengadaan tahunan: apa yang akan dibeli,
kapan, berapa nilainya, dari anggaran mana, dan dengan metode apa (RFQ / tender / langsung).</p>

<h2>4.1 Melihat Daftar Rencana</h2>
<ol>
    <li>Buka menu <strong>Procurement Planning</strong>.</li>
    <li>Gunakan filter <strong>Tahun</strong> dan <strong>Status</strong> di atas tabel, lalu klik <strong>Terapkan</strong>.</li>
    <li>Klik salah satu baris untuk melihat/mengubah rinciannya.</li>
</ol>
@include('pdf.shot', ['f' => '04-planning', 'k' => 'Gambar 4.1 — Daftar rencana pengadaan dengan filter tahun & status'])

<h2>4.2 Menambah Rencana</h2>
<ol>
    <li>Klik tombol <strong>+ Rencana Baru</strong> (atau tombol tambah di pojok kanan tabel).</li>
    <li>Isi form:
        <ul>
            <li><strong>Kode</strong> &mdash; otomatis terisi (mis. PLAN-2026-005), boleh disesuaikan.</li>
            <li><strong>Judul</strong> &mdash; nama paket pengadaan.</li>
            <li><strong>Divisi</strong> &mdash; unit kerja pemohon.</li>
            <li><strong>Sumber Anggaran</strong> &mdash; dipilih dari master data anggaran.</li>
            <li><strong>Kategori</strong> &mdash; kategori barang/jasa.</li>
            <li><strong>Nilai Estimasi</strong> &mdash; perkiraan biaya; <strong>Realisasi</strong> diisi bertahap.</li>
            <li><strong>Jadwal</strong> &mdash; tanggal mulai &amp; selesai pelaksanaan.</li>
            <li><strong>Metode Pengadaan</strong> &mdash; RFQ, Tender, atau Langsung (Direct).</li>
        </ul>
    </li>
    <li>Klik <strong>Simpan</strong>.</li>
</ol>
@include('pdf.shot', ['f' => '21-form-rencana', 'k' => 'Gambar 4.2 — Formulir tambah rencana pengadaan'])

<h2>4.3 Monitoring Realisasi</h2>
<ol>
    <li>Klik tombol <strong>Monitoring</strong> di atas daftar.</li>
    <li>Tampil ringkasan: total anggaran rencana, total realisasi, persentase pemakaian, serta daftar rencana
        dengan bar progres per paket.</li>
    <li>Perbarui kolom <strong>Realisasi</strong> pada tiap rencana seiring berjalannya pengadaan
        (bisa juga otomatis saat PO terbit).</li>
</ol>
<div class="catatan"><strong>Catatan:</strong> Rencana pengadaan yang baik menjadi dasar angka pada Dashboard dan
laporan efisiensi (Bab 17). Isi nilai estimasi seakurat mungkin.</div>

<!-- ============================== BAB 5 ============================== -->
<h1 class="bab">Bab 5 &mdash; Purchase Requisition (Permintaan Pembelian)</h1>
<p>PR diajukan oleh <strong>unit kerja</strong> (requester) saat membutuhkan barang/jasa. Setelah disetujui, PR
dapat dikonversi menjadi RFQ, tender, atau PO.</p>

<h2>5.1 Mengajukan PR Baru</h2>
<ol>
    <li>Buka menu <strong>Purchase Requisition</strong>, klik <strong>+ Tambah PR</strong>.</li>
    <li>Isi <strong>Judul</strong> kebutuhan, pilih <strong>Divisi</strong>, tentukan <strong>Prioritas</strong>
        (Mendesak / Tinggi / Normal / Rendah) dan <strong>Tanggal Dibutuhkan</strong>.</li>
    <li>Tambahkan rincian item pada bagian <strong>Rincian Item</strong>:
        klik <strong>+ Tambah Item</strong> untuk tiap barang, isi nama, spesifikasi, jumlah, satuan, dan harga satuan.
        Subtotal per item dan total keseluruhan terhitung otomatis.</li>
    <li>Isi <strong>Catatan</strong> bila ada keterangan tambahan (opsional).</li>
    <li>Klik <strong>Simpan</strong>. PR tersimpan sebagai <strong>Draft</strong> dan belum memerlukan persetujuan.</li>
</ol>
@include('pdf.shot', ['f' => '05-requisitions', 'k' => 'Gambar 5.1 — Daftar Purchase Requisition beserta filter status'])
@include('pdf.shot', ['f' => '20-form-pr', 'k' => 'Gambar 5.2 — Formulir Tambah PR: judul, divisi, prioritas & rincian item'])

<h2>5.2 Melampirkan Dokumen</h2>
<ol>
    <li>Pada baris PR di daftar, klik tombol <strong>Dokumen</strong>.</li>
    <li>Pilih berkas (gambar, PDF, penawaran vendor, spesifikasi teknis &mdash; maksimal 5 MB per berkas).</li>
    <li>Klik <strong>Upload</strong>. Dokumen tampil pada daftar lampiran PR dan ikut dalam proses persetujuan.</li>
</ol>

<h2>5.3 Mengajukan ke Persetujuan</h2>
<ol>
    <li>Pastikan PR sudah berisi minimal satu item.</li>
    <li>Klik tombol <strong>Ajukan</strong> pada baris PR (atau tombol Ajukan di dalam modal detail).</li>
    <li>Status berubah menjadi <strong>Menunggu Approval</strong> dan approver level pertama menerima notifikasi.</li>
    <li>Setelah seluruh level disetujui, status menjadi <strong>Disetujui</strong> dan PR siap dikonversi ke tahap pengadaan.</li>
</ol>
<div class="tip"><strong>Tips:</strong> Klik baris PR untuk melihat rincian item, lampiran, dan jejak persetujuannya
sebelum mengajukan. PR dengan prioritas <em>Mendesak</em> tetap melewati alur approval yang sama.</div>

<h2>5.4 Status PR</h2>
<table>
    <tr><th style="width:22%">Status</th><th>Arti / tindakan lanjutan</th></tr>
    <tr><td>Draft</td><td>Belum diajukan; masih bisa diedit</td></tr>
    <tr><td>Menunggu Approval</td><td>Sedang dalam proses persetujuan berjenjang</td></tr>
    <tr><td>Disetujui</td><td>Siap dijadikan dasar RFQ / tender / PO</td></tr>
    <tr><td>Ditolak</td><td>Dikembalikan ke pemohon &mdash; perbaiki lalu ajukan ulang</td></tr>
    <tr><td>Revisi</td><td>Diminta perbaikan oleh approver</td></tr>
    <tr><td>Sudah Konversi</td><td>Sudah menjadi RFQ/tender/PO &mdash; tidak bisa dikonversi dua kali</td></tr>
</table>

<!-- ============================== BAB 6 ============================== -->
<h1 class="bab">Bab 6 &mdash; Approval Management (Persetujuan)</h1>
<p>Modul ini menampilkan dokumen yang menunggu keputusan Anda, serta konfigurasi alur persetujuan.</p>

<h2>6.1 Menyetujui / Menolak Dokumen</h2>
<ol>
    <li>Buka menu <strong>Approval</strong>.</li>
    <li>Tab <strong>Menunggu Saya</strong> menampilkan dokumen yang menjadi giliran Anda; tab <strong>Semua</strong>
        menampilkan seluruh proses persetujuan (termasuk yang sudah selesai).</li>
    <li>Perhatikan kolom: objek persetujuan, nilai, status, level saat ini (mis. 1 / 3), approver aktif, pemohon, dan tanggal.</li>
    <li>Klik <strong>Setujui</strong> atau <strong>Tolak</strong> pada baris yang diinginkan.</li>    <li>Isi catatan (wajib untuk penolakan disarankan), lalu konfirmasi.</li>
    <li>Hasilnya:
        <ul>
            <li><strong>Setujui</strong> &mdash; bila masih ada level berikutnya, dokumen diteruskan ke approver
                berikutnya; bila level terakhir, dokumen menjadi <strong>Disetujui</strong> dan status dokumen
                sumber (PR/PO/invoice) ikut berubah otomatis.</li>
            <li><strong>Tolak</strong> &mdash; dokumen menjadi <strong>Ditolak</strong> dan dikembalikan ke pemohon.</li>
        </ul>
    </li>
</ol>
@include('pdf.shot', ['f' => '06-approvals', 'k' => 'Gambar 6.1 — Halaman Approval: daftar "Menunggu Saya" & workflow persetujuan'])
<div class="peringatan"><strong>Penting:</strong> Keputusan bersifat final dan tercatat lengkap di jejak audit
(siapa, kapan, catatan apa). Pastikan Anda membaca lampiran dokumen sebelum memutuskan.</div>

<h2>6.2 Melihat Jejak Persetujuan</h2>
<p>Setiap keputusan tampil sebagai riwayat aksi pada detail dokumen: level, tindakan (setujui/tolak/revise),
pelaku, catatan, dan waktu. Pemohon juga menerima notifikasi untuk tiap perubahan.</p>

<h2>6.3 Workflow Persetujuan (Konfigurasi &mdash; Administrator)</h2>
<p>Bagian bawah halaman Approval berisi dua tab konfigurasi:</p>
<ol>
    <li>Tab <strong>Workflow Persetujuan</strong> &mdash; klik <strong>+ Tambah Workflow</strong> untuk membuat alur baru:
        <ul>
            <li><strong>Nama</strong> &mdash; mis. "PO Besar (&ge; Rp 100 Juta)".</li>
            <li><strong>Modul</strong> &mdash; PR, PO, INVOICE, CONTRACT, dst.</li>
            <li><strong>Nilai Minimum &amp; Maksimum</strong> &mdash; rentang nominal yang dijangkau workflow ini
                (workflow dipilih otomatis sesuai nilai dokumen).</li>
            <li><strong>Level</strong> &mdash; daftar berjenjang: tiap level punya nama, peran/user yang berwenang,
                boleh menambah level (mis.1. Manajer Pengadaan &rarr; 2. Manajemen).</li>
        </ul>
        Workflow dengan rentang nominal yang cocok akan dipakai otomatis saat ada dokumen baru diajukan.
    </li>
    <li>Tab <strong>Delegasi</strong> &mdash; untuk mendelegasikan kewenangan approve saat cuti/dinas:
        isi pihak yang mendelegasikan, penerima, rentang tanggal, dan status aktif. Selama periode aktif,
        penerima otomatis masuk dalam daftar approver yang berwenang.</li>
</ol>
<div class="catatan"><strong>Catatan:</strong> Ubah dan hapus workflow dengan tombol <strong>Ubah</strong> /
<strong>Hapus</strong> di baris tabel. Workflow yang sedang dipakai dokumen aktif sebaiknya tidak dihapus.</div>

<!-- ============================== BAB 7 ============================== -->
<h1 class="bab">Bab 7 &mdash; Vendor Management (Kelola Vendor)</h1>
<p>Modul ini dipakai <strong>Bagian Pengadaan</strong> dan <strong>Administrator</strong> untuk menerima,
memverifikasi, dan memantau vendor. Hanya vendor yang lolos verifikasi (masuk AVL) yang boleh mengikuti
pengadaan.</p>

<h2>7.1 Menambah Vendor Manual</h2>
<ol>
    <li>Buka menu <strong>Vendor Management</strong>, klik <strong>+ Tambah Vendor</strong>.</li>
    <li>Isi data perusahaan (nama, NPWP, kontak, PIC, klasifikasi, bidang usaha, alamat).</li>
    <li>Simpan. Vendor tersimpan dengan status <strong>Menunggu Verifikasi</strong>.</li>
</ol>
@include('pdf.shot', ['f' => '07-vendors', 'k' => 'Gambar 7.1 — Daftar Vendor Management: status, skor, dan aksi verifikasi'])

<h2>7.2 Memverifikasi Vendor</h2>
<ol>
    <li>Klik baris vendor untuk membuka detail, termasuk lampiran legalitas (NIB, NPWP, SIUP, akta).</li>
    <li>Periksa kelengkapan dokumen. Tandai centang bila dokumen sudah sesuai.</li>
    <li>Klik <strong>Verifikasi</strong> untuk menerima vendor ke AVL, atau <strong>Tolak</strong> dengan alasan.</li>
    <li>Vendor yang diverifikasi langsung menerima notifikasi dan statusnya berubah menjadi
        <strong>Terverifikasi</strong>.</li>
</ol>

<h2>7.3 Blacklist Vendor</h2>
<ol>
    <li>Pada detail vendor, klik <strong>Blacklist</strong>.</li>
    <li>Isi alasan (dokumen tidak sah, pelanggaran kontrak, dll.).</li>
    <li>Vendor yang di-blacklist otomatis tidak bisa mengikuti pengadaan baru sampai dicabut blacklistnya.</li>
</ol>
<div class="peringatan"><strong>Penting:</strong> Seluruh perubahan status vendor tercatat di jejak audit
(Bab 19) beserta pelaku dan alasannya.</div>

<h2>7.4 Menyaring &amp; Mengekspor</h2>
<ul>
    <li>Filter berdasarkan status, klasifikasi, atau kata kunci nama/NPWP.</li>
    <li>Tombol <strong>Ekspor CSV</strong> mengunduh daftar vendor yang sedang tampil; tombol
        <strong>Ekspor PDF</strong> mengunduh versi cetak.</li>
</ul>

<!-- ============================== BAB 8 ============================== -->
<h1 class="bab">Bab 8 &mdash; Vendor Portal (Khusus Vendor)</h1>
<p>Vendor masuk memakai akunnya sendiri. Setelah login, vendor langsung tampil di halaman
<strong>Peluang Pengadaan</strong> dengan menu: Peluang, RFQ, Tender, PO, Kontrak, Invoice, Profil.</p>

<h2>8.1 Peluang Pengadaan</h2>
<ol>
    <li>Daftar RFQ &amp; tender yang boleh diikuti vendor. Badge menunjukkan status keterlibatan:</li>
    <table>
        <tr><th style="width:30%">Badge</th><th>Arti</th></tr>
        <tr><td>Diundang</td><td>Vendor dipilih sebagai penerima undangan RFQ/tender</td></tr>
        <tr><td>Terdaftar</td><td>Vendor sudah mendaftar/mengirim penawaran</td></tr>
        <tr><td>— (tanpa badge)</td><td>Belum terlibat; tombol <strong>Ambil / Daftar</strong> tersedia</td></tr>
    </table>
    <li>Klik judul pengadaan untuk membuka halaman detail: ringkasan, jadwal, syarat kualifikasi,
        dan dokumen lampiran (dapat diunduh).</li>
</ol>
@include('pdf.shot', ['f' => '27-portal-opportunities', 'k' => 'Gambar 8.1 — Peluang Pengadaan di portal vendor: RFQ & tender terbuka'])

<h2>8.2 Mengirim Penawaran RFQ</h2>
<ol>
    <li>Buka detail RFQ, klik <strong>Kirim Penawaran</strong>.</li>
    <li>Isi nilai penawaran per item atau total, catatan teknis, dan lampiran penawaran bila diminta.</li>
    <li>Klik <strong>Simpan Penawaran</strong>. Penawaran bisa diperbaiki selama belum mencapai batas waktu.</li>
    <li>Setelah batas waktu, penawaran terkunci dan menunggu evaluasi.</li>
</ol>
@include('pdf.shot', ['f' => '28-portal-detail-rfq', 'k' => 'Gambar 8.2 — Detail RFQ untuk vendor: status undangan & batas waktu penawaran'])

<h2>8.3 Mendaftar Tender</h2>
<ol>
    <li>Buka detail tender, klik <strong>Daftar Peserta</strong> dan unggah dokumen kualifikasi
        (NIB, NPWP, SIUP, akta, sertifikat &mdash; sesuai syarat tender).</li>
    <li>Setelah terdaftar, kirim <strong>penawaran harga tersegel</strong> sebelum batas waktu pembukaan.</li>
    <li>Penawaran tersegel tidak bisa diubah setelah dikirim. Harga baru dibuka saat pembukaan penawaran
        oleh panitia.</li>
    <li>Pantau pengumuman hasil di halaman tender &mdash; pemenang, nilai penawaran, dan catatan pengadaan.</li>
</ol>
@include('pdf.shot', ['f' => '29-portal-detail-tender', 'k' => 'Gambar 8.3 — Detail tender untuk peserta: jadwal & status penawaran'])
<div class="catatan"><strong>Catatan:</strong> Jadwal tender (pra-penawaran, batas kirim, aanwijzing,
pembukaan, hasil) tampil pada detail tender. Datangi rapat aanwijzing bila diundang.</div>

<h2>8.4 PO, Kontrak &amp; Invoice Vendor</h2>
<table>
    <tr><th style="width:24%">Menu</th><th>Yang bisa dilakukan vendor</th></tr>
    <tr><td>PO</td><td>Melihat daftar PO dari panitia, mengunduh/mencetak PO, lalu <strong>Acknowledge</strong>
        (terima) atau meminta revisi PO.</td></tr>
    <tr><td>Kontrak</td><td>Melihat kontrak aktif beserta termin pembayaran dan progres milestone;
        mengunduh dokumen kontrak.</td></tr>
    <tr><td>Invoice</td><td><strong>Mengajukan invoice baru</strong>: isi nomor invoice, pilih PO/kontrak,
        tanggal, rincian tagihan &amp; pajak, lampirkan dokumen. Melihat status verifikasi
        (dicek, cocok, disetujui, dibayar, ditolak).</td></tr>
    <tr><td>Profil</td><td>Memperbarui data perusahaan, kontak, PIC, dan mengunggah ulang dokumen legalitas;
        melihat skor kinerja &amp; klasifikasi vendor.</td></tr>
</table>
@include('pdf.shot', ['f' => '30-portal-po', 'k' => 'Gambar 8.4 — Daftar PO vendor di portal'])
@include('pdf.shot', ['f' => '31-portal-invoices', 'k' => 'Gambar 8.5 — Daftar invoice vendor & tombol pengajuan tagihan'])
@include('pdf.shot', ['f' => '32-portal-profile', 'k' => 'Gambar 8.6 — Profil & Legalitas Vendor: skor kinerja dan data perusahaan'])

<h2>8.5 Tips untuk Vendor</h2>
<ul>
    <li>Unggah dokumen legalitas yang masih berlaku agar verifikasi cepat disetujui.</li>
    <li>Pantau halaman <strong>Peluang</strong> secara rutin &mdash; peluang baru juga masuk notifikasi.</li>
    <li>Invoice akan tertahan bila data PO/BAST tidak cocok; periksa kembali nomor PO dan jumlah tagihan.</li>
</ul>

<!-- ============================== BAB 9 ============================== -->
<h1 class="bab">Bab 9 &mdash; E-Sourcing / RFQ (Permintaan Penawaran)</h1>
<p>RFQ dipakai untuk pengadaan dengan nilai di bawah ambang tender: undang beberapa vendor untuk
mengirim penawaran, lalu bandingkan dan tetapkan pemenang.</p>

<h2>9.1 Membuat RFQ</h2>
<ol>
    <li>Buka menu <strong>RFQ</strong>, klik <strong>+ RFQ Baru</strong>.</li>
    <li>Isi nomor (otomatis), judul pengadaan, divisi, kategori, dan tanggal batas penawaran.</li>
    <li>Tambahkan <strong>item yang diminta</strong> (nama, spesifikasi, jumlah, satuan) &mdash; vendor akan
        mengisi harga per item ini.</li>
    <li>Undang vendor: pilih dari AVL. Vendor terpilih menerima notifikasi dan melihat RFQ di portalnya.</li>
    <li>Simpan lalu klik <strong>Buka / Publish</strong> agar vendor bisa mengirim penawaran.</li>
</ol>
@include('pdf.shot', ['f' => '08-rfqs', 'k' => 'Gambar 9.1 — Daftar E-Sourcing / RFQ'])
@include('pdf.shot', ['f' => '22-form-rfq', 'k' => 'Gambar 9.2 — Formulir RFQ Baru: judul, anggaran, metode seleksi & batas penawaran'])

<h2>9.2 Melihat &amp; Membuka Penawaran</h2>
<ol>
    <li>Pada daftar RFQ, klik <strong>Penawaran</strong> untuk melihat daftar vendor yang mengirim beserta
        nilai penawaran dan waktu kirim.</li>
    <li>Setelah batas waktu, klik <strong>Buka Penawaran</strong> untuk mengunci dan menampilkan seluruh
        penawaran kepada panitia.</li>
    <li>Penawaran dapat diekspor untuk dibandingkan offline (CSV/PDF).</li>
</ol>
@include('pdf.shot', ['f' => '25-detail-rfq', 'k' => 'Gambar 9.3 — Detail RFQ: rincian kebutuhan, vendor diundang & penetapan pemenang'])

<h2>9.3 Menetapkan Pemenang</h2>
<ol>
    <li>Klik <strong>Tetapkan Pemenang</strong>, pilih vendor dari daftar penawaran.</li>
    <li>Isi catatan pemilihan, lalu konfirmasi. Status RFQ menjadi <strong>Selesai</strong>,
        pemenang menerima notifikasi.</li>
    <li>Langkah lanjutan: buat PO (Bab 12) atau kontrak (Bab 13) untuk pemenang.</li>
</ol>
<div class="tip"><strong>Tips:</strong> Untuk pengadaan besar yang memerlukan penilaian teknis + harga,
gunakan <strong>E-Tendering</strong> (Bab 10) dan <strong>Bid Evaluation</strong> (Bab 11).</div>

<h2>9.4 Batalkan RFQ</h2>
<p>RFQ yang belum ditutup dapat dibatalkan dengan tombol <strong>Batalkan</strong> dan alasan.
Seluruh peserta menerima notifikasi pembatalan.</p>

<!-- ============================== BAB 10 ============================== -->
<h1 class="bab">Bab 10 &mdash; E-Tendering (Pelelangan)</h1>
<p>Tender dipakai untuk pengadaan bernilai besar. Penawaran vendor bersifat <strong>tersegel</strong>
sampai waktu pembukaan, sehingga tidak ada pihak yang bisa melihat penawaran peserta lain.</p>

<h2>10.1 Membuat Dokumen Tender</h2>
<ol>
    <li>Buka menu <strong>Tender</strong>, klik <strong>+ Tender Baru</strong>.</li>
    <li>Isi nomor (otomatis), judul, divisi, kategori, nilai pagu (HPS), dan metode
        (Terbuka / Terbatas / Penunjukan Langsung).</li>
    <li>Tentukan <strong>jadwal</strong>: pra-penawaran, batas kirim penawaran, tanggal aanwijzing,
        pembukaan penawaran, dan pengumuman hasil.</li>
    <li>Tambahkan item kebutuhan, kelengkapan dokumen kualifikasi, dan lampiran spesifikasi.</li>
    <li>Simpan lalu klik <strong>Publish</strong>. Vendor di AVL bisa mendaftar (metode terbuka) atau
        terima undangan (terbatas).</li>
</ol>
@include('pdf.shot', ['f' => '09-tenders', 'k' => 'Gambar 10.1 — Daftar E-Tendering dengan status pengumpulan penawaran'])
@include('pdf.shot', ['f' => '23-form-tender', 'k' => 'Gambar 10.2 — Formulir Tender Baru: jenis tender, anggaran & jadwal'])

<h2>10.2 Aanwijzing (Rapat Penjelasan)</h2>
<ol>
    <li>Klik tab <strong>Aanwijzing</strong> pada detail tender.</li>
    <li>Isi tanggal, tempat, dan daftar hadir peserta, lalu catat hasil rapat (pertanyaan &amp; jawaban)
        yang mengikat seluruh peserta.</li>
</ol>

<h2>10.3 Membuka Penawaran Tersegel</h2>
<ol>
    <li>Setelah batas kirim, tab <strong>Penawaran</strong> menampilkan peserta dan status "tersegel".</li>
    <li>Klik <strong>Buka Penawaran</strong> pada waktu pembukaan. Seluruh harga peserta terungkap beserta
        waktu kirim &mdash; penawaran tidak bisa diubah lagi.</li>
    <li>Buka hasil untuk papan pembanding: peserta, harga, kelengkapan dokumen.</li>
</ol>
<div class="peringatan"><strong>Penting:</strong> Penawaran hanya bisa dibuka oleh panitia setelah batas
waktu. Buka sebelum waktu pembukaan akan ditolak sistem.</div>

<h2>10.4 Hasil &amp; Pembatalan</h2>
<ul>
    <li>Tab <strong>Hasil</strong> berisi pemenang, nilai penawaran, dan catatan pengadaan; pengumuman
        otomatis terkirim ke seluruh peserta.</li>
    <li>Tender yang gagal (peserta kurang, dsb.) dibatalkan lewat tombol <strong>Batalkan</strong> dengan alasan.</li>
    <li>Untuk penilaian terstruktur (kriteria &amp; skor), lanjut ke Bab 11.</li>
</ul>

<!-- ============================== BAB 11 ============================== -->
<h1 class="bab">Bab 11 &mdash; Bid Evaluation (Evaluasi Penawaran)</h1>
<p>Evaluasi dipakai untuk menilai penawaran tender/RFQ secara berbobot: teknis dan harga, lalu
menghasilkan peringkat dan rekomendasi pemenang.</p>

<h2>11.1 Menyiapkan Kriteria</h2>
<ol>
    <li>Buka menu <strong>Bid Evaluation</strong>, klik <strong>+ Evaluasi Baru</strong>.</li>
    <li>Pilih objek (tender/RFQ) dan tentukan <strong>peserta</strong> yang akan dinilai.</li>
    <li>Masukkan kriteria penilaian beserta bobot, misal:
        <ul>
            <li>Kualifikasi perusahaan &mdash; 20%</li>
            <li>Pengalaman &amp; sertifikat &mdash; 20%</li>
            <li>Teknis/metode kerja &mdash; 20%</li>
            <li>Harga &mdash; 40%</li>
        </ul>
    </li>
    <li>Simpan kriteria.</li>
</ol>
@include('pdf.shot', ['f' => '10-evaluations', 'k' => 'Gambar 11.1 — Daftar evaluasi penawaran beserta status & tanggal selesai'])

<h2>11.2 Memasukkan Penilaian</h2>
<ol>
    <li>Buka tab <strong>Penilaian</strong>. Untuk tiap peserta &times; kriteria, isi skor (0&ndash;100).</li>
    <li>Nilai harga terhitung otomatis relatif terhadap harga terendah (makin murah makin tinggi skornya).</li>
    <li>Total skor &mdash; bobot terhitung otomatis; peserta diurutkan berdasarkan total.</li>
</ol>

<h2>11.3 Peringkat, Rekomendasi &amp; Penetapan</h2>
<ol>
    <li>Tab <strong>Peringkat</strong> menampilkan urutan peserta: total skor teknis, skor harga, skor akhir.</li>
    <li>Isi catatan teknis bila diperlukan, lalu klik <strong>Tetapkan Pemenang</strong> pada peserta terbaik
        (atau peserta pilihan panitia dengan alasan).</li>
    <li>Hasil evaluasi tersimpan beserta nama evaluator dan waktu &mdash; menjadi dasar dokumen pengadaan.</li>
</ol>
<div class="catatan"><strong>Catatan:</strong> Harga penawaran wajib mengikuti nilai pagu (HPS). Penawaran
di atas pagu dapat ditolak sebelum penilaian.</div>

<!-- ============================== BAB 12 ============================== -->
<h1 class="bab">Bab 12 &mdash; Purchase Order (Surat Perintah Kerja)</h1>
<p>PO diterbitkan untuk menindaklanjuti pengadaan yang sudah selesai dipilih pemenangnya.</p>

<h2>12.1 Membuat PO</h2>
<ol>
    <li>Buka menu <strong>Purchase Order</strong>, klik <strong>+ PO Baru</strong>.</li>
    <li>Isi vendor, referensi dokumen asal (PR / hasil pengadaan), tanggal, dan alamat pengiriman.</li>
    <li>Tambahkan item: nama, jumlah, harga satuan, diskon, pajak. Subtotal &amp; total terhitung otomatis.</li>
    <li>Isi syarat pembayaran dan catatan, lalu <strong>Simpan</strong> (status Draft).</li>
</ol>
@include('pdf.shot', ['f' => '11-purchase-orders', 'k' => 'Gambar 12.1 — Daftar Purchase Order: konversi, approval, dan status kirim'])
@include('pdf.shot', ['f' => '24-form-po', 'k' => 'Gambar 12.2 — Formulir Purchase Order Baru'])

<h2>12.2 Menyetujui &amp; Mengirim PO</h2>
<ol>
    <li>Klik <strong>Ajukan Approval</strong> — PO masuk alur persetujuan (workflow PO sesuai nilai; Bab 6).</li>
    <li>Setelah disetujui, klik <strong>Kirim</strong> / <strong>Terbitkan</strong> — PO berstatus
        <strong>Terbit</strong> dan otomatis tampil di portal vendor.</li>
    <li>Vendor meng-acknowledge (terima) atau meminta revisi; perubahan tercatat di riwayat.</li>
</ol>

<h2>12.3 Konversi PR / Hasil Pengadaan ke PO</h2>
<ol>
    <li>Pada daftar PR yang statusnya <strong>Disetujui</strong>, klik <strong>Konversi</strong>, lalu pilih
        menjadi <strong>PO</strong> (atau RFQ/Tender untuk tahap pengadaan).</li>
    <li>Data item &amp; vendor ikut terbawa sehingga tidak perlu diketik ulang; PR berstatus
        <strong>Sudah Konversi</strong>.</li>
</ol>

<h2>12.4 Status PO</h2>
<table>
    <tr><th style="width:28%">Status</th><th>Arti</th></tr>
    <tr><td>Draft</td><td>Belum diajukan / masih diedit</td></tr>
    <tr><td>Menunggu Approval</td><td>Dalam proses persetujuan</td></tr>
    <tr><td>Disetujui</td><td>Lulus approval, siap dikirim</td></tr>
    <tr><td>Terbit</td><td>Sudah dikirim ke vendor</td></tr>
    <tr><td>Diterima Vendor</td><td>Vendor meng-acknowledge</td></tr>
    <tr><td>Sebagian Diterima</td><td>Sebagian item sudah di-BAST</td></tr>
    <tr><td>Sudah Diterima / Selesai</td><td>Seluruh item diterima</td></tr>
    <tr><td>Revisi / Dibatalkan</td><td>Diminta perubahan / dibatalkan</td></tr>
</table>
<div class="tip"><strong>Tips:</strong> Ekspor PO ke <strong>PDF</strong> untuk dicetak/di-stempel, atau
<strong>CSV</strong> untuk arsip pembukuan.</div>

<!-- ============================== BAB 13 ============================== -->
<h1 class="bab">Bab 13 &mdash; Contract Management (Kontrak)</h1>
<p>Modul ini mengelola kontrak kerja sama: termin pembayaran, addendum, dan progres pelaksanaan.</p>

<h2>13.1 Membuat Kontrak</h2>
<ol>
    <li>Buka menu <strong>Contract</strong>, klik <strong>+ Kontrak Baru</strong>.</li>
    <li>Isi nomor kontrak, vendor, judul, nilai kontrak, tanggal mulai &amp; selesai.</li>
    <li>Tambahkan <strong>termin pembayaran</strong> (mis. Termin 1: 40% di muka; Termin 2: 60% setelah
        serah terima), lengkap dengan syarat masing-masing termin.</li>
    <li>Lampirkan dokumen kontrak (PDF) bila ada, lalu <strong>Simpan</strong>.</li>
</ol>
@include('pdf.shot', ['f' => '12-contracts', 'k' => 'Gambar 13.1 — Daftar kontrak & peringatan kontrak jatuh tempo'])

<h2>13.2 Mengajukan Persetujuan &amp; Addendum</h2>
<ol>
    <li>Klik <strong>Ajukan Approval</strong> — kontrak besar melewati alur legal &rarr; manajemen (Bab 6).</li>
    <li>Setelah ditandatangani, perubahan klausul dicatat melalui <strong>Addendum</strong>:
        klik <strong>+ Addendum</strong> pada detail kontrak, isi nomor, isi perubahan, dan tanggal berlaku.</li>
    <li>Addendum juga dapat diajukan persetujuan sebelum berlaku.</li>
</ol>

<h2>13.3 Memantau Progres</h2>
<ol>
    <li>Tab <strong>Milestone</strong> menampilkan tahapan pelaksanaan beserta target tanggal.</li>
    <li>Tandai milestone <strong>Selesai</strong> disertai catatan; progres kontrak terhitung otomatis.</li>
    <li>Kontrak yang mendekati berakhir muncul di dashboard pada panel <strong>Kontrak Jatuh Tempo</strong>.</li>
</ol>

<h2>13.4 Vendor &amp; Kontrak</h2>
<p>Vendor melihat kontraknya (termasuk termin &amp; progres) di menu <strong>Kontrak</strong> pada Vendor
Portal, dan dapat mengunduh dokumen kontrak.</p>

<!-- ============================== BAB 14 ============================== -->
<h1 class="bab">Bab 14 &mdash; Penerimaan Barang &amp; Jasa (BAST)</h1>
<p>Penerimaan dipakai unit kerja/gudang untuk mencatat serah terima dan memverifikasi jumlah &amp; kondisi
barang sebelum vendor menagih.</p>

<h2>14.1 Membuat BAST Baru</h2>
<ol>
    <li>Buka menu <strong>Penerimaan</strong>, klik <strong>+ BAST Baru</strong>.</li>
    <li>Pilih PO yang akan diterima. Item PO tampil sebagai daftar yang diterima.</li>
    <li>Isi <strong>jumlah diterima</strong> per item (boleh kurang dari jumlah PO &rarr; penerimaan
        sebagian), kondisi barang, dan catatan.</li>
    <li>Lampirkan berita acara / foto barang bila perlu.</li>
    <li>Klik <strong>Simpan</strong>. Status BAST menjadi <strong>Menunggu Verifikasi</strong>.</li>
</ol>
@include('pdf.shot', ['f' => '13-receipts', 'k' => 'Gambar 14.1 — Halaman Penerimaan (BAST) dengan daftar serah terima'])

<h2>14.2 Verifikasi &amp; Ketidaksesuaian</h2>
<ol>
    <li>Verifier (atasan/unit kerja) membuka BAST, membandingkan jumlah &amp; kondisi dengan PO.</li>
    <li><strong>Setujui</strong> — BAST disetujui, PO ikut bertambah penerimaannya; vendor bisa menagih.</li>
    <li>Ada selisih? Tandai <strong>Ketidaksesuaian</strong> (quantity / kualitas / kerusakan), isi deskripsi
        dan tindak lanjut (retur, kurang kirim, penggantian). Vendor menerima notifikasi.</li>
</ol>
<div class="catatan"><strong>Catatan:</strong> Status PO otomatis mengikuti: sebagian diterima bila jumlah
diterima &lt; jumlah PO, dan "sudah diterima" bila seluruh item penuh.</div>

<h2>14.3 Riwayat Penerimaan</h2>
<p>Daftar BAST dapat disaring per PO, status, dan tanggal; diekspor ke CSV/PDF untuk arsip.
Riwayat ini menjadi dasar verifikasi 3-way matching invoice (Bab 15).</p>

<!-- ============================== BAB 15 ============================== -->
<h1 class="bab">Bab 15 &mdash; Invoice (Tagihan &amp; Pembayaran)</h1>
<p>Invoice diterima dari vendor, dicocokkan dengan PO dan BAST (3-way matching), lalu diajukan
persetujuan sebelum dibayar.</p>

<h2>15.1 Menerima &amp; Verifikasi Invoice</h2>
<ol>
    <li>Buka menu <strong>Invoice</strong>. Invoice baru dari vendor berstatus <strong>Dikirim</strong>.</li>
    <li>Klik invoice untuk membuka detail: nomor, tanggal, PO terkait, rincian tagihan, dan lampiran.</li>
    <li>Klik <strong>Verifikasi</strong>. Sistem menjalankan 3-way matching dan menampilkan hasil:
        <table>
            <tr><th style="width:30%">Komponen</th><th>Cocok bila…</th></tr>
            <tr><td>PO</td><td>Invoice merujuk PO yang sah &amp; terbit</td></tr>
            <tr><td>Penerimaan (BAST)</td><td>Jumlah tagihan ≤ jumlah yang sudah diterima</td></tr>
            <tr><td>Harga</td><td>Harga satuan sesuai PO</td></tr>
        </table>
        Status berubah menjadi <strong>Dicek</strong> (cocok) atau <strong>Perlu Tinjauan</strong> (tidak cocok).</li>
    <li>Bila ada selisih, hubungi vendor untuk perbaikan invoice sebelum melanjutkan.</li>
</ol>
@include('pdf.shot', ['f' => '14-invoices', 'k' => 'Gambar 15.1 — Halaman Invoice: peringatan jatuh tempo & daftar tagihan'])
@include('pdf.shot', ['f' => '26-detail-invoice', 'k' => 'Gambar 15.2 — Detail invoice dengan hasil three-way matching'])

<h2>15.2 Persetujuan &amp; Pembayaran</h2>
<ol>
    <li>Klik <strong>Ajukan Persetujuan</strong> — invoice masuk alur approval (workflow invoice menyesuaikan
        nilai: kecil cukup keuangan, besar naik ke manajemen).</li>
    <li>Setelah disetujui, status menjadi <strong>Disetujui</strong>; keuangan mencatat pembayaran dan
        menandai <strong>Dibayar</strong> (lengkap dengan tanggal &amp; referensi transfer).</li>
    <li>Invoice yang ditolak dikembalikan ke vendor dengan catatan alasan.</li>
</ol>

<h2>15.3 Pengajuan Invoice oleh Vendor</h2>
<ol>
    <li>Vendor membuka menu <strong>Invoice</strong> &rarr; <strong>+ Ajukan Invoice</strong>.</li>
    <li>Pilih PO/kontrak, isi nomor &amp; tanggal invoice, rincian tagihan, dan unggah dokumen.</li>
    <li>Status bisa dipantau di portal: Dikirim &rarr; Dicek &rarr; Disetujui &rarr; Dibayar.</li>
</ol>

<h2>15.4 Status Invoice</h2>
<table>
    <tr><th style="width:26%">Status</th><th>Arti</th></tr>
    <tr><td>Dikirim</td><td>Menunggu verifikasi internal</td></tr>
    <tr><td>Dicek</td><td>3-way matching selesai, selisih diperiksa</td></tr>
    <tr><td>Disetujui</td><td>Lulus approval, siap dibayar</td></tr>
    <tr><td>Dibayar Sebagian / Dibayar</td><td>Terbayar sebagian / lunas</td></tr>
    <tr><td>Ditolak</td><td>Dikembalikan ke vendor</td></tr>
</table>
<div class="tip"><strong>Tips:</strong> Filter invoice per status "jatuh tempo" untuk menyiapkan daftar
bayar mingguan; ekspor CSV/PDF untuk kebutuhan pembukuan.</div>

<!-- ============================== BAB 16 ============================== -->
<h1 class="bab">Bab 16 &mdash; Vendor Performance (Kinerja Vendor)</h1>
<p>Modul ini menilai kinerja vendor secara periodik untuk menjadi bahan pemilihan vendor berikutnya.</p>

<h2>16.1 Melihat Skorcard</h2>
<ul>
    <li>Buka menu <strong>Vendor Performance</strong>. Tampil daftar vendor beserta skor total, klasifikasi
        (Sangat Baik / Baik / Cukup / Kurang), dan rincian per kriteria.</li>
    <li>Kriteria penilaian umum: kualitas, ketepatan waktu, harga, layanan/pascajual, dan kepatuhan dokumen.</li>
</ul>
@include('pdf.shot', ['f' => '15-performance', 'k' => 'Gambar 16.1 — Skorcard Vendor Performance: peringkat & skor per aspek'])

<h2>16.2 Input Penilaian Berkala</h2>
<ol>
    <li>Klik <strong>+ Penilaian Baru</strong> (oleh Bagian Pengadaan / unit kerja pemakai).</li>
    <li>Pilih vendor dan periode penilaian (mis. kuartal).</li>
    <li>Isi skor tiap kriteria (0&ndash;100 atau 1&ndash;5 sesuai kolom) beserta catatan.</li>
    <li>Simpan. Skor total &amp; klasifikasi terhitung otomatis dan langsung tampil di skorcard
        serta dashboard (panel Vendor Teratas).</li>
</ol>

<h2>16.3 Membaca Hasil</h2>
<table>
    <tr><th style="width:26%">Klasifikasi</th><th>Tindakan yang disarankan</th></tr>
    <tr><td>Sangat Baik / Baik</td><td>Prioritas undangan RFQ/tender &amp; perpanjangan kontrak</td></tr>
    <tr><td>Cukup</td><td>Perlu pemantauan; minta perbaikan tertulis bila perlu</td></tr>
    <tr><td>Kurang</td><td>Teguran / perbaikan; pertimbangkan blacklist bila berulang</td></tr>
</table>

<!-- ============================== BAB 17 ============================== -->
<h1 class="bab">Bab 17 &mdash; Reporting &amp; Analytics (Pelaporan)</h1>
<p>Menu <strong>Reporting</strong> menyatukan seluruh laporan pengadaan dalam beberapa tab.</p>

<h2>17.1 Jenis Laporan</h2>
<table>
    <tr><th style="width:26%">Tab</th><th>Isi</th></tr>
    <tr><td>Ringkasan</td><td>Statistik utama: total pengadaan, jumlah vendor, kontrak aktif, realisasi anggaran</td></tr>
    <tr><td>Per Kategori</td><td>Nilai &amp; jumlah pengadaan per kategori barang/jasa</td></tr>
    <tr><td>Per Vendor</td><td>Nilai transaksi &amp; jumlah PO per vendor</td></tr>
    <tr><td>Anggaran</td><td>Perencanaan vs realisasi per sumber anggaran</td></tr>
    <tr><td>Timeline</td><td>Aktivitas pengadaan sepanjang waktu (grafik bulanan)</td></tr>
    <tr><td>Efisiensi</td><td>Perbandingan nilai pagu (HPS) vs harga kontrak/PO &mdash; menghasilkan angka
        penghematan &amp; persentase efisiensi</td></tr>
</table>
@include('pdf.shot', ['f' => '16-reports', 'k' => 'Gambar 17.1 — Reporting &amp; Analytics: statistik pengadaan, anggaran, dan rasio award'])

<h2>17.2 Filter &amp; Ekspor</h2>
<ol>
    <li>Pilih rentang <strong>Tanggal</strong> dan <strong>Tahun</strong>, lalu klik <strong>Terapkan Filter</strong>.</li>
    <li>Klik <strong>Ekspor CSV</strong> untuk data mentah (dapat dibuka di Excel) atau
        <strong>Ekspor PDF</strong> untuk laporan cetak berkop.</li>
    <li>Ekspor mengikuti filter yang sedang aktif — pastikan filter sudah benar sebelum mengekspor.</li>
</ol>
<div class="catatan"><strong>Catatan:</strong> Angka efisiensi memerlukan data pagu (HPS) pada dokumen
pengadaan; isi pagu agar laporan ini akurat.</div>

<!-- ============================== BAB 18 ============================== -->
<h1 class="bab">Bab 18 &mdash; Master Data</h1>
<p>Master data adalah rujukan yang dipakai seluruh modul. Dikelola administrator/Bagian Pengadaan.</p>

<table>
    <tr><th style="width:26%">Data</th><th>Isi &amp; kegunaan</th></tr>
    <tr><td>Divisi</td><td>Unit kerja (kode, nama, kepala divisi) — dipakai pada PR, rencana, approval</td></tr>
    <tr><td>Kategori</td><td>Kategori barang/jasa untuk pengelompokan &amp; laporan</td></tr>
    <tr><td>Barang &amp; Jasa</td><td>Katalog item: kode, nama, satuan, harga referensi</td></tr>
    <tr><td>Sumber Anggaran</td><td>Kode &amp; nama anggaran, pagu tahunan — dasar realisasi &amp; laporan anggaran</td></tr>
</table>
@include('pdf.shot', ['f' => '17-master', 'k' => 'Gambar 18.1 — Master Data: tab Divisi, Kategori, Barang/Jasa, Sumber Anggaran'])

<h2>18.1 Menambah &amp; Mengubah</h2>
<ol>
    <li>Buka menu <strong>Master Data</strong>; data dikelompokkan per tab.</li>
    <li>Klik <strong>+ Tambah</strong>, isi formulir, lalu <strong>Simpan</strong>.</li>
    <li>Untuk perubahan, klik <strong>Ubah</strong> pada baris; <strong>Hapus</strong> hanya bila data belum
        dipakai dokumen mana pun (sistem menolak penghapusan data yang masih dirujuk).</li>
</ol>

<!-- ============================== BAB 19 ============================== -->
<h1 class="bab">Bab 19 &mdash; System Administration (Administrasi Sistem)</h1>
<p>Menu <strong>Admin</strong> hanya terlihat oleh akun administrator. Terdiri dari beberapa tab:</p>

<h2>19.1 Pengguna</h2>
<ol>
    <li>Tab <strong>Pengguna</strong> menampilkan seluruh akun karyawan beserta peran &amp; status.</li>
    <li>Tambah pengguna: <strong>+ Pengguna Baru</strong> — isi nama, email, peran (mis. Requester,
        Procurement Officer, Approver, Finance, Gudang, Legal, Auditor, Admin), divisi, lalu simpan.
        Password awal diberikan ke pengguna bersangkutan dan segera diganti.</li>
    <li>Ubah peran / reset password / aktif-nonaktifkan akun lewat aksi pada baris.</li>
</ol>
@include('pdf.shot', ['f' => '18-admin', 'k' => 'Gambar 19.1 — System Administration: tab Pengaturan, Role, Organisasi, Template, Audit & Backup'])

<h2>19.2 Peran &amp; Hak Akses</h2>
<p>Tabel peran mendaftarkan modul yang boleh dibuka tiap peran. Saat membuat pengguna, peran yang dipilih
langsung menentukan menu yang tampil. Rincian peran ada di Bab 21.</p>

<h2>19.3 Pengaturan Sistem</h2>
<ul>
    <li><strong>Identitas</strong> — nama perusahaan, alamat, email &amp; telepon pengadaan (tampil pada
        kop dokumen ekspor).</li>
    <li><strong>Logo</strong> — unggah logo perusahaan untuk kop laporan.</li>
    <li><strong>Parameter</strong> — ambang tender, toleransi selisih 3-way matching, format nomor dokumen.</li>
</ul>

<h2>19.4 Template Dokumen</h2>
<p>Kelola template baku: kop &amp; format PO, BAST, kontrak, dan evaluasi. Unggah berkas template (DOCX/PDF)
agar digunakan saat mencetak/mengekspor dokumen terkait.</p>

<h2>19.5 Jejak Audit</h2>
<ol>
    <li>Tab <strong>Audit</strong> mencatat setiap aksi penting: siapa, melakukan apa, pada objek apa, kapan.</li>
    <li>Filter berdasarkan pengguna, jenis aksi, atau tanggal; ekspor CSV/PDF untuk kebutuhan kepatuhan.</li>
    <li>Log tidak bisa diedit atau dihapus oleh siapa pun (termasuk administrator).</li>
</ol>

<h2>19.6 Cadangan Data (Backup)</h2>
<ol>
    <li>Tab <strong>Backup</strong> menampilkan daftar cadangan database beserta waktu pembuatan &amp; ukuran.</li>
    <li>Klik <strong>Buat Cadangan</strong> untuk menghasilkan file cadangan baru.</li>
    <li>Unduh file cadangan ke penyimpanan aman secara berkala (disarankan mingguan dan sebelum upgrade).</li>
    <li>Untuk pemulihan, hub administrator sistem — pemulihan mengembalikan seluruh data ke waktu cadangan.</li>
</ol>
<div class="peringatan"><strong>Penting:</strong> Cadangan adalah satu-satunya cara memulihkan data bila
server rusak. Unduh minimal sekali seminggu dan simpan di luar server.</div>

<!-- ============================== BAB 20 ============================== -->
<h1 class="bab">Bab 20 &mdash; Sembilan Alur Pengadaan Lengkap</h1>
<p>Bagian ini merangkai modul-modul di atas menjadi sembilan alur kerja nyata sesuai prosedur perusahaan.</p>

<h2>Alur 1 &mdash; Pengadaan Langsung (Direct Purchase)</h2>
<ol>
    <li>Unit kerja membuat <strong>PR</strong> (Bab 5) &rarr; ajukan &rarr; approval disetujui (Bab 6).</li>
    <li>PR dikonversi langsung menjadi <strong>PO</strong> (Bab 12) untuk vendor yang sudah ada di AVL.</li>
    <li>PO disetujui &rarr; terbit &rarr; dikirim ke vendor.</li>
    <li>Vendor mengirim barang &rarr; unit kerja membuat <strong>BAST</strong> (Bab 14).</li>
    <li>Vendor mengirim <strong>invoice</strong> &rarr; 3-way matching &rarr; approval &rarr; bayar (Bab 15).</li>
</ol>

<h2>Alur 2 &mdash; Pengadaan RFQ (E-Sourcing)</h2>
<ol>
    <li>PR diajukan &rarr; disetujui.</li>
    <li>PR dikonversi menjadi <strong>RFQ</strong>, undang beberapa vendor AVL (Bab 9).</li>
    <li>Vendor mengirim penawaran sampai batas waktu &rarr; panitia <strong>membuka penawaran</strong>.</li>
    <li>Perbandingan harga &rarr; <strong>Tetapkan Pemenang</strong>.</li>
    <li>Pemenang dikonversi ke <strong>PO</strong> &rarr; alur lanjutan seperti Alur 1 (BAST &rarr; invoice).</li>
</ol>

<h2>Alur 3 &mdash; Pengadaan Tender (E-Tendering)</h2>
<ol>
    <li>PR disetujui &rarr; dikonversi menjadi <strong>Tender</strong> dengan pagu &amp; jadwal (Bab 10).</li>
    <li>Peserta mendaftar &amp; mengunggah kualifikasi; mengirim <strong>penawaran tersegel</strong>.</li>
    <li>Panitia menggelar <strong>aanwijzing</strong>, lalu <strong>membuka penawaran</strong> pada waktunya.</li>
    <li>Lanjut ke <strong>Bid Evaluation</strong>: kriteria &rarr; penilaian &rarr; peringkat (Bab 11).</li>
    <li>Tetapkan pemenang &rarr; <strong>PO</strong> atau <strong>kontrak</strong> &rarr; pelaksanaan.</li>
</ol>

<h2>Alur 4 &mdash; Pengadaan dengan Kontrak Kerja</h2>
<ol>
    <li>Pemenang pengadaan (RFQ/tender) diikat dengan <strong>kontrak</strong> beserta termin (Bab 13).</li>
    <li>Kontrak diajukan approval (legal &rarr; manajemen) &rarr; ditandatangani.</li>
    <li>Pelaksanaan mengacu kontrak; setiap serah terima dibuatkan <strong>BAST</strong> (Bab 14).</li>
    <li>Pembayaran mengikuti <strong>termin</strong> — vendor mengajukan invoice per termin &rarr;
        verifikasi &rarr; bayar.</li>
    <li>Perubahan lingkup dicatat via <strong>addendum</strong>; progres dipantau di milestone.</li>
</ol>

<h2>Alur 5 &mdash; Pengadaan dengan E-Bidding</h2>
<ol>
    <li>Sama seperti tender, namun tahap penawaran menekankan <strong>auction harga</strong>: peserta boleh
        memperbaiki harga sampai batas waktu lelang turun.</li>
    <li>Panitia memantau papan harga (dibuka setelah penawaran awal terkunci).</li>
    <li>Setelah lelang berakhir, penawaran terbaik masuk <strong>Bid Evaluation</strong> &rarr; pemenang
        &rarr; PO/kontrak.</li>
</ol>

<h2>Alur 6 &mdash; Pengadaan Darurat / Urgent</h2>
<ol>
    <li>PR dibuat dengan prioritas <strong>Mendesak</strong> (Bab 5) — ditandai merah di daftar.</li>
    <li>Approval tetap berjalan, namun approver diprioritaskan (notifikasi mendesak).</li>
    <li>Bila keadaan memaksa tanpa tender, gunakan <strong>Direct Purchase</strong> (Alur 1) dengan
        catatan alasan darurat pada PR — dicatat di jejak audit.</li>
    <li>Dokumen (invoice/BAST) tetap wajib lengkap untuk pertanggungjawaban.</li>
</ol>

<h2>Alur 7 &mdash; Pengadaan Jasa (Services)</h2>
<ol>
    <li>PR jasa: item berupa layanan dengan spesifikasi/syarat teknis (bukan hanya jumlah barang).</li>
    <li>RFQ/tender jasa menggunakan <strong>kriteria evaluasi berbobot</strong> (teknis lebih tinggi dari
        harga) di Bid Evaluation (Bab 11).</li>
    <li>Pemenang &rarr; PO atau kontrak jasa &rarr; <strong>BAST jasa</strong> berdasarkan kelengkapan
        laporan/serah hasil kerja.</li>
    <li>Invoice jasa diverifikasi 3-way matching seperti biasa.</li>
</ol>

<h2>Alur 8 &mdash; Pengadaan Pemeliharaan (Maintenance)</h2>
<ol>
    <li>Untuk kebutuhan rutin, buat <strong>kontrak lumpsum / rate contract</strong> dengan vendor (Alur 4).</li>
    <li>Setiap permintaan pemeliharaan dicatat sebagai BAST terhadap kontrak (kuantitas per kunjungan/pekerjaan).</li>
    <li>Vendor mengajukan invoice berkala (bulanan) menurut progres yang disetujui.</li>
    <li>Kinerja pemeliharaan dinilai di <strong>Vendor Performance</strong> (Bab 16).</li>
</ol>

<h2>Alur 9 &mdash; Pengadaan Non-Tender / Penunjukan Langsung</h2>
<ol>
    <li>Berlaku untuk nilai kecil atau penyedia tunggal (monopoli/spesialis). Tender dibuat dengan
        metode <strong>Penunjukan Langsung</strong> (Bab 10) atau PR langsung ke PO (Alur 1).</li>
    <li>Wajib mencatat <strong>alasan pemilihan penyedia tunggal</strong> pada dokumen — masuk jejak audit.</li>
    <li>Tetap melewati approval sesuai nilai, lalu BAST &rarr; invoice seperti pengadaan biasa.</li>
</ol>

<div class="tip"><strong>Ringkasan alur:</strong> PR &rarr; Approval &rarr; RFQ/Tender/Langsung &rarr;
Bid Evaluation (bila perlu) &rarr; PO/Kontrak &rarr; BAST &rarr; Invoice &rarr; Pembayaran. Sepanjang alur,
setiap perubahan tercatat di jejak audit dan notifikasi.</div>

<!-- ============================== BAB 21 ============================== -->
<h1 class="bab">Bab 21 &mdash; Peran &amp; Hak Akses Pengguna</h1>
<p>Tabel berikut menjadi rujukan hak akses. Menu yang tampil di sidebar otomatis mengikuti peran pengguna.</p>

<table>
    <tr><th style="width:22%">Peran</th><th>Fungsi utama</th><th style="width:44%">Menu utama</th></tr>
    <tr><td>Administrator</td><td>Mengelola sistem &amp; data master</td>
        <td>Admin, Master Data, Dashboard, semua modul baca</td></tr>
    <tr><td>Requester (Unit Kerja)</td><td>Mengajukan kebutuhan</td>
        <td>Purchase Requisition, Dashboard, Notifikasi</td></tr>
    <tr><td>Procurement Officer</td><td>Menjalankan pengadaan harian</td>
        <td>Planning, RFQ, Tender, Evaluation, PO, Contract, Vendor, Receipt, Invoice</td></tr>
    <tr><td>Procurement Manager</td><td>Menyetujui &amp; mengawasi pengadaan</td>
        <td>Approval, Planning, Reporting, seluruh modul pengadaan</td></tr>
    <tr><td>Approver / Manajemen</td><td>Keputusan persetujuan akhir</td>
        <td>Approval, Dashboard, Reporting</td></tr>
    <tr><td>Finance</td><td>Verifikasi &amp; pembayaran tagihan</td>
        <td>Invoice, Reporting, Dashboard, Purchase Order (baca)</td></tr>
    <tr><td>Gudang / Receiving</td><td>Penerimaan barang (BAST)</td>
        <td>Receipt, Purchase Order (baca), Dashboard</td></tr>
    <tr><td>Legal</td><td>Review kontrak &amp; dokumen hukum</td>
        <td>Contract, Approval (level legal), Dashboard</td></tr>
    <tr><td>Auditor</td><td>Pengawasan &amp; penelusuran jejak</td>
        <td>Admin &rarr; Jejak Audit, Reporting, seluruh modul (baca saja)</td></tr>
    <tr><td>Vendor (eksternal)</td><td>Mengikuti pengadaan dari portal</td>
        <td>Vendor Portal: Peluang, RFQ, Tender, PO, Kontrak, Invoice, Profil</td></tr>
</table>

<div class="catatan"><strong>Catatan:</strong> Hak akses diatur administrator pada menu Admin &rarr; Pengguna.
Perubahan peran langsung berlaku pada login berikutnya.</div>

<!-- ============================== BAB 22 ============================== -->
<h1 class="bab">Bab 22 &mdash; Status Dokumen (Panduan Status)</h1>
<h2>22.1 Purchase Requisition</h2>
<table>
    <tr><th style="width:24%">Status</th><th>Arti</th><th style="width:34%">Tindakan berikutnya</th></tr>
    <tr><td>Draft</td><td>Belum diajukan</td><td>Edit, tambah item, lalu Ajukan</td></tr>
    <tr><td>Menunggu Approval</td><td>Dalam persetujuan</td><td>Tunggu approver; pemohon bisa batalkan bila diizinkan</td></tr>
    <tr><td>Disetujui</td><td>Lulus seluruh level</td><td>Konversi ke RFQ / Tender / PO</td></tr>
    <tr><td>Ditolak / Revisi</td><td>Dikembalikan</td><td>Perbaiki sesuai catatan, ajukan ulang</td></tr>
    <tr><td>Sudah Konversi</td><td>Sudah jadi dokumen lanjutan</td><td>Pantau dokumen hasil konversi</td></tr>
</table>

<h2>22.2 RFQ &amp; Tender</h2>
<table>
    <tr><th style="width:24%">Status</th><th>Arti</th></tr>
    <tr><td>Draft</td><td>Disusun, belum diundang / dipublikasikan</td></tr>
    <tr><td>Terbuka</td><td>Sedang berjalan, penawaran boleh dikirim</td></tr>
    <tr><td>Ditutup</td><td>Batas waktu lewat, penawaran terkunci</td></tr>
    <tr><td>Evaluasi</td><td>Sedang dinilai panitia</td></tr>
    <tr><td>Selesai</td><td>Pemenang ditetapkan</td></tr>
    <tr><td>Dibatalkan</td><td>Dihentikan dengan alasan (dapat mencoba ulang)</td></tr>
</table>

<h2>22.3 Purchase Order</h2>
<p>Draft &rarr; Menunggu Approval &rarr; Disetujui &rarr; Terbit &rarr; Diterima Vendor &rarr; Sebagian
Diterima &rarr; Sudah Diterima / Selesai. Status Revisi &amp; Dibatalkan dapat terjadi pada tahap mana pun
sesuai proses.</p>

<h2>22.4 Invoice</h2>
<p>Dikirim &rarr; Dicek (3-way matching) &rarr; Disetujui &rarr; Dibayar. Alternatif: Perlu Tinjauan
(selisih), Ditolak (dikembalikan), Dibayar Sebagian (angsuran).</p>

<h2>22.5 Approval</h2>
<table>
    <tr><th style="width:24%">Status</th><th>Arti</th></tr>
    <tr><td>Menunggu</td><td>Di level tertentu, menunggu approver</td></tr>
    <tr><td>Disetujui</td><td>Semua level selesai — dokumen sumber berubah otomatis</td></tr>
    <tr><td>Ditolak</td><td>Ditolak di level mana pun — dokumen sumber ikut ditolak</td></tr>
    <tr><td>Revisi</td><td>Diminta perbaikan sebelum dilanjutkan</td></tr>
</table>

<!-- ============================== BAB 23 ============================== -->
<h1 class="bab">Bab 23 &mdash; Troubleshooting &amp; Pertanyaan Umum</h1>

<h2>23.1 Masalah Umum</h2>
<table>
    <tr><th style="width:36%">Gejala</th><th>Penyebab &amp; solusi</th></tr>
    <tr><td>Layar kosong / tidak bisa masuk</td>
        <td>Password salah atau akun nonaktif. Hubungi administrator untuk reset. Hapus data peramban
            bila layar terus kosong lalu muat ulang.</td></tr>
    <tr><td>Menu tidak muncul</td>
        <td>Peran Anda tidak mencakup modul tersebut. Hubungi administrator (Bab 19.2).</td></tr>
    <tr><td>Tombol Ajukan/Setujui tidak ada</td>
        <td>Anda bukan pemohon/approver dokumen tersebut, atau dokumen bukan berstatus yang benar.</td></tr>
    <tr><td>Invoice ditolak terus</td>
        <td>3-way matching tidak cocok — periksa nomor PO, jumlah diterima di BAST, dan harga satuan.</td></tr>
    <tr><td>Vendor tidak muncul saat membuat RFQ</td>
        <td>Vendor belum diverifikasi / masuk AVL, atau sedang blacklist. Periksa di Vendor Management.</td></tr>
    <tr><td>Ekspor tidak mengunduh apa pun</td>
        <td>Peramban memblokir pop-up. Izinkan pop-up untuk alamat aplikasi, lalu ulangi.</td></tr>
    <tr><td>Notifikasi tidak masuk</td>
        <td>Periksa ikon lonceng; notifikasi baru muncul dalam hitungan menit. Muat ulang halaman bila perlu.</td></tr>
    <tr><td>Form menolak simpan</td>
        <td>Ada kolom wajib belum diisi / nilai tidak valid — pesan error menunjukkan kolomnya.</td></tr>
</table>

<h2>23.2 Pertanyaan Umum</h2>
<ol>
    <li><strong>Bolehkah PR diajukan tanpa lampiran?</strong> — Bila tidak ada dokumen pendukung. Lampiran
        wajib bila diminta pada catatan pengadaan.</li>
    <li><strong>Bisa membatalkan invoice yang sudah terkirim?</strong> — Hanya bila masih status Dikirim;
        setelah dicek, minta penolakan oleh verifier.</li>
    <li><strong>Bagaimana jika approver sedang cuti?</strong> — Administrator membuat <strong>Delegasi</strong>
        (Bab 6.3) supaya keputusan tidak terhambat.</li>
    <li><strong>Apakah penawaran vendor bisa diubah?</strong> — RFQ: boleh sebelum batas waktu.
        Tender: tersegel dan terkunci setelah dikirim.</li>
    <li><strong>Di mana melihat riwayat perubahan data?</strong> — Admin &rarr; Jejak Audit (siapa, apa, kapan).</li>
    <li><strong>Bagaimana mengunduh laporan bulanan?</strong> — Reporting &rarr; pilih filter tanggal &rarr;
        Ekspor CSV/PDF (Bab 17.2).</li>
</ol>

<h2>23.3 Kontak Bantuan</h2>
<table>
    <tr><th style="width:30%">Kebutuhan</th><th>Kontak</th></tr>
    <tr><td>Akun &amp; hak akses</td><td>Administrator Sistem (IT) — admin@company.test</td></tr>
    <tr><td>Proses pengadaan</td><td>Bagian Pengadaan — pengadaan@company.test</td></tr>
    <tr><td>Pembayaran &amp; invoice</td><td>Bagian Keuangan — keuangan@company.test</td></tr>
</table>

<!-- ============================== LAMPIRAN ============================== -->
<h1 class="bab">Lampiran &mdash; Akun Demo &amp; Kartu Cepat</h1>

<h2>A.1 Akun Demo (password semua akun: <strong>password</strong>)</h2>
<table>
    <tr><th style="width:32%">Email</th><th>Peran</th></tr>
    <tr><td>admin@company.test</td><td>Administrator</td></tr>
    <tr><td>manager@company.test</td><td>Procurement Manager (approver)</td></tr>
    <tr><td>officer@company.test</td><td>Procurement Officer</td></tr>
    <tr><td>requester@company.test</td><td>Requester / unit kerja</td></tr>
    <tr><td>finance@company.test</td><td>Finance</td></tr>
    <tr><td>vendor@company.test</td><td>Vendor (login ke Vendor Portal)</td></tr>
</table>

<h2>A.2 Kartu Cepat Alur Kerja Sehari-hari</h2>
<table>
    <tr><th style="width:32%">Ingin…</th><th>Langkah</th></tr>
    <tr><td>Mengajukan pembelian</td>
        <td>PR &rarr; + PR Baru &rarr; isi item &rarr; Simpan &rarr; Ajukan</td></tr>
    <tr><td>Menyetujui dokumen</td>
        <td>Approval &rarr; Menunggu Saya &rarr; Setujui/Tolak &rarr; isi catatan</td></tr>
    <tr><td>Mengundang penawaran</td>
        <td>RFQ &rarr; + RFQ Baru &rarr; isi item &amp; undang vendor &rarr; Publish</td></tr>
    <tr><td>Melaksanakan tender</td>
        <td>Tender &rarr; + Tender Baru &rarr; isi jadwal &rarr; Publish &rarr; buka penawaran saat jadwal</td></tr>
    <tr><td>Menilai penawaran</td>
        <td>Bid Evaluation &rarr; + Evaluasi &rarr; kriteria &rarr; penilaian &rarr; Tetapkan Pemenang</td></tr>
    <tr><td>Menerbitkan PO</td>
        <td>PO &rarr; + PO Baru (atau konversi PR) &rarr; Ajukan Approval &rarr; Terbitkan</td></tr>
    <tr><td>Menerima barang</td>
        <td>Penerimaan &rarr; + BAST Baru &rarr; isi jumlah diterima &rarr; Verifikasi</td></tr>
    <tr><td>Memproses tagihan</td>
        <td>Invoice &rarr; buka invoice &rarr; Verifikasi (3-way matching) &rarr; Ajukan Persetujuan &rarr; Bayar</td></tr>
    <tr><td>Vendor mengajukan penawaran</td>
        <td>Portal &rarr; Peluang &rarr; buka pengadaan &rarr; Kirim Penawaran</td></tr>
    <tr><td>Vendor menagih</td>
        <td>Portal &rarr; Invoice &rarr; + Ajukan Invoice &rarr; isi &amp; lampirkan &rarr; Kirim</td></tr>
    <tr><td>Melihat laporan</td>
        <td>Reporting &rarr; pilih tab &rarr; filter tanggal &rarr; Ekspor CSV/PDF</td></tr>
    <tr><td>Menambah pengguna</td>
        <td>Admin &rarr; Pengguna &rarr; + Pengguna Baru &rarr; pilih peran &rarr; Simpan</td></tr>
</table>

<div class="tip" style="margin-top:14px;"><strong>Akhir dokumen.</strong> Panduan ini disusun oleh Tim
Information Technology PT Contoh Nusantara, Desember 2026. Masukan perbaikan dapat disampaikan melalui
bagian pengadaan atau administrator sistem.</div>

</body>
</html>
