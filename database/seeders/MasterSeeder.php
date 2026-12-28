<?php

namespace Database\Seeders;

use App\Models\BudgetSource;
use App\Models\Category;
use App\Models\Division;
use App\Models\Item;
use App\Models\PerformanceSetting;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class MasterSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- Struktur organisasi ----------
        $divisions = [
            ['code' => 'DIR', 'name' => 'Direktorat'],
            ['code' => 'PRC', 'name' => 'Departemen Pengadaan'],
            ['code' => 'FIN', 'name' => 'Departemen Keuangan'],
            ['code' => 'ENG', 'name' => 'Departemen Teknik'],
            ['code' => 'OPS', 'name' => 'Departemen Operasional'],
            ['code' => 'HRD', 'name' => 'Departemen SDM'],
            ['code' => 'ITD', 'name' => 'Departemen Teknologi Informasi'],
            ['code' => 'GEN', 'name' => 'Departemen Umum'],
        ];

        foreach ($divisions as $division) {
            Division::firstOrCreate(['code' => $division['code']], $division);
        }

        $categories = [
            ['code' => 'G-ATK', 'name' => 'Alat Tulis Kantor', 'type' => 'goods'],
            ['code' => 'G-EQP', 'name' => 'Peralatan Kantor', 'type' => 'goods'],
            ['code' => 'G-ITN', 'name' => 'Perangkat IT', 'type' => 'goods'],
            ['code' => 'G-MSR', 'name' => 'Material & Suku Cadang', 'type' => 'goods'],
            ['code' => 'G-CON', 'name' => 'Material Konstruksi', 'type' => 'goods'],
            ['code' => 'S-MSN', 'name' => 'Jasa Maintenance', 'type' => 'service'],
            ['code' => 'S-CNS', 'name' => 'Jasa Konsultan', 'type' => 'service'],
            ['code' => 'S-TRN', 'name' => 'Jasa Pelatihan', 'type' => 'service'],
            ['code' => 'S-LOG', 'name' => 'Jasa Logistik & Transportasi', 'type' => 'service'],
            ['code' => 'S-CNR', 'name' => 'Jasa Konstruksi & Renovasi', 'type' => 'service'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(['code' => $category['code']], $category);
        }

        // master barang & jasa
        $items = [
            ['sku' => 'ATK-001', 'name' => 'Kertas HVS A4 80gr (Rim)', 'unit' => 'rim', 'code' => 'G-ATK', 'price' => 52000],
            ['sku' => 'ATK-002', 'name' => 'Tinta Printer Hitam (Cartridge)', 'unit' => 'pcs', 'code' => 'G-ATK', 'price' => 185000],
            ['sku' => 'ATK-003', 'name' => 'Pulpen Gel Hitam', 'unit' => 'lusin', 'code' => 'G-ATK', 'price' => 24000],
            ['sku' => 'ITN-001', 'name' => 'Laptop Bisnis 14" i7/16GB/512GB', 'unit' => 'unit', 'code' => 'G-ITN', 'price' => 14500000],
            ['sku' => 'ITN-002', 'name' => 'Monitor 24" IPS', 'unit' => 'unit', 'code' => 'G-ITN', 'price' => 2350000],
            ['sku' => 'ITN-003', 'name' => 'Server Rack 42U', 'unit' => 'unit', 'code' => 'G-ITN', 'price' => 35000000],
            ['sku' => 'ITN-004', 'name' => 'Switch Managed 48-Port Gigabit', 'unit' => 'unit', 'code' => 'G-ITN', 'price' => 8750000],
            ['sku' => 'EQP-001', 'name' => 'AC Split 1 PK', 'unit' => 'unit', 'code' => 'G-EQP', 'price' => 4200000],
            ['sku' => 'MSR-001', 'name' => 'Oli Mesin Hydraulic (Drum 200L)', 'unit' => 'drum', 'code' => 'G-MSR', 'price' => 6500000],
            ['sku' => 'SVC-001', 'name' => 'Jasa Maintenance AC per Unit', 'unit' => 'unit', 'code' => 'S-MSN', 'price' => 150000],
            ['sku' => 'SVC-002', 'name' => 'Jasa Audit Sistem Informasi', 'unit' => 'paket', 'code' => 'S-CNS', 'price' => 85000000],
            ['sku' => 'SVC-003', 'name' => 'Jasa Pelatihan K3', 'unit' => 'peserta', 'code' => 'S-TRN', 'price' => 1250000],
            ['sku' => 'SVC-004', 'name' => 'Jasa Pengangkutan (Truk 10 Ton)', 'unit' => 'trip', 'code' => 'S-LOG', 'price' => 2750000],
        ];

        foreach ($items as $item) {
            Item::firstOrCreate(['sku' => $item['sku']], [
                'name' => $item['name'],
                'unit' => $item['unit'],
                'category_id' => Category::where('code', $item['code'])->value('id'),
                'estimated_price' => $item['price'],
                'is_active' => true,
            ]);
        }

        $budgets = [
            ['code' => 'OPR-2026', 'name' => 'Anggaran Operasional 2026', 'amount' => 2500000000],
            ['code' => 'CAP-2026', 'name' => 'Anggaran Capital Expenditure 2026', 'amount' => 6000000000],
            ['code' => 'PRJ-2026', 'name' => 'Anggaran Proyek Plant 2026', 'amount' => 12000000000],
            ['code' => 'ITD-2026', 'name' => 'Anggaran Transformasi Digital 2026', 'amount' => 1750000000],
        ];

        foreach ($budgets as $budget) {
            BudgetSource::firstOrCreate(['code' => $budget['code']], [
                'name' => $budget['name'],
                'year' => now()->year,
                'total_amount' => $budget['amount'],
                'used_amount' => 0,
                'division_id' => Division::where('code', 'FIN')->value('id'),
                'status' => 'active',
            ]);
        }

        $settings = [
            ['key' => 'company_name', 'value' => 'PT Contoh Nusantara', 'group' => 'company', 'label' => 'Nama Perusahaan'],
            ['key' => 'company_address', 'value' => 'Jl. Industri Raya No. 88, Kawasan Industri, Tangerang', 'group' => 'company', 'label' => 'Alamat Perusahaan'],
            ['key' => 'company_npwp', 'value' => '01.234.567.8-099.000', 'group' => 'company', 'label' => 'NPWP'],
            ['key' => 'company_email', 'value' => 'procurement@contohnusantara.co.id', 'group' => 'company', 'label' => 'Email Pengadaan'],
            ['key' => 'tax_rate', 'value' => '11', 'type' => 'number', 'group' => 'finance', 'label' => 'PPN (%)'],
            ['key' => 'pr_auto_approve_limit', 'value' => '0', 'type' => 'number', 'group' => 'workflow', 'label' => 'Batas PR tanpa approval'],
            ['key' => 'contract_expiry_notify_days', 'value' => '30', 'type' => 'number', 'group' => 'workflow', 'label' => 'Hari notifikasi kontrak jatuh tempo'],
            ['key' => 'document_validity_notify_days', 'value' => '30', 'type' => 'number', 'group' => 'workflow', 'label' => 'Hari notifikasi dokumen vendor habis masa berlaku'],
            ['key' => 'tender_open_to_all_avl', 'value' => '1', 'type' => 'boolean', 'group' => 'tender', 'label' => 'Tender terbuka untuk seluruh AVL'],
            ['key' => 'bid_sealing_enabled', 'value' => '1', 'type' => 'boolean', 'group' => 'tender', 'label' => 'Aktifkan penguncian penawaran'],
        ];

        foreach ($settings as $setting) {
            Setting::set($setting['key'], $setting['value'], $setting['type'] ?? 'string', $setting['group']);
            Setting::where('key', $setting['key'])->update(['label' => $setting['label']]);
        }

        // bobot penilaian vendor
        $weights = [
            ['aspect' => 'quality', 'label' => 'Kualitas Barang / Jasa', 'weight' => 30],
            ['aspect' => 'timeliness', 'label' => 'Ketepatan Waktu Pengiriman', 'weight' => 25],
            ['aspect' => 'price', 'label' => 'Kesesuaian Harga', 'weight' => 20],
            ['aspect' => 'compliance', 'label' => 'Kepatuhan Kontrak', 'weight' => 15],
            ['aspect' => 'service', 'label' => 'Pelayanan & Respons', 'weight' => 10],
        ];

        foreach ($weights as $i => $weight) {
            PerformanceSetting::updateOrCreate(['aspect' => $weight['aspect']], $weight + ['order' => $i, 'is_active' => true]);
        }

        $templates = [
            ['code' => 'PO', 'name' => 'Template Purchase Order', 'type' => 'pdf'],
            ['code' => 'BAST', 'name' => 'Template Berita Acara Serah Terima', 'type' => 'pdf'],
            ['code' => 'EV', 'name' => 'Template Berita Acara Evaluasi', 'type' => 'pdf'],
            ['code' => 'TENDER_INV', 'name' => 'Template Undangan Tender', 'type' => 'pdf'],
            ['code' => 'RFQ_INV', 'name' => 'Template Undangan RFQ', 'type' => 'pdf'],
        ];

        foreach ($templates as $template) {
            \App\Models\DocumentTemplate::firstOrCreate(['code' => $template['code']], $template + ['is_active' => true]);
        }
    }
}
