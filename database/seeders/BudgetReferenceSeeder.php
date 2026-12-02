<?php

namespace Database\Seeders;

use App\Models\BudgetReferencePosition;
use Illuminate\Database\Seeder;

class BudgetReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $references = [
            [
                'code' => 'ref_operasional',
                'name' => 'Operasional Lingkungan',
                'purpose' => 'Rincian tagihan rutin fasilitas & penerangan bersama lingkungan.',
                'suggested_amount' => 1650000,
                'sort_order' => 1,
                'sub_items' => [
                    [
                        'item_code' => 'listrik_masjid',
                        'name' => 'Tagihan Listrik Masjid',
                        'note' => 'Beban listrik bulanan masjid/mushola lingkungan',
                        'suggested_amount' => 650000,
                        'sort_order' => 1,
                    ],
                    [
                        'item_code' => 'pdam_masjid',
                        'name' => 'Tagihan PDAM Masjid',
                        'note' => 'Tagihan air bersih rutin untuk wudu & kebersihan masjid',
                        'suggested_amount' => 350000,
                        'sort_order' => 2,
                    ],
                    [
                        'item_code' => 'listrik_pju',
                        'name' => 'Tagihan Listrik PJU',
                        'note' => 'Tagihan listrik penerangan jalan umum / lampu lingkungan',
                        'suggested_amount' => 650000,
                        'sort_order' => 3,
                    ],
                ],
            ],
            [
                'code' => 'ref_pemeliharaan',
                'name' => 'Pemeliharaan Fasilitas, Keamanan & Kebersihan',
                'purpose' => 'Perawatan fasos, dukungan keamanan lingkungan, dan kebersihan bersama.',
                'suggested_amount' => 13500000,
                'sort_order' => 2,
                'sub_items' => [],
            ],
            [
                'code' => 'ref_cadangan',
                'name' => 'Cadangan Tak Terduga',
                'purpose' => 'Dana penyangga kebutuhan mendesak lingkungan sesuai ketentuan TATIB.',
                'suggested_amount' => 4500000,
                'sort_order' => 3,
                'sub_items' => [],
            ],
        ];

        foreach ($references as $ref) {
            $subItems = $ref['sub_items'] ?? [];
            unset($ref['sub_items']);

            $position = BudgetReferencePosition::updateOrCreate(
                ['code' => $ref['code']],
                $ref
            );

            $position->items()->delete();
            foreach ($subItems as $sub) {
                $position->items()->create($sub);
            }
        }
    }
}