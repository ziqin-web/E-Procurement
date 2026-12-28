# E-Procurement — Sistem Pengadaan Elektronik (Swasta)

Sistem pengadaan elektronik perusahaan swasta, terinspirasi LPSE pemerintah:
registrasi vendor mandiri, penawaran terkunci (sealed bid), aanwijzig, evaluasi
berjenjang, approval per divisi & nominal, sampai audit trail — dibangun untuk
16 modul & 9 alur pengadaan sesuai dokumen requirement.

## Stack

| Lapisan   | Teknologi                                        |
|-----------|--------------------------------------------------|
| Database  | MySQL 8.4                                        |
| Backend   | PHP 8.3 · Laravel 12 · Sanctum · spatie/laravel-permission |
| Frontend  | Vue 3 · Vite 8 · Pinia · Vue Router · Tailwind CSS 4 |
| Web       | Nginx (produksi) / `artisan serve` (dev)         |
| Ekspor    | DomPDF (PDF) · CSV/Excel                         |

## Menjalankan (Windows)

```powershell
# 1. Pastikan MySQL & PHP terinstal (winget), lalu:
cd eprocurement
powershell -File start-dev.ps1        # dev: MySQL + Vite + artisan serve

# 2. Buka http://127.0.0.1:8000

# Produksi lokal (build aset + config/route/view cache):
powershell -File start-prod.ps1
```

Konfigurasi Nginx penuh: `deploy/nginx.conf`.

### Setup awal database

```powershell
php artisan migrate --seed      # 17 migrasi + 11 role + data demo
```

## Akun Demo

Semua password: `password`

| Email                  | Role                 | Fungsi                     |
|------------------------|----------------------|----------------------------|
| admin@company.test     | super_admin          | Konfigurasi sistem penuh   |
| requester@company.test | requester            | Pengajuan PR               |
| officer@company.test   | procurement_officer  | Pelaksana pengadaan        |
| manager@company.test   | procurement_manager  | Persetujuan                |
| committee@company.test | tender_committee     | Panitia & evaluasi tender  |
| finance@company.test   | finance              | Invoice & pembayaran       |
| warehouse@company.test | warehouse            | Penerimaan barang (BAST)   |
| legal@company.test     | legal                | Kontrak                    |
| management@company.test| management           | Persetujuan tinggi         |
| auditor@company.test   | auditor              | Audit trail                |
| vendor@company.test    | vendor               | Vendor Portal              |

## 16 Modul

1. **Dashboard** — KPI anggaran, PR/PO bulanan, aktivitas, kontrak jatuh tempo.
2. **Procurement Planning** — rencana tahunan per divisi + sumber anggaran.
3. **Purchase Requisition** — pengajuan kebutuhan + item + dokumen + approval.
4. **Approval Management** — workflow berjenjang per modul & nominal, delegasi.
5. **Vendor Management** — registrasi, verifikasi dokumen, AVL, blacklist.
6. **Vendor Portal** — peluang RFQ/tender, penawaran, PO, kontrak, invoice.
7. **E-Sourcing / RFQ** — undangan vendor, penawaran, klarifikasi, perbandingan, award.
8. **E-Tendering** — pendaftaran, aanwijzig, penawaran tersegel, pembukaan serentak.
9. **Bid Evaluation** — kriteria & bobot, input skor, peringkat otomatis, rekomendasi.
10. **Purchase Order** — konversi dari RFQ/tender, approval, kirim, revisi, PDF.
11. **Contract** — termin/milestone, addendum, progres, perpanjangan, jatuh tempo.
12. **Goods & Service Receipt** — BAST, verifikasi, ketidaksesuaian & retur.
13. **Invoice** — three-way matching (PO–penerimaan–harga), approve, bayar.
14. **Vendor Performance** — skorcard 5 aspek berbobot, peringkat vendor.
15. **Reporting & Analytics** — ringkasan, anggaran, efisiensi, ekspor CSV/PDF.
16. **System Administration** — pengaturan, role/permission, template, audit log, backup.

## API

- Base URL: `/api` · Autentikasi: Bearer token (Sanctum) · Format: JSON
- Login: `POST /api/login {email, password}` → `{token, user}`
- 210 endpoint — lihat `routes/api.php` (resource CRUD + aksi per alur)
- Contoh alur tertutup: `POST /api/tenders/{id}/bids` (segel) →
  `POST /api/tenders/{id}/open-bids` (423 Locked sebelum batas waktu) →
  `POST /api/evaluations/{id}/approve` (pemenang)

## Struktur

```
eprocurement/
├── app/Http/Controllers/Api/   # 24 controller API
├── app/Models/                 # ~45 model Eloquent
├── app/Services/               # ApprovalService, DocumentUploader
├── app/Support/                # NumberGenerator (penomoran), Audit
├── database/migrations/        # 17 migrasi (45+ tabel)
├── database/seeders/           # role, master, user, workflow, demo
├── resources/js/               # SPA Vue 3 (pages, router, stores, components)
├── deploy/nginx.conf           # konfigurasi Nginx produksi
├── start-dev.ps1               # jalankan stack dev
└── start-prod.ps1              # build + mode produksi
```

Dokumen desain: `../docs/DESIGN.md` · Ekstrak requirement PDF: `../pdf_content.txt`
