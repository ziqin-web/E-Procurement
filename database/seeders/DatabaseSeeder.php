<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,      // 11 role + permission (hak akses sesuai PDF)
            MasterSeeder::class,    // divisi, kategori, master barang, anggaran, pengaturan
            UserSeeder::class,      // user untuk setiap role + vendor
            WorkflowSeeder::class,  // approval berjenjang berbasis nominal
            DemoSeeder::class,      // data demo pengadaan end-to-end
        ]);
    }
}
