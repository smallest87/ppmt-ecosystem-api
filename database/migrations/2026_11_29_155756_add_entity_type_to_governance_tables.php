<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom entity_type pada governance_role_definitions
        Schema::table('governance_role_definitions', function (Blueprint $table) {
            $table->enum('entity_type', ['system', 'formatur', 'paguyuban'])
                ->default('paguyuban')
                ->after('domain')
                ->index();
        });

        // 2. Tambah kolom entity_type pada user_governance_roles
        Schema::table('user_governance_roles', function (Blueprint $table) {
            $table->enum('entity_type', ['system', 'formatur', 'paguyuban'])
                ->default('paguyuban')
                ->after('role_code')
                ->index();
        });

        // 3. Tandai role domain 'system' yang sudah ada menjadi entity_type = 'system'
        DB::table('governance_role_definitions')
            ->where('domain', 'system')
            ->update(['entity_type' => 'system']);

        DB::table('user_governance_roles')
            ->whereIn('role_code', ['admin', 'operator_aplikasi'])
            ->update(['entity_type' => 'system']);

        // 4. Masukkan 4 role awal untuk entitas 'formatur' (Pra-Paguyuban)
        $now = now();
        $formaturRoles = [
            [
                'role_code' => 'koordinator_formatur',
                'label' => 'Koordinator Tim Formatur',
                'domain' => 'organization',
                'entity_type' => 'formatur',
                'domain_label' => 'Tim Formatur (Pra-Paguyuban)',
                'scope' => 'global',
                'appointed_by' => 'Admin Sistem (Mandat Tongkrongan / Awal)',
                'permissions' => json_encode([
                    'Menyusun dan mencabut anggota Tim Formatur (Sekretaris, Koordinator Zona, Koordinator Blok)',
                    'Mengakses Buku Induk Kavling seluruh blok untuk memantau progres pendataan & klaim akun warga',
                    'Mengesahkan klaim pendaftaran dan validasi penghuni di seluruh blok',
                ]),
                'restrictions' => json_encode([
                    'Tidak memiliki akses ke modul Kas Paguyuban maupun Iuran Sampah (belum terbentuk)',
                    'Tidak dapat menerbitkan keputusan mengikat atas nama Paguyuban definitif',
                    'Tertutup penuh dari angka mentah NIB SHM maupun NIK/KK terenkripsi warga',
                ]),
                'is_core' => true,
            ],
            [
                'role_code' => 'sekretaris_formatur',
                'label' => 'Sekretaris Tim Formatur',
                'domain' => 'organization',
                'entity_type' => 'formatur',
                'domain_label' => 'Tim Formatur (Pra-Paguyuban)',
                'scope' => 'global',
                'appointed_by' => 'Koordinator Tim Formatur',
                'permissions' => json_encode([
                    'Mengakses Buku Induk Kavling seluruh blok untuk merapikan hasil sensus dan pendataan warga',
                    'Ikut mengesahkan verifikasi penghuni pada kavling',
                ]),
                'restrictions' => json_encode([
                    'Tidak dapat mengangkat atau mencabut anggota Tim Formatur lain',
                    'Tidak memiliki akses ke modul keuangan maupun pengaturan sistem',
                    'Tertutup penuh dari angka mentah NIB SHM dan NIK/KK terenkripsi',
                ]),
                'is_core' => true,
            ],
            [
                'role_code' => 'korzona_formatur',
                'label' => 'Koordinator Zona (Formatur)',
                'domain' => 'organization',
                'entity_type' => 'formatur',
                'domain_label' => 'Tim Formatur (Pra-Paguyuban)',
                'scope' => 'zone',
                'appointed_by' => 'Koordinator Tim Formatur',
                'permissions' => json_encode([
                    'Mengesahkan klaim akun dan data penghuni khusus pada Zona yang ditugaskan',
                    'Melihat daftar hunian Buku Induk terbatas pada kavling di dalam Zonanya',
                ]),
                'restrictions' => json_encode([
                    'Dilarang mengakses data hunian di luar Zona tugasnya',
                    'Tidak memiliki akses ke keuangan maupun penetapan jabatan',
                    'Tertutup penuh dari angka mentah NIB SHM dan NIK/KK terenkripsi',
                ]),
                'is_core' => true,
            ],
            [
                'role_code' => 'korblok_formatur',
                'label' => 'Koordinator Blok (Formatur)',
                'domain' => 'organization',
                'entity_type' => 'formatur',
                'domain_label' => 'Tim Formatur (Pra-Paguyuban)',
                'scope' => 'block',
                'appointed_by' => 'Koordinator Tim Formatur',
                'permissions' => json_encode([
                    'Mengesahkan klaim akun dan data penghuni khusus pada Blok yang ditugaskan',
                    'Melihat daftar hunian Buku Induk terbatas pada kavling di dalam Bloknya',
                ]),
                'restrictions' => json_encode([
                    'Dilarang mengakses data hunian di luar Blok tugasnya',
                    'Tidak memiliki akses ke keuangan maupun penetapan jabatan',
                    'Tertutup penuh dari angka mentah NIB SHM dan NIK/KK terenkripsi',
                ]),
                'is_core' => true,
            ],
        ];

        foreach ($formaturRoles as $role) {
            DB::table('governance_role_definitions')->insert(array_merge($role, [
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        DB::table('governance_role_definitions')
            ->where('entity_type', 'formatur')
            ->delete();

        Schema::table('user_governance_roles', function (Blueprint $table) {
            $table->dropColumn('entity_type');
        });

        Schema::table('governance_role_definitions', function (Blueprint $table) {
            $table->dropColumn('entity_type');
        });
    }
};