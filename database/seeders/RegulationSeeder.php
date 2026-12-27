<?php

namespace Database\Seeders;

use App\Models\Regulation;
use App\Models\RegulationVersion;
use App\Models\User;
use Illuminate\Database\Seeder;

class RegulationSeeder extends Seeder
{
    public function run(): void
    {
        $creator = User::first();
        if (! $creator) {
            $this->command?->warn('Seeder dilewati: belum ada user di tabel users.');
            return;
        }

        $content = [
            'doc_meta' => [
                'nomor_dokumen' => '01/TATIB/RT05B-RW02/I/2027',
                'tanggal_penetapan' => '2027-01-04',
                'unit_lingkungan' => 'RT.05B RW.02 Perumahan Pesona Mandiri',
            ],
            'chapters' => [
                [
                    'code' => 'BAB I',
                    'title' => 'Ketentuan Umum',
                    'articles' => [
                        [
                            'number' => 'Pasal 1',
                            'title' => 'Pengertian',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'text' => 'Dalam Peraturan Tata Tertib ini yang dimaksud dengan:',
                                    'items' => [
                                        ['label' => 'a', 'text' => 'Lingkungan adalah kawasan hunian RT.05B RW.02 Perumahan Pesona Mandiri, Desa Jeru, Kecamatan Turen, Kabupaten Malang;'],
                                        ['label' => 'b', 'text' => 'Warga adalah pemilik, penghuni tetap, maupun pengontrak kavling yang terdaftar;'],
                                        ['label' => 'c', 'text' => 'Pengurus adalah susunan Pengurus RT.05B RW.02 yang ditetapkan sesuai mekanisme warga.'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'code' => 'BAB II',
                    'title' => 'Keamanan dan Ketertiban',
                    'articles' => [
                        [
                            'number' => 'Pasal 2',
                            'title' => 'Ronda dan Akses Lingkungan',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'text' => 'Penjagaan keamanan dapat dilaksanakan melalui petugas jaga dan/atau ronda warga terjadwal.',
                                    'items' => [
                                        ['label' => '1', 'text' => 'Jadwal ronda disusun oleh Seksi Keamanan dan Ketertiban;'],
                                        ['label' => '2', 'text' => 'Perubahan teknis penugasan dituangkan dalam Surat Keputusan Pengurus.'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $regulation = Regulation::firstOrCreate(
            ['slug' => 'tata-tertib-lingkungan-rt-05b'],
            [
                'code' => '01/TATIB/RT05B-RW02/I/2027',
                'title' => 'Tata Tertib Kehidupan Bermasyarakat, Keamanan & Kebersihan',
                'category' => 'tata_tertib',
                'scope' => 'rt_05b',
                'summary' => 'Rancangan pra-aturan menjelang Musyawarah Warga 4 Januari 2027.',
                'status' => Regulation::STATUS_PUBLIC_CONSULTATION,
                'consultation_opens_at' => now(),
                'consultation_closes_at' => '2027-01-03 23:59:59',
                'created_by' => $creator->id,
                'updated_by' => $creator->id,
            ]
        );

        if (! $regulation->current_version_id) {
            $canonical = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $version = RegulationVersion::create([
                'regulation_id' => $regulation->id,
                'version_number' => 1,
                'version_label' => 'v1.0-draft',
                'status' => Regulation::STATUS_PUBLIC_CONSULTATION,
                'source_type' => 'manual',
                'content_json' => $content,
                'content_hash' => hash('sha256', (string) $canonical),
                'changelog_note' => 'Draf awal hasil penyusunan pengurus untuk pembahasan warga.',
                'created_by' => $creator->id,
            ]);

            $regulation->update(['current_version_id' => $version->id]);
        }
    }
}