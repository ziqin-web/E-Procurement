<?php

namespace Database\Seeders;

use App\Models\ApprovalWorkflow;
use App\Models\Division;
use Illuminate\Database\Seeder;

class WorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $juta = 1_000_000;

        $workflows = [
            // PR
            [
                'name' => 'PR Kecil (< Rp 50 Juta)',
                'module' => 'PR',
                'min_amount' => 0,
                'max_amount' => 50 * $juta,
                'levels' => [
                    ['name' => 'Persetujuan Manajer Pengadaan', 'role' => 'procurement_manager'],
                ],
            ],
            [
                'name' => 'PR Menengah (Rp 50 – 500 Juta)',
                'module' => 'PR',
                'min_amount' => 50 * $juta,
                'max_amount' => 500 * $juta,
                'levels' => [
                    ['name' => 'Persetujuan Manajer Pengadaan', 'role' => 'procurement_manager'],
                    ['name' => 'Persetujuan Manajemen', 'role' => 'management'],
                ],
            ],
            [
                'name' => 'PR Besar (> Rp 500 Juta)',
                'module' => 'PR',
                'min_amount' => 500 * $juta,
                'levels' => [
                    ['name' => 'Verifikasi Manajer Pengadaan', 'role' => 'procurement_manager'],
                    ['name' => 'Persetujuan Manajemen', 'role' => 'management'],
                ],
            ],

            // PO
            [
                'name' => 'PO Kecil (< Rp 100 Juta)',
                'module' => 'PO',
                'min_amount' => 0,
                'max_amount' => 100 * $juta,
                'levels' => [
                    ['name' => 'Persetujuan Manajer Pengadaan', 'role' => 'procurement_manager'],
                ],
            ],
            [
                'name' => 'PO Besar (≥ Rp 100 Juta)',
                'module' => 'PO',
                'min_amount' => 100 * $juta,
                'levels' => [
                    ['name' => 'Persetujuan Manajer Pengadaan', 'role' => 'procurement_manager'],
                    ['name' => 'Persetujuan Manajemen', 'role' => 'management'],
                ],
            ],

            // Invoice / Tagihan
            [
                'name' => 'Invoice Kecil (< Rp 100 Juta)',
                'module' => 'INVOICE',
                'min_amount' => 0,
                'max_amount' => 100 * $juta,
                'levels' => [
                    ['name' => 'Verifikasi Keuangan', 'role' => 'finance'],
                ],
            ],
            [
                'name' => 'Invoice Besar (≥ Rp 100 Juta)',
                'module' => 'INVOICE',
                'min_amount' => 100 * $juta,
                'levels' => [
                    ['name' => 'Verifikasi Keuangan', 'role' => 'finance'],
                    ['name' => 'Persetujuan Manajemen', 'role' => 'management'],
                ],
            ],

            // Kontrak
            [
                'name' => 'Kontrak (> Rp 500 Juta)',
                'module' => 'CONTRACT',
                'min_amount' => 500 * $juta,
                'levels' => [
                    ['name' => 'Review Legal', 'role' => 'legal'],
                    ['name' => 'Persetujuan Manajemen', 'role' => 'management'],
                ],
            ],
        ];

        foreach ($workflows as $workflow) {
            $levels = $workflow['levels'];
            unset($workflow['levels']);

            $record = ApprovalWorkflow::firstOrCreate(
                ['name' => $workflow['name'], 'module' => $workflow['module']],
                $workflow + ['is_active' => true, 'priority' => (int) ($workflow['min_amount'] / $juta)]
            );

            if ($record->levels()->exists()) {
                continue;
            }

            foreach ($levels as $i => $level) {
                $record->levels()->create(array_merge($level, [
                    'level' => $i + 1,
                    'division_id' => null,
                    'can_delegate' => true,
                ]));
            }
        }
    }
}
