<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /** Hak akses per modul — dipakai untuk RBAC. */
    protected array $permissions = [
        // Sistem
        'manage-system' => ['super_admin'],
        'manage-users' => ['super_admin'],
        'view-audit-log' => ['super_admin', 'auditor'],
        'manage-master-data' => ['super_admin', 'procurement_officer'],
        'backup-database' => ['super_admin'],

        // Perencanaan & PR
        'manage-planning' => ['super_admin', 'procurement_officer', 'procurement_manager', 'management'],
        'view-planning' => ['super_admin', 'procurement_officer', 'procurement_manager', 'management', 'auditor', 'finance'],
        'submit-pr' => ['super_admin', 'requester', 'procurement_officer'],
        'view-pr' => ['super_admin', 'requester', 'procurement_officer', 'procurement_manager', 'management', 'finance', 'auditor', 'legal'],

        // Approval
        'approve-documents' => ['super_admin', 'procurement_manager', 'management', 'finance', 'legal'],
        'manage-delegations' => ['super_admin', 'procurement_manager', 'management'],

        // Vendor
        'manage-vendors' => ['super_admin', 'procurement_officer', 'procurement_manager'],
        'verify-vendors' => ['super_admin', 'procurement_manager'],
        'blacklist-vendors' => ['super_admin', 'procurement_manager', 'management'],
        'view-vendors' => ['super_admin', 'procurement_officer', 'procurement_manager', 'management', 'tender_committee', 'auditor'],

        // Sourcing & tender
        'manage-rfq' => ['super_admin', 'procurement_officer', 'procurement_manager'],
        'manage-tender' => ['super_admin', 'procurement_officer', 'procurement_manager', 'tender_committee'],
        'evaluate-bids' => ['super_admin', 'procurement_officer', 'procurement_manager', 'tender_committee'],
        'award-vendor' => ['super_admin', 'procurement_manager', 'management', 'tender_committee'],

        // PO & kontrak
        'manage-po' => ['super_admin', 'procurement_officer', 'procurement_manager'],
        'view-po' => ['super_admin', 'procurement_officer', 'procurement_manager', 'management', 'finance', 'legal', 'warehouse', 'auditor'],
        'manage-contract' => ['super_admin', 'legal', 'procurement_manager', 'procurement_officer'],
        'view-contract' => ['super_admin', 'legal', 'procurement_manager', 'management', 'finance', 'auditor'],

        // Penerimaan
        'receive-goods' => ['super_admin', 'warehouse', 'procurement_officer'],
        'verify-receipt' => ['super_admin', 'procurement_officer', 'procurement_manager'],

        // Keuangan
        'manage-invoice' => ['super_admin', 'finance', 'procurement_manager'],
        'approve-payment' => ['super_admin', 'finance', 'management'],
        'view-invoice' => ['super_admin', 'finance', 'procurement_manager', 'management', 'auditor', 'legal'],

        // Performa & laporan
        'assess-vendors' => ['super_admin', 'procurement_officer', 'procurement_manager', 'management'],
        'view-reports' => ['super_admin', 'procurement_manager', 'management', 'finance', 'auditor'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->permissions as $permission => $roles) {
            Permission::findOrCreate($permission, 'web');
        }

        $roleDescriptions = [
            'super_admin' => 'Konfigurasi sistem, user, master data, workflow',
            'requester' => 'Pengajuan kebutuhan (PR)',
            'procurement_officer' => 'Proses pengadaan (RFQ, tender, PO)',
            'procurement_manager' => 'Pengawasan dan persetujuan',
            'tender_committee' => 'Pelaksanaan dan evaluasi tender',
            'finance' => 'Anggaran, invoice dan pembayaran',
            'warehouse' => 'Penerimaan barang',
            'legal' => 'Pengelolaan kontrak',
            'management' => 'Dashboard dan persetujuan tinggi',
            'auditor' => 'Monitoring dan audit',
            'vendor' => 'Vendor portal (akses terbatas)',
        ];

        foreach ($roleDescriptions as $role => $description) {
            $newRole = Role::findOrCreate($role, 'web');

            if ($role !== 'vendor') {
                $permissions = array_keys(array_filter($this->permissions, fn ($assigned) => in_array($role, $assigned, true)));
                $newRole->syncPermissions($permissions);
            } else {
                $newRole->syncPermissions(['view-vendors']);
            }
        }

        \App\Models\Setting::set('roles_description', json_encode($roleDescriptions), 'json', 'system');
    }
}
