<?php

namespace Database\Seeders;

use App\Models\Approval;
use App\Models\BudgetSource;
use App\Models\Category;
use App\Models\Contract;
use App\Models\ContractMilestone;
use App\Models\Division;
use App\Models\Invoice;
use App\Models\PerformanceAssessment;
use App\Models\PerformanceScore;
use App\Models\ProcurementPlan;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\Rfq;
use App\Models\RfqVendor;
use App\Models\Tender;
use App\Models\TenderParticipant;
use App\Models\TenderSubmission;
use App\Models\User;
use App\Models\Vendor;
use App\Services\ApprovalService;
use App\Models\VendorDocument;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Vendor::count() > 3) {
            return; // data demo sudah ada
        }

        $this->seedVendors();
        $this->seedPlans();
        $this->seedRequisitionAndSourcing();
        $this->seedTenderAndEvaluation();
        $this->seedPurchaseOrderAndContract();
        $this->seedReceiptAndInvoice();
        $this->seedPerformance();
    }

    protected function seedVendors(): void
    {
        $vendors = [
            ['company_name' => 'PT Maju Jaya Abadi', 'classification' => 'Kecil', 'business_field' => 'Perangkat IT & ATK', 'city' => 'Jakarta', 'score' => 87.5],
            ['company_name' => 'CV Bina Cipta Solusindo', 'classification' => 'Menengah', 'business_field' => 'Jasa Konsultan & Audit', 'city' => 'Bandung', 'score' => 91.2],
            ['company_name' => 'PT Karya Teknik Mandiri', 'classification' => 'Menengah', 'business_field' => 'Jasa Maintenance & Konstruksi', 'city' => 'Tangerang', 'score' => 82.4],
            ['company_name' => 'PT Sumber Logistik Prima', 'classification' => 'Besar', 'business_field' => 'Jasa Logistik & Transportasi', 'city' => 'Surabaya', 'score' => 89.1],
            ['company_name' => 'CV Tiga Saudara Teknik', 'classification' => 'Kecil', 'business_field' => 'Material & Suku Cadang', 'city' => 'Bekasi', 'score' => 74.8],
            ['company_name' => 'PT Nusantara Konstruksi', 'classification' => 'Besar', 'business_field' => 'Jasa Konstruksi', 'city' => 'Semarang', 'score' => 65.3],
            ['company_name' => 'PT Dana Mandiri Jaya', 'classification' => 'Kecil', 'business_field' => 'Perdagangan Umum', 'city' => 'Depok', 'score' => 45.0, 'blacklisted' => true],
        ];

        foreach ($vendors as $i => $data) {
            $blacklisted = $data['blacklisted'] ?? false;
            unset($data['blacklisted']);

            $vendor = Vendor::firstOrCreate(
                ['company_name' => $data['company_name']],
                $data + [
                    'code' => 'VND-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                    'npwp' => '0'.($i + 1).'.234.567.8-099.00'.$i,
                    'business_license_no' => 'NIB-'.(91000000 + $i),
                    'business_type' => 'pt',
                    'address' => 'Jl. Industri Raya No. '.($i + 1),
                    'province' => 'Banten',
                    'phone' => '021-555'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                    'email' => 'vendor'.$i.'@supplier.test',
                    'pic_name' => 'PIC Vendor '.$i,
                    'pic_email' => 'vendor'.$i.'@supplier.test',
                    'bank_name' => 'Bank Central Asia',
                    'bank_account_no' => '123456789'.$i,
                    'bank_account_name' => $data['company_name'],
                    'status' => $blacklisted ? 'approved' : ($i < 5 ? 'approved' : 'pending_verification'),
                    'is_approved' => $i < 5 && ! $blacklisted,
                    'is_blacklisted' => $blacklisted,
                    'blacklist_reason' => $blacklisted ? 'Terbukti memalsukan dokumen legalitas pada tender 2025.' : null,
                    'blacklisted_at' => $blacklisted ? now()->subMonths(3) : null,
                    'verified_at' => $i < 5 ? now()->subMonths(6) : null,
                ]
            );

            // dokumen legalitas
            $docs = [
                ['doc_type' => 'NIB', 'doc_number' => 'NIB-'.(91000000 + $i), 'valid_until' => now()->addYears(5)],
                ['doc_type' => 'NPWP', 'doc_number' => $vendor->npwp, 'valid_until' => null],
                ['doc_type' => 'SIUP', 'doc_number' => 'SIUP-'.(500000 + $i), 'valid_until' => now()->addMonths($i === 1 ? 15 : 20)],
                ['doc_type' => 'Akta Pendirian', 'doc_number' => 'AKTA-'.(700 + $i), 'valid_until' => now()->addYears(10)],
            ];

            foreach ($docs as $doc) {
                $vendor->documents()->firstOrCreate(
                    ['doc_type' => $doc['doc_type']],
                    $doc + ['status' => $i < 5 ? 'verified' : 'pending', 'issued_at' => now()->subYears(2)]
                );
            }
        }
    }

    protected function seedPlans(): void
    {
        $plans = [
            ['title' => 'Renovasi Kantor Pusat Lantai 3', 'division' => 'GEN', 'amount' => 850_000_000, 'method' => 'tender', 'status' => 'in_progress', 'budget' => 'CAP-2026'],
            ['title' => 'Pengadaan Perangkat IT Tahunan', 'division' => 'ITD', 'amount' => 1_250_000_000, 'method' => 'tender', 'status' => 'in_progress', 'budget' => 'ITD-2026'],
            ['title' => 'Pengadaan ATK & Perlengkapan Kantor Q1-Q4', 'division' => 'GEN', 'amount' => 180_000_000, 'method' => 'rfq', 'status' => 'active', 'budget' => 'OPR-2026'],
            ['title' => 'Maintenance Peralatan Produksi 2026', 'division' => 'OPS', 'amount' => 640_000_000, 'method' => 'rfq', 'status' => 'active', 'budget' => 'OPR-2026'],
            ['title' => 'Jasa Audit Sistem Informasi', 'division' => 'ITD', 'amount' => 175_000_000, 'method' => 'rfq', 'status' => 'completed', 'budget' => 'ITD-2026'],
        ];

        foreach ($plans as $i => $data) {
            $budget = BudgetSource::where('code', $data['budget'])->first();

            $plan = ProcurementPlan::firstOrCreate(
                ['title' => $data['title']],
                [
                    'code' => 'PLAN-'.now()->year.'-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                    'year' => now()->year,
                    'division_id' => Division::where('code', $data['division'])->value('id'),
                    'budget_source_id' => $budget?->id,
                    'category_id' => Category::first()->id,
                    'estimated_amount' => $data['amount'],
                    'realized_amount' => (int) ($data['amount'] * ($i === 4 ? 1 : 0.25)),
                    'schedule_date' => now()->addMonths($i)->toDateString(),
                    'schedule_end' => now()->addMonths($i + 3)->toDateString(),
                    'procurement_method' => $data['method'],
                    'status' => $data['status'],
                    'created_by' => User::where('email', 'officer@company.test')->value('id') ?? User::first()->id,
                ]
            );

            $plan->items()->firstOrCreate(['name' => 'Uraian pekerjaan '.strtolower($data['title'])], [
                'specification' => 'Menjelaskan ruang lingkup pekerjaan '.$data['title'],
                'quantity' => 1,
                'unit' => 'paket',
                'estimated_price' => $data['amount'],
                'schedule_date' => $plan->schedule_date,
            ]);
        }
    }

    protected function seedRequisitionAndSourcing(): void
    {
        $officer = User::where('email', 'officer@company.test')->first();
        $manager = User::where('email', 'manager@company.test')->first();
        $requester = User::where('email', 'requester@company.test')->first();

        $prData = [
            ['number' => 'PR-'.now()->year.'-0001', 'title' => 'Pengadaan 20 Unit Laptop untuk Divisi Teknik', 'status' => 'approved', 'priority' => 'high', 'total' => 290_000_000,
                'items' => [['name' => 'Laptop Bisnis 14" i7/16GB/512GB', 'quantity' => 20, 'unit' => 'unit', 'estimated_price' => 14_500_000]]],
            ['number' => 'PR-'.now()->year.'-0002', 'title' => 'Pengadaan ATK Q1-Q4', 'status' => 'pending_approval', 'priority' => 'normal', 'total' => 46_000_000,
                'items' => [['name' => 'Kertas HVS A4 80gr (Rim)', 'quantity' => 500, 'unit' => 'rim', 'estimated_price' => 52_000],
                    ['name' => 'Tinta Printer Hitam (Cartridge)', 'quantity' => 120, 'unit' => 'pcs', 'estimated_price' => 185_000]]],
            ['number' => 'PR-'.now()->year.'-0003', 'title' => 'Jasa Audit Sistem Informasi 2026', 'status' => 'converted', 'priority' => 'high', 'total' => 165_000_000,
                'items' => [['name' => 'Jasa Audit Sistem Informasi', 'quantity' => 1, 'unit' => 'paket', 'estimated_price' => 165_000_000]]],
            ['number' => 'PR-'.now()->year.'-0004', 'title' => 'Renovasi Kantor Lantai 3', 'status' => 'approved', 'priority' => 'urgent', 'total' => 850_000_000,
                'items' => [['name' => 'Pekerjaan Renovasi & Fit-Out', 'quantity' => 1, 'unit' => 'paket', 'estimated_price' => 850_000_000]]],
        ];

        foreach ($prData as $data) {
            $items = $data['items'];
            unset($data['items'], $data['total']);

            $pr = PurchaseRequisition::firstOrCreate(['number' => $data['number']], $data + [
                'division_id' => Division::where('code', $data['number'] === 'PR-'.now()->year.'-0002' ? 'GEN' : 'ENG')->value('id'),
                'requester_id' => $requester?->id ?? User::first()->id,
                'estimated_total' => collect($items)->sum(fn ($i) => $i['quantity'] * $i['estimated_price']),
                'needed_at' => now()->addMonth()->toDateString(),
                'submitted_at' => now()->subDays(5),
                'approved_at' => in_array($data['status'], ['approved', 'converted'], true) ? now()->subDays(3) : null,
            ]);

            foreach ($items as $item) {
                $pr->items()->firstOrCreate(['name' => $item['name']], $item);
            }

            // PR menunggu approval harus punya record approval aktif (level 1)
            if ($data['status'] === 'pending_approval'
                && !Approval::where('subject_type', $pr->getTable())->where('subject_id', $pr->id)->exists()) {
                $record = app(ApprovalService::class)->start($pr, 'PR', (float) $pr->estimated_total, $pr->division_id, $pr->number);
                $record->update(['requested_by' => $pr->requester_id]);
            }
        }

        // ---- RFQ dengan penawaran ----
        $rfq = Rfq::firstOrCreate(
            ['number' => 'RFQ-'.now()->year.'-0001'],
            [
                'title' => 'Pengadaan ATK & Perlengkapan Kantor Tahun '.now()->year,
                'description' => 'Permintaan penawaran harga kebutuhan ATK sepanjang tahun.',
                'division_id' => Division::where('code', 'GEN')->value('id'),
                'category_id' => Category::where('code', 'G-ATK')->value('id'),
                'pr_id' => PurchaseRequisition::where('number', 'PR-'.now()->year.'-0002')->value('id'),
                'budget_amount' => 46_000_000,
                'publish_at' => now()->subDays(10),
                'close_at' => now()->addDays(3),
                'selection_method' => 'lowest_price',
                'status' => 'published',
                'created_by' => $officer?->id ?? User::first()->id,
            ]
        );

        $rfq->items()->firstOrCreate(['name' => 'Paket ATK Tahunan'], [
            'quantity' => 1, 'unit' => 'paket', 'target_price' => 46_000_000,
        ]);

        foreach ([1, 2, 5] as $vendorId) {
            $vendor = Vendor::find($vendorId);

            if (! $vendor) {
                continue;
            }

            RfqVendor::firstOrCreate(
                ['rfq_id' => $rfq->id, 'vendor_id' => $vendor->id],
                ['invited_at' => now()->subDays(10), 'status' => 'submitted', 'access_token' => bin2hex(random_bytes(32))]
            );

            $quotation = Quotation::firstOrCreate(
                ['rfq_id' => $rfq->id, 'vendor_id' => $vendor->id],
                [
                    'total_amount' => match ($vendor->id) {1 => 44_500_000, 2 => 43_200_000, default => 45_750_000},
                    'status' => 'submitted',
                    'is_locked' => true,
                    'submitted_at' => now()->subDays(2),
                    'valid_until' => now()->addMonth()->toDateString(),
                ]
            );

            $quotation->items()->firstOrCreate(['name' => 'Paket ATK Tahunan'], [
                'quantity' => 1,
                'unit' => 'paket',
                'unit_price' => $quotation->total_amount,
            ]);
        }

        // RFQ kedua sudah ditutup → penawaran terbuka (perbandingan harga aktif)
        $rfq2 = Rfq::firstOrCreate(
            ['number' => 'RFQ-'.now()->year.'-0002'],
            [
                'title' => 'Jasa Audit Sistem Informasi '.now()->year,
                'division_id' => Division::where('code', 'ITD')->value('id'),
                'category_id' => Category::where('code', 'S-CNS')->value('id'),
                'pr_id' => PurchaseRequisition::where('number', 'PR-'.now()->year.'-0003')->value('id'),
                'budget_amount' => 175_000_000,
                'publish_at' => now()->subDays(20),
                'close_at' => now()->subDays(5),
                'selection_method' => 'best_value',
                'status' => 'closed',
                'created_by' => $officer?->id ?? User::first()->id,
            ]
        );

        $rfq2->items()->firstOrCreate(['name' => 'Jasa Audit SI'], ['quantity' => 1, 'unit' => 'paket', 'target_price' => 175_000_000]);

        foreach ([2 => 165_000_000, 3 => 158_500_000, 5 => 171_000_000] as $vendorId => $amount) {
            RfqVendor::firstOrCreate(
                ['rfq_id' => $rfq2->id, 'vendor_id' => $vendorId],
                ['invited_at' => now()->subDays(20), 'status' => 'submitted']
            );

            $quotation = Quotation::firstOrCreate(
                ['rfq_id' => $rfq2->id, 'vendor_id' => $vendorId],
                [
                    'total_amount' => $amount,
                    'status' => $vendorId === 2 ? 'winner' : 'lost',
                    'is_locked' => false,
                    'opened_at' => now()->subDays(5),
                    'submitted_at' => now()->subDays(8),
                ]
            );

            $quotation->items()->firstOrCreate(['name' => 'Jasa Audit SI'], [
                'quantity' => 1, 'unit' => 'paket', 'unit_price' => $amount,
            ]);
        }
    }

    protected function seedTenderAndEvaluation(): void
    {
        $officer = User::where('email', 'officer@company.test')->first();
        $committee = User::where('email', 'committee@company.test')->first();

        $tender = Tender::firstOrCreate(
            ['number' => 'TND-'.now()->year.'-0001'],
            [
                'title' => 'Pengadaan Perangkat IT Tahun '.now()->year,
                'description' => 'Tender terbuka pengadaan perangkat IT (server, switch, monitor) untuk mendukung transformasi digital.',
                'division_id' => Division::where('code', 'ITD')->value('id'),
                'category_id' => Category::where('code', 'G-ITN')->value('id'),
                'pr_id' => PurchaseRequisition::where('number', 'PR-'.now()->year.'-0001')->value('id'),
                'tender_type' => 'open',
                'estimated_budget' => 1_250_000_000,
                'publish_at' => now()->subDays(15),
                'registration_close_at' => now()->subDays(8),
                'aanwijzing_at' => now()->subDays(6),
                'bid_close_at' => now()->addDays(2),
                'bid_open_at' => now()->addDays(2, 1),
                'status' => 'bidding',
                'created_by' => $officer?->id ?? User::first()->id,
            ]
        );

        $tender->items()->firstOrCreate(['name' => 'Server Rack 42U'], ['quantity' => 2, 'unit' => 'unit', 'target_price' => 70_000_000]);
        $tender->items()->firstOrCreate(['name' => 'Switch Managed 48-Port'], ['quantity' => 6, 'unit' => 'unit', 'target_price' => 52_500_000]);
        $tender->items()->firstOrCreate(['name' => 'Monitor 24" IPS'], ['quantity' => 120, 'unit' => 'unit', 'target_price' => 282_000_000]);

        $tender->documents()->firstOrCreate(['title' => 'RKS (Rincian Kebutuhan Spesifikasi)'], [
            'doc_type' => 'rks', 'file_path' => 'tenders/rks-demo.pdf', 'is_published' => true,
        ]);

        $tender->events()->firstOrCreate(['event_type' => 'aanwijzing'], [
            'held_at' => now()->subDays(6),
            'notes' => 'Aanwijzing dilaksanakan, 3 peserta hadir, tidak ada sanggahan spesifikasi.',
            'conducted_by' => $committee?->id,
        ]);

        foreach ([1, 2, 4] as $vendorId) {
            TenderParticipant::firstOrCreate(
                ['tender_id' => $tender->id, 'vendor_id' => $vendorId],
                ['registered_at' => now()->subDays(10), 'status' => 'approved']
            );

            TenderSubmission::firstOrCreate(
                ['tender_id' => $tender->id, 'vendor_id' => $vendorId],
                [
                    'bid_amount' => match ($vendorId) {1 => 1_185_000_000, 2 => 1_210_500_000, default => 1_152_000_000},
                    'status' => 'submitted',
                    'is_locked' => true,
                    'is_sealed' => true,
                    'submitted_at' => now()->subDays(1),
                    'locked_at' => now()->subDays(1),
                ]
            );
        }

        // ---- Evaluasi untuk RFQ yang sudah ditutup ----
        $rfq2 = Rfq::where('number', 'RFQ-'.now()->year.'-0002')->first();

        if ($rfq2) {
            $evaluation = \App\Models\Evaluation::firstOrCreate(
                ['subject_type' => 'RFQ', 'subject_id' => $rfq2->id],
                [
                    'number' => 'EV-'.now()->year.'-0001',
                    'title' => 'Evaluasi Penawaran '.$rfq2->title,
                    'status' => 'completed',
                    'admin_weight' => 20,
                    'technical_weight' => 40,
                    'price_weight' => 40,
                    'recommended_vendor_id' => 2,
                    'recommendation_notes' => 'Vendor CV Bina Cipta Solusindo memberikan penawaran terendah dengan skor teknis tertinggi.',
                    'started_at' => now()->subDays(4),
                    'completed_at' => now()->subDays(3),
                    'created_by' => $committee?->id ?? User::first()->id,
                ]
            );

            if ($evaluation->committees()->doesntExist()) {
                $evaluation->committees()->create(['user_id' => $committee?->id ?? User::first()->id, 'role' => 'chair']);
            }

            if ($evaluation->criteria()->doesntExist()) {
                $evaluation->criteria()->createMany([
                    ['name' => 'Kelengkapan administrasi', 'group' => 'admin', 'weight' => 100, 'order' => 0],
                    ['name' => 'Metodologi & pengalaman', 'group' => 'technical', 'weight' => 50, 'order' => 1],
                    ['name' => 'Tim & kualifikasi', 'group' => 'technical', 'weight' => 50, 'order' => 2],
                    ['name' => 'Harga penawaran', 'group' => 'price', 'weight' => 100, 'order' => 3],
                ]);
            }

            foreach ([2 => [95, 92, 90, 100], 3 => [90, 85, 88, 96], 5 => [88, 80, 82, 97]] as $vendorId => $scores) {
                foreach ($evaluation->criteria()->orderBy('order')->get() as $index => $criterion) {
                    \App\Models\EvaluationScore::firstOrCreate(
                        [
                            'evaluation_id' => $evaluation->id,
                            'criterion_id' => $criterion->id,
                            'vendor_id' => $vendorId,
                        ],
                        ['score' => $scores[$index], 'scored_by' => $committee?->id]
                    );
                }
            }

            $evaluation->recalculateRankings();
        }
    }

    protected function seedPurchaseOrderAndContract(): void
    {
        $officer = User::where('email', 'officer@company.test')->first();

        $po = PurchaseOrder::firstOrCreate(
            ['number' => 'PO-'.now()->year.'-0001'],
            [
                'vendor_id' => 1,
                'division_id' => Division::where('code', 'ITD')->value('id'),
                'pr_id' => PurchaseRequisition::where('number', 'PR-'.now()->year.'-0001')->value('id'),
                'subject' => 'Pengadaan 20 Unit Laptop Divisi Teknik',
                'issue_date' => now()->subDays(4)->toDateString(),
                'delivery_date' => now()->addDays(14)->toDateString(),
                'delivery_place' => 'Gudang Pusat — Kawasan Industri, Tangerang',
                'payment_terms' => 'Termin 30 hari setelah BAST diterima',
                'subtotal' => 290_000_000,
                'tax_rate' => 11,
                'tax_amount' => 31_900_000,
                'grand_total' => 321_900_000,
                'status' => 'sent',
                'sent_at' => now()->subDays(3),
                'created_by' => $officer?->id ?? User::first()->id,
            ]
        );

        $po->items()->firstOrCreate(['name' => 'Laptop Bisnis 14" i7/16GB/512GB'], [
            'quantity' => 20, 'unit' => 'unit', 'unit_price' => 14_500_000, 'tax_rate' => 11,
        ]);

        $po2 = PurchaseOrder::firstOrCreate(
            ['number' => 'PO-'.now()->year.'-0002'],
            [
                'vendor_id' => 2,
                'division_id' => Division::where('code', 'ITD')->value('id'),
                'subject' => 'Jasa Audit Sistem Informasi '.now()->year,
                'issue_date' => now()->subDays(3)->toDateString(),
                'delivery_date' => now()->addMonths(2)->toDateString(),
                'payment_terms' => 'Termin 40% muka, 60% setelah laporan diterima',
                'subtotal' => 165_000_000,
                'tax_rate' => 11,
                'tax_amount' => 18_150_000,
                'grand_total' => 183_150_000,
                'status' => 'approved',
                'approved_at' => now()->subDays(2),
                'created_by' => $officer?->id ?? User::first()->id,
            ]
        );

        $po2->items()->firstOrCreate(['name' => 'Jasa Audit Sistem Informasi'], [
            'quantity' => 1, 'unit' => 'paket', 'unit_price' => 165_000_000, 'tax_rate' => 11,
        ]);

        $contract = Contract::firstOrCreate(
            ['number' => 'KTR-'.now()->year.'-0001'],
            [
                'title' => 'Kontrak Jasa Audit Sistem Informasi '.now()->year,
                'vendor_id' => 2,
                'division_id' => Division::where('code', 'ITD')->value('id'),
                'contract_type' => 'new',
                'value' => 183_150_000,
                'start_date' => now()->subDays(2)->toDateString(),
                'end_date' => now()->addMonths(6)->toDateString(),
                'payment_terms' => 'Termin 40% muka, 60% setelah laporan diterima',
                'retention_rate' => 5,
                'status' => 'active',
                'progress' => 10,
                'obligations' => 'Vendor wajib menyelesaikan audit sesuai standar ISO 27001 dan menyampaikan laporan akhir paling lambat 10 hari kerja sebelum masa kontrak berakhir.',
                'pic_user_id' => User::where('email', 'legal@company.test')->value('id'),
                'activated_at' => now()->subDays(2),
                'created_by' => $officer?->id ?? User::first()->id,
            ]
        );

        if ($contract->milestones()->doesntExist()) {
            $contract->milestones()->createMany([
                ['name' => 'Termin 1 — Uang Muka (40%)', 'percentage' => 40, 'amount' => 73_260_000, 'due_date' => now()->addDays(7)->toDateString(), 'status' => 'ready'],
                ['name' => 'Termin 2 — Progres 50% (30%)', 'percentage' => 30, 'amount' => 54_945_000, 'due_date' => now()->addMonths(3)->toDateString(), 'status' => 'pending'],
                ['name' => 'Termin 3 — Serah Terima Laporan (30%)', 'percentage' => 30, 'amount' => 54_945_000, 'due_date' => now()->addMonths(6)->toDateString(), 'status' => 'pending'],
            ]);
        }

        // Kontrak yang mendekati jatuh tempo (notifikasi)
        Contract::firstOrCreate(
            ['number' => 'KTR-'.now()->year.'-0002'],
            [
                'title' => 'Kontrak Maintenance Peralatan Produksi',
                'vendor_id' => 3,
                'division_id' => Division::where('code', 'OPS')->value('id'),
                'contract_type' => 'new',
                'value' => 640_000_000,
                'start_date' => now()->subMonths(10)->toDateString(),
                'end_date' => now()->addDays(21)->toDateString(),
                'payment_terms' => 'Termin bulanan',
                'status' => 'active',
                'progress' => 88,
                'created_by' => $officer?->id ?? User::first()->id,
            ]
        );
    }

    protected function seedReceiptAndInvoice(): void
    {
        $warehouse = User::where('email', 'warehouse@company.test')->first();
        $finance = User::where('email', 'finance@company.test')->first();
        $po = PurchaseOrder::where('number', 'PO-'.now()->year.'-0001')->first();

        if ($po) {
            $receipt = Receipt::firstOrCreate(
                ['number' => 'BAST-'.now()->year.'-0001'],
                [
                    'po_id' => $po->id,
                    'title' => 'Penerimaan 20 Unit Laptop Divisi Teknik',
                    'receipt_type' => 'goods',
                    'receipt_mode' => 'full',
                    'received_at' => now()->subDay()->toDateString(),
                    'received_by' => $warehouse?->id,
                    'status' => 'verified',
                    'verified_by' => User::where('email', 'manager@company.test')->value('id'),
                    'verified_at' => now()->subDay(),
                    'notes' => 'Seluruh unit diterima dalam kondisi baik, kotak utuh & segel pabrik.',
                    'created_by' => $warehouse?->id,
                ]
            );

            if ($receipt->items()->doesntExist()) {
                $poItem = $po->items()->first();

                $receipt->items()->create([
                    'po_item_id' => $poItem?->id,
                    'name' => $poItem->name ?? 'Laptop Bisnis 14"',
                    'ordered_qty' => 20,
                    'received_qty' => 20,
                    'accepted_qty' => 20,
                    'rejected_qty' => 0,
                    'unit' => 'unit',
                    'condition' => 'good',
                ]);
            }

            Invoice::firstOrCreate(
                ['number' => 'INV-'.now()->year.'-0001'],
                [
                    'vendor_invoice_no' => 'MJA/'.now()->year.'/0017',
                    'vendor_id' => $po->vendor_id,
                    'po_id' => $po->id,
                    'receipt_id' => $receipt->id,
                    'title' => 'Tagihan Pengadaan 20 Unit Laptop',
                    'invoice_date' => now()->subDay()->toDateString(),
                    'due_date' => now()->addDays(29)->toDateString(),
                    'subtotal' => 290_000_000,
                    'tax_rate' => 11,
                    'tax_amount' => 31_900_000,
                    'total_amount' => 321_900_000,
                    'paid_amount' => 0,
                    'status' => 'submitted',
                    'submitted_by' => User::where('email', 'vendor@company.test')->value('id'),
                ]
            );

            // Invoice yang sudah matched & dibayar sebagian
            Invoice::firstOrCreate(
                ['number' => 'INV-'.now()->year.'-0002'],
                [
                    'vendor_invoice_no' => 'BCS/'.now()->year.'/0091',
                    'vendor_id' => 2,
                    'title' => 'Termin 1 Jasa Audit Sistem Informasi',
                    'invoice_date' => now()->subDays(2)->toDateString(),
                    'due_date' => now()->addDays(12)->toDateString(),
                    'subtotal' => 66_000_000,
                    'tax_rate' => 11,
                    'tax_amount' => 7_260_000,
                    'total_amount' => 73_260_000,
                    'paid_amount' => 0,
                    'status' => 'matched',
                    'match_po' => true,
                    'match_receipt' => true,
                    'match_price' => true,
                    'match_notes' => 'PO valid dan aktif. Nilai invoice sama dengan termin kontrak.',
                    'verified_by' => $finance?->id,
                ]
            );
        }

        // Invoice jatuh tempo (contoh monitoring)
        Invoice::firstOrCreate(
            ['number' => 'INV-'.now()->year.'-0003'],
            [
                'vendor_invoice_no' => 'KTM/'.now()->year.'/0455',
                'vendor_id' => 3,
                'title' => 'Tagihan Maintenance Bulan Lalu',
                'invoice_date' => now()->subDays(35)->toDateString(),
                'due_date' => now()->subDays(5)->toDateString(),
                'subtotal' => 52_000_000,
                'tax_rate' => 11,
                'tax_amount' => 5_720_000,
                'total_amount' => 57_720_000,
                'paid_amount' => 0,
                'status' => 'approved',
                'approved_by' => $finance?->id,
            ]
        );
    }

    protected function seedPerformance(): void
    {
        foreach ([1 => [88, 90, 85, 92, 86], 2 => [92, 88, 90, 95, 91], 3 => [80, 75, 82, 85, 78], 4 => [86, 94, 84, 88, 90]] as $vendorId => $scores) {
            $assessment = PerformanceAssessment::firstOrCreate(
                ['vendor_id' => $vendorId, 'period' => (string) now()->year],
                [
                    'number' => 'VPA-'.now()->year.'-'.str_pad((string) $vendorId, 4, '0', STR_PAD_LEFT),
                    'assessor_id' => User::where('email', 'manager@company.test')->value('id'),
                    'status' => 'approved',
                    'assessed_at' => now()->subMonth(),
                    'approved_by' => User::where('email', 'management@company.test')->value('id'),
                    'notes' => 'Penilaian kinerja tahunan berdasarkan transaksi & pengiriman terakhir.',
                ]
            );

            if ($assessment->scores()->doesntExist()) {
                $aspects = ['quality', 'timeliness', 'price', 'compliance', 'service'];

                foreach ($aspects as $index => $aspect) {
                    $assessment->scores()->create([
                        'aspect' => $aspect,
                        'weight' => [30, 25, 20, 15, 10][$index],
                        'score' => $scores[$index],
                        'weighted_score' => $scores[$index] * [30, 25, 20, 15, 10][$index] / 100,
                    ]);
                }
            }

            $assessment->recalculate();
        }
    }
}
