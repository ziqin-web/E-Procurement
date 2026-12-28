<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /** @var array<int, array{name: string, email: string, role: string, division: string, position: string}> */
    protected array $users = [
        ['name' => 'Administrator Sistem', 'email' => 'admin@company.test', 'role' => 'super_admin', 'division' => 'ITD', 'position' => 'System Administrator'],
        ['name' => 'Budi Santoso', 'email' => 'requester@company.test', 'role' => 'requester', 'division' => 'ENG', 'position' => 'Staff Teknik'],
        ['name' => 'Siti Rahayu', 'email' => 'officer@company.test', 'role' => 'procurement_officer', 'division' => 'PRC', 'position' => 'Procurement Officer'],
        ['name' => 'Agus Wijaya', 'email' => 'manager@company.test', 'role' => 'procurement_manager', 'division' => 'PRC', 'position' => 'Procurement Manager'],
        ['name' => 'Dewi Lestari', 'email' => 'committee@company.test', 'role' => 'tender_committee', 'division' => 'PRC', 'position' => 'Ketua Panitia Tender'],
        ['name' => 'Rudi Hartono', 'email' => 'finance@company.test', 'role' => 'finance', 'division' => 'FIN', 'position' => 'Finance Analyst'],
        ['name' => 'Joko Prasetyo', 'email' => 'warehouse@company.test', 'role' => 'warehouse', 'division' => 'OPS', 'position' => 'Staf Gudang'],
        ['name' => 'Hj. Mariam, S.H.', 'email' => 'legal@company.test', 'role' => 'legal', 'division' => 'GEN', 'position' => 'Legal Manager'],
        ['name' => 'Ir. Bambang Suryadi', 'email' => 'management@company.test', 'role' => 'management', 'division' => 'DIR', 'position' => 'Direktur Operasional'],
        ['name' => 'Tanuwijaya, Ak.', 'email' => 'auditor@company.test', 'role' => 'auditor', 'division' => 'FIN', 'position' => 'Internal Auditor'],
        ['name' => 'Vendor Demo - PT Maju Jaya', 'email' => 'vendor@company.test', 'role' => 'vendor', 'division' => null, 'position' => 'PIC Vendor'],
    ];

    public function run(): void
    {
        foreach ($this->users as $index => $userData) {
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Hash::make('password'),
                    'division_id' => $userData['division'] ? Division::where('code', $userData['division'])->value('id') : null,
                    'position' => $userData['position'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$userData['role']]);

            if ($userData['role'] === 'vendor') {
                $vendor = Vendor::firstOrCreate(
                    ['email' => 'vendor@company.test'],
                    [
                        'code' => 'VND-0001',
                        'company_name' => 'PT Maju Jaya Abadi',
                        'classification' => 'Kecil',
                        'business_field' => 'Perdagangan Umum & Perangkat IT',
                        'status' => 'approved',
                        'is_approved' => true,
                        'address' => 'Jl. Merdeka No. 10, Jakarta',
                        'city' => 'Jakarta',
                        'phone' => '021-5551234',
                        'email' => 'vendor@company.test',
                        'pic_name' => $userData['name'],
                        'pic_email' => 'vendor@company.test',
                        'bank_name' => 'Bank Central Asia',
                        'bank_account_no' => '1234567890',
                        'bank_account_name' => 'PT Maju Jaya Abadi',
                        'score' => 87.5,
                        'verified_at' => now(),
                    ]
                );

                $user->update(['vendor_id' => $vendor->id]);
            }
        }
    }
}
