<?php

namespace Database\Seeders;

use App\Models\Regulation;
use App\Models\RegulationVersion;
use App\Models\User;
use Illuminate\Database\Seeder;

class TataTertibRt05bSeeder extends Seeder
{
    public function run(): void
    {
        $creator = User::first();
        if (! $creator) {
            $this->command?->warn('Seeder dilewati: belum ada user di tabel users.');

            return;
        }

        $slug = 'tata-tertib-lingkungan-rt-05b-rw-02';
        $code = 'DRAFT-FINAL/TATIB/RT05B-RW02/2027';

        $content = [
            'doc_meta' => [
                'label_status' => 'DRAF FINAL',
                'judul_dokumen' => 'TATA TERTIB LINGKUNGAN RT 05B RW 02',
                'instansi_wilayah' => 'Perumahan Pesona Mandiri Desa Jeru, Kecamatan Turen, Kabupaten Malang',
                'ringkasan_lampiran' => 'Dokumen Induk — Nominal tarif, jadwal piket, klasifikasi status kavling, dan kesepakatan teknis vendor diatur dalam Lampiran/Keputusan terpisah',
                'tanggal_musyawarah_rujukan' => '2027-01-04',
                'catatan_ayat_kosong' => [
                    'BAB.II.PASAL.5.AYAT.2' => 'Kosong pada naskah sumber (dipertahankan sebagai placeholder untuk sinkronisasi penomoran).',
                    'BAB.IV.PASAL.9.AYAT.3' => 'Kosong pada naskah sumber (dipertahankan sebagai placeholder untuk sinkronisasi penomoran).',
                    'BAB.VI.PASAL.11.AYAT.3' => 'Kosong pada naskah sumber (dipertahankan sebagai placeholder untuk sinkronisasi penomoran).',
                    'BAB.VII.PASAL.14.AYAT.2' => 'Kosong pada naskah sumber (dipertahankan sebagai placeholder untuk sinkronisasi penomoran).',
                ],
            ],
            'chapters' => [
                [
                    'code' => 'BAB I',
                    'path' => 'BAB.I',
                    'title' => 'Administrasi Hunian & Tamu',
                    'articles' => [
                        [
                            'number' => 'Pasal 1',
                            'path' => 'BAB.I.PASAL.1',
                            'title' => 'Pendataan Hunian Warga',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'path' => 'BAB.I.PASAL.1.AYAT.1',
                                    'text' => 'Pengurus RT mendata seluruh penghuni di wilayah kerja RT 05B—baik pemilik, penyewa, maupun pihak lain atas mandat pemilik—menggunakan formulir resmi RT.',
                                ],
                                [
                                    'ayat' => 2,
                                    'path' => 'BAB.I.PASAL.1.AYAT.2',
                                    'text' => 'Kepala keluarga atau penanggung jawab kavling mengisi data dasar hunian dengan benar, dan untuk keperluan pencatatan lingkungan, koordinasi desa, atau keperluan lain atas konfirmasi pemilik dokumen, penyertaan salinan KK, KTP, serta Surat Nikah (bagi yang berkeluarga) mengikuti ketentuan proporsional dan penyesuaian yang diatur dalam Lampiran Penanganan & Retensi Dokumen Warga.',
                                ],
                                [
                                    'ayat' => 3,
                                    'path' => 'BAB.I.PASAL.1.AYAT.3',
                                    'text' => 'Tata cara penyimpanan, pengamanan luring (offline), pemberian watermark, tanda terima, pencatatan log akses, retensi, dan pemusnahan berkas diatur dalam Lampiran Penanganan & Retensi Dokumen Warga yang menjadi bagian tidak terpisahkan dari tata tertib ini.',
                                ],
                                [
                                    'ayat' => 4,
                                    'path' => 'BAB.I.PASAL.1.AYAT.4',
                                    'text' => 'Penundaan atau keberatan atas penyerahan dokumen (termasuk penyesuaian bagi penyewa maupun kavling kosong) dapat disampaikan kepada pengurus RT untuk ditindaklanjuti tanpa menghambat pendataan dasar.',
                                ],
                            ],
                        ],
                        [
                            'number' => 'Pasal 2',
                            'path' => 'BAB.I.PASAL.2',
                            'title' => 'Batas Jam Kunjungan Tamu',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'path' => 'BAB.I.PASAL.2.AYAT.1',
                                    'text' => 'Batas waktu berkunjung tamu reguler adalah pukul 22.00 WIB.',
                                ],
                                [
                                    'ayat' => 2,
                                    'path' => 'BAB.I.PASAL.2.AYAT.2',
                                    'text' => 'Tamu yang melewati batas tersebut meninggalkan area perumahan, kecuali dalam kondisi darurat atau acara keluarga yang telah diberitahukan sebelumnya.',
                                ],
                            ],
                        ],
                        [
                            'number' => 'Pasal 3',
                            'path' => 'BAB.I.PASAL.3',
                            'title' => 'Kewajiban Pelaporan Tamu',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'path' => 'BAB.I.PASAL.3.AYAT.1',
                                    'text' => 'Tamu yang pulang sebelum pukul 22.00 WIB tidak wajib dilaporkan.',
                                ],
                                [
                                    'ayat' => 2,
                                    'path' => 'BAB.I.PASAL.3.AYAT.2',
                                    'text' => 'Warga melapor kepada pengurus RT atau petugas pos bila ada tamu yang menginap atau melewati pukul 22.00 WIB.',
                                ],
                                [
                                    'ayat' => 3,
                                    'path' => 'BAB.I.PASAL.3.AYAT.3',
                                    'text' => 'Laporan mencantumkan hubungan tamu dengan penghuni, perkiraan durasi menginap atau jam kepulangan, serta keterangan singkat bila diperlukan untuk menjaga kepatutan lingkungan, tanpa menyimpan salinan identitas di pos maupun arsip harian.',
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'code' => 'BAB II',
                    'path' => 'BAB.II',
                    'title' => 'Keamanan, Pos Jaga & Ketertiban',
                    'articles' => [
                        [
                            'number' => 'Pasal 4',
                            'path' => 'BAB.II.PASAL.4',
                            'title' => 'Penyelenggaraan Pos Jaga & Petugas Keamanan',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'path' => 'BAB.II.PASAL.4.AYAT.1',
                                    'text' => 'Penjagaan pos lingkungan diatur melalui penugasan resmi pengurus RT dalam Keputusan/Surat Tugas terpisah (termasuk pembagian tugas, jam jaga, dan alur eskalasi).',
                                ],
                                [
                                    'ayat' => 2,
                                    'path' => 'BAB.II.PASAL.4.AYAT.2',
                                    'text' => 'Petugas mencatat tamu menginap atau kepulangan lewat pukul 22.00 WIB, memantau ketertiban jam tenang, serta melaporkan kejadian darurat kepada pengurus RT.',
                                ],
                                [
                                    'ayat' => 3,
                                    'path' => 'BAB.II.PASAL.4.AYAT.3',
                                    'text' => 'Pembiayaan honorarium dan operasional penjagaan mengacu pada pagu anggaran dan lampiran tarif hasil musyawarah warga.',
                                ],
                            ],
                        ],
                        [
                            'number' => 'Pasal 5',
                            'path' => 'BAB.II.PASAL.5',
                            'title' => 'Jam Tenang Lingkungan',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'path' => 'BAB.II.PASAL.5.AYAT.1',
                                    'text' => 'Jam tenang berlaku pukul 22.00 WIB hingga 04.00 WIB.',
                                ],
                                [
                                    'ayat' => 2,
                                    'path' => 'BAB.II.PASAL.5.AYAT.2',
                                    'text' => null,
                                    'is_placeholder' => true,
                                ],
                                [
                                    'ayat' => 3,
                                    'path' => 'BAB.II.PASAL.5.AYAT.3',
                                    'text' => 'Warga menghindari aktivitas yang menimbulkan kebisingan berlebih (musik keras, suara knalpot bising, atau pekerjaan pertukangan).',
                                ],
                            ],
                        ],
                        [
                            'number' => 'Pasal 6',
                            'path' => 'BAB.II.PASAL.6',
                            'title' => 'Kecepatan Kendaraan & Kegiatan Warga',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'path' => 'BAB.II.PASAL.6.AYAT.1',
                                    'text' => 'Kendaraan di dalam lingkungan menjaga batas kecepatan maksimal 15–20 km/jam, terutama di area yang ramai anak-anak.',
                                ],
                                [
                                    'ayat' => 2,
                                    'path' => 'BAB.II.PASAL.6.AYAT.2',
                                    'text' => 'Kegiatan yang memakai fasilitas umum atau badan jalan diberitahukan dan dimintakan izin kepada Ketua RT minimal 3 hari sebelumnya.',
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'code' => 'BAB III',
                    'path' => 'BAB.III',
                    'title' => 'Parkir & Penggunaan Jalan',
                    'articles' => [
                        [
                            'number' => 'Pasal 7',
                            'path' => 'BAB.III.PASAL.7',
                            'title' => 'Parkir Kendaraan',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'path' => 'BAB.III.PASAL.7.AYAT.1',
                                    'text' => 'Parkir sementara di bahu jalan tidak menutup akses keluar-masuk tetangga maupun jalur kendaraan darurat.',
                                ],
                            ],
                        ],
                        [
                            'number' => 'Pasal 8',
                            'path' => 'BAB.III.PASAL.8',
                            'title' => 'Penggunaan Badan Jalan',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'path' => 'BAB.III.PASAL.8.AYAT.1',
                                    'text' => 'Dilarang menyimpan barang pribadi, material bangunan, atau tanaman secara permanen di badan jalan yang mempersempit akses lingkungan.',
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'code' => 'BAB IV',
                    'path' => 'BAB.IV',
                    'title' => 'Kebersihan & Pengelolaan Sampah',
                    'articles' => [
                        [
                            'number' => 'Pasal 9',
                            'path' => 'BAB.IV.PASAL.9',
                            'title' => 'Pengelolaan Sampah & Layanan Angkut',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'path' => 'BAB.IV.PASAL.9.AYAT.1',
                                    'text' => 'Pengelolaan sampah rumah tangga dilaksanakan melalui vendor yang disepakati pengurus dan warga; detail tarif, jadwal pembayaran, mekanisme penagihan, dan kontrak layanan dituangkan dalam lampiran/kesepakatan terpisah.',
                                ],
                                [
                                    'ayat' => 2,
                                    'path' => 'BAB.IV.PASAL.9.AYAT.2',
                                    'text' => 'Iuran layanan angkut sampah rutin dikenakan secara proporsional kepada kavling berpenghuni aktif (pemilik, penyewa, atau penghuni tetap/berkelanjutan yang menghasilkan sampah rumah tangga), dan tidak dikenakan kepada kavling terjual yang belum ditempati/kosong selama tidak menggunakan layanan angkut rutin.',
                                ],
                                [
                                    'ayat' => 3,
                                    'path' => 'BAB.IV.PASAL.9.AYAT.3',
                                    'text' => null,
                                    'is_placeholder' => true,
                                ],
                                [
                                    'ayat' => 4,
                                    'path' => 'BAB.IV.PASAL.9.AYAT.4',
                                    'text' => 'Perubahan status kavling dari kosong menjadi berpenghuni aktif (atau sebaliknya) dilaporkan kepada Koordinator Blok atau Sekretaris RT paling lambat pada siklus penagihan berikutnya; sampah non-rutin, pembersihan berkala kavling kosong, maupun puing renovasi tidak termasuk paket angkut rutin dan diselesaikan secara mandiri atau melalui kesepakatan insidental.',
                                ],
                                [
                                    'ayat' => 5,
                                    'path' => 'BAB.IV.PASAL.9.AYAT.5',
                                    'text' => 'Warga menempatkan sampah dalam wadah tertutup (termasuk pemanfaatan wadah eksisting kavling) dan dilarang membuang sampah ke selokan, lahan kosong, atau fasilitas umum.',
                                ],
                                [
                                    'ayat' => 6,
                                    'path' => 'BAB.IV.PASAL.9.AYAT.6',
                                    'text' => 'Ketentuan teknis pengemasan (penggunaan kantong pelapis/kresek, pemilahan sampah basah/kering, dan frekuensi angkut) disesuaikan dengan kesepakatan teknis RT–vendor agar proporsional dengan ketersediaan wadah warga.',
                                ],
                                [
                                    'ayat' => 7,
                                    'path' => 'BAB.IV.PASAL.9.AYAT.7',
                                    'text' => 'Dilarang membakar sampah di area perumahan.',
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'code' => 'BAB V',
                    'path' => 'BAB.V',
                    'title' => 'Renovasi Rumah',
                    'articles' => [
                        [
                            'number' => 'Pasal 10',
                            'path' => 'BAB.V.PASAL.10',
                            'title' => 'Renovasi Rumah',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'path' => 'BAB.V.PASAL.10.AYAT.1',
                                    'text' => 'Warga yang merenovasi rumah memberitahukan pengurus RT serta tetangga terdekat (kiri, kanan, dan depan).',
                                ],
                                [
                                    'ayat' => 2,
                                    'path' => 'BAB.V.PASAL.10.AYAT.2',
                                    'text' => 'Jam kerja tukang dibatasi pukul 08.00 WIB hingga 17.00 WIB tanpa lembur malam yang bising, dengan pengaturan khusus pada hari Minggu atau hari besar nasional sesuai kesepakatan lingkungan, dan sisa material dibersihkan dari badan jalan.',
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'code' => 'BAB VI',
                    'path' => 'BAB.VI',
                    'title' => 'Iuran, Transparansi & Gotong Royong',
                    'articles' => [
                        [
                            'number' => 'Pasal 11',
                            'path' => 'BAB.VI.PASAL.11',
                            'title' => 'Iuran Rutin Lingkungan',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'path' => 'BAB.VI.PASAL.11.AYAT.1',
                                    'text' => 'Besaran, rincian komponen, dan tanggal mulai berlaku iuran bulanan ditetapkan melalui musyawarah warga dan dituangkan dalam Lampiran Tarif, Klasifikasi Kavling & Skema Iuran / Keputusan Pengurus yang terpisah dari naskah ini.',
                                ],
                                [
                                    'ayat' => 2,
                                    'path' => 'BAB.VI.PASAL.11.AYAT.2',
                                    'text' => 'Kewajiban iuran melekat pada kavling berdasarkan prinsip manfaat layanan: iuran keamanan kawasan (one gate system) dan proteksi dasar kawasan melekat pada seluruh kavling terjual (termasuk kavling kosong), sedangkan iuran layanan angkut sampah rutin mengikuti ketentuan kavling berpenghuni aktif sebagaimana Pasal 9.',
                                ],
                                [
                                    'ayat' => 3,
                                    'path' => 'BAB.VI.PASAL.11.AYAT.3',
                                    'text' => null,
                                    'is_placeholder' => true,
                                ],
                                [
                                    'ayat' => 4,
                                    'path' => 'BAB.VI.PASAL.11.AYAT.4',
                                    'text' => 'Pembayaran dilakukan melalui kanal resmi Bendahara RT dan dicatat dalam pembukuan kas RT yang terpisah dari rekening pribadi pengurus.',
                                ],
                                [
                                    'ayat' => 5,
                                    'path' => 'BAB.VI.PASAL.11.AYAT.5',
                                    'text' => 'Warga yang mengalami kendala ekonomi sementara dapat mengajukan penyesuaian atau penangguhan secara tertutup kepada pengurus RT.',
                                ],
                            ],
                        ],
                        [
                            'number' => 'Pasal 12',
                            'path' => 'BAB.VI.PASAL.12',
                            'title' => 'Dana Insidental & Pelaporan Kas',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'path' => 'BAB.VI.PASAL.12.AYAT.1',
                                    'text' => 'Pengumpulan dana di luar iuran rutin untuk kebutuhan khusus atau darurat memerlukan persetujuan forum/perwakilan warga.',
                                ],
                                [
                                    'ayat' => 2,
                                    'path' => 'BAB.VI.PASAL.12.AYAT.2',
                                    'text' => 'Pengurus RT menyampaikan rekapitulasi pemasukan, pengeluaran, dan saldo kas secara berkala kepada warga.',
                                ],
                            ],
                        ],
                        [
                            'number' => 'Pasal 13',
                            'path' => 'BAB.VI.PASAL.13',
                            'title' => 'Kerja Bakti & Rapat Warga',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'path' => 'BAB.VI.PASAL.13.AYAT.1',
                                    'text' => 'Warga berpartisipasi aktif dalam kerja bakti dan rapat rutin lingkungan sesuai jadwal yang ditetapkan pengurus.',
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'code' => 'BAB VII',
                    'path' => 'BAB.VII',
                    'title' => 'Penutup',
                    'articles' => [
                        [
                            'number' => 'Pasal 14',
                            'path' => 'BAB.VII.PASAL.14',
                            'title' => 'Evaluasi & Lampiran',
                            'paragraphs' => [
                                [
                                    'ayat' => 1,
                                    'path' => 'BAB.VII.PASAL.14.AYAT.1',
                                    'text' => 'Naskah ini bersifat dokumen induk dan dapat dievaluasi melalui forum warga.',
                                ],
                                [
                                    'ayat' => 2,
                                    'path' => 'BAB.VII.PASAL.14.AYAT.2',
                                    'text' => null,
                                    'is_placeholder' => true,
                                ],
                                [
                                    'ayat' => 3,
                                    'path' => 'BAB.VII.PASAL.14.AYAT.3',
                                    'text' => 'Lampiran operasional yang menyertai dan menjadi bagian pelengkap naskah ini meliputi:',
                                    'items' => [
                                        ['label' => '1', 'text' => 'Lampiran Penanganan & Retensi Dokumen Warga (termasuk formulir pendataan hunian, alur arsip luring, dan retensi/pemusnahan);'],
                                        ['label' => '2', 'text' => 'Lampiran Tarif, Klasifikasi Kavling & Skema Iuran (termasuk pagu anggaran dan batas status aktif/kosong/renovasi);'],
                                        ['label' => '3', 'text' => 'SK / Surat Tugas Petugas Keamanan; dan'],
                                        ['label' => '4', 'text' => 'Kesepakatan Teknis & Kontrak Vendor Sampah.'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $regulation = Regulation::firstOrCreate(
            ['slug' => $slug],
            [
                'code' => $code,
                'title' => 'Tata Tertib Lingkungan RT 05B RW 02',
                'category' => 'tata_tertib',
                'scope' => 'rt_05b',
                'summary' => 'Dokumen induk draf final menjelang Musyawarah Warga 4 Januari 2027. Tarif, jadwal piket, klasifikasi kavling, dan kontrak vendor diatur terpisah.',
                'status' => Regulation::STATUS_DELIBERATION,
                'is_locked_for_discussion' => true,
                'consultation_closes_at' => '2027-01-03 23:59:59',
                'created_by' => $creator->id,
                'updated_by' => $creator->id,
            ]
        );

        $canonical = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $hash = hash('sha256', (string) $canonical);

        $existingVersion = RegulationVersion::query()
            ->where('regulation_id', $regulation->id)
            ->where('version_label', 'v1.0-final-draft')
            ->first();

        if (! $existingVersion) {
            $nextNumber = (int) RegulationVersion::where('regulation_id', $regulation->id)->max('version_number') + 1;
            $version = RegulationVersion::create([
                'regulation_id' => $regulation->id,
                'version_number' => $nextNumber,
                'version_label' => 'v1.0-final-draft',
                'status' => $regulation->status,
                'source_type' => 'manual',
                'content_json' => $content,
                'content_hash' => $hash,
                'changelog_note' => 'Seed naskah DRAF FINAL Tata Tertib Lingkungan RT 05B RW 02 (BAB I–VII, Pasal 1–14).',
                'created_by' => $creator->id,
            ]);

            $regulation->update([
                'current_version_id' => $version->id,
                'updated_by' => $creator->id,
            ]);
        }
    }
}