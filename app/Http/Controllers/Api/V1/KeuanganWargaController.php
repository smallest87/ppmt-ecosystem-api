<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BudgetPlan;
use App\Models\BudgetPosition;
use App\Models\BudgetPositionItem;
use App\Models\InKindContribution;
use App\Models\LedgerEntry;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class KeuanganWargaController extends Controller
{
    private const HANDOVER_START_DATE = '2026-12-01';

    public function index(Request $request): View
    {
        $now = CarbonImmutable::now();
        $tahun = (int) $request->query('tahun', (int) $now->format('Y'));
        $bulanAktif = $now->format('Y-m');
        $handoverStart = $this->handoverStart();

        $plan = $this->findPlanForYear($tahun);
        $trend = $this->buildRollingHandoverTrend($now, 6);

        $entriesSinceHandover = LedgerEntry::query()
            ->where('realized_at', '>=', $handoverStart)
            ->orderBy('realized_at')
            ->orderBy('id')
            ->get(['id', 'budget_position_id', 'type', 'amount', 'reference_code', 'description', 'realized_at']);

        $saldoKas = (int) $entriesSinceHandover->sum(
            fn (LedgerEntry $e) => $e->type === 'income' ? (int) $e->amount : -(int) $e->amount
        );

        $masukBulanIni = (int) $entriesSinceHandover
            ->filter(fn (LedgerEntry $e) => $e->type === 'income' && $e->realized_at?->format('Y-m') === $bulanAktif)
            ->sum('amount');

        $keluarBulanIni = (int) $entriesSinceHandover
            ->filter(fn (LedgerEntry $e) => $e->type === 'expense' && $e->realized_at?->format('Y-m') === $bulanAktif)
            ->sum('amount');

        $totalPaguBelanja = 0;
        $totalRealisasiBelanja = 0;

        if ($plan) {
            $expensePositions = $plan->positions->where('type', '!=', 'income');
            $totalPaguBelanja = (int) $expensePositions
                ->filter(fn (BudgetPosition $p) => ! (bool) $p->is_non_target)
                ->sum(fn (BudgetPosition $p) => $p->effective_pagu);
            $totalRealisasiBelanja = (int) $expensePositions
                ->sum(fn (BudgetPosition $p) => $p->total_realized);
        }

        $serapanPersen = $totalPaguBelanja > 0
            ? min(100, (int) round(($totalRealisasiBelanja / $totalPaguBelanja) * 100))
            : 0;

        $transaksiTerbaru = LedgerEntry::query()
            ->with('position:id,name')
            ->where('realized_at', '>=', $handoverStart)
            ->orderByDesc('realized_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (LedgerEntry $e) => [
                'tanggal' => $e->realized_at?->format('Y-m-d') ?? '-',
                'tipe' => $e->type === 'income' ? 'masuk' : 'keluar',
                'uraian' => $e->description,
                'nominal' => (int) $e->amount,
            ])
            ->values()
            ->all();

        return view('keuangan.index', [
            'periode' => $tahun === 2026 ? 'Des 2026' : (string) $tahun,
            'handover_start' => self::HANDOVER_START_DATE,
            'ringkasan' => [
                'saldo_kas' => $saldoKas,
                'masuk_bulan_ini' => $masukBulanIni,
                'keluar_bulan_ini' => $keluarBulanIni,
                'serapan_apbrt_persen' => $serapanPersen,
            ],
            'trend' => $trend,
            'transaksi_terbaru' => $transaksiTerbaru,
        ]);
    }

    public function apbrt(Request $request): View
    {
        $tahun = (int) $request->query('tahun', (int) now()->format('Y'));
        $plan = $this->findPlanForYear($tahun);
        $trend = $this->buildYearTrendFromHandover($tahun);

        $estimasiPendapatan = 0;
        $realisasiPendapatan = 0;
        $paguBelanja = 0;
        $realisasiBelanja = 0;
        $posAnggaran = [];

        if ($plan) {
            $incomePositions = $plan->positions->where('type', 'income');
            $expensePositions = $plan->positions->where('type', '!=', 'income');

            $estimasiPendapatan = (int) $incomePositions
                ->filter(fn (BudgetPosition $p) => ! (bool) $p->is_non_target)
                ->sum(fn (BudgetPosition $p) => $p->effective_pagu);

            $realisasiPendapatan = (int) $incomePositions
                ->sum(fn (BudgetPosition $p) => $p->total_income_realized);

            $paguBelanja = (int) $expensePositions
                ->filter(fn (BudgetPosition $p) => ! (bool) $p->is_non_target)
                ->sum(fn (BudgetPosition $p) => $p->effective_pagu);

            $realisasiBelanja = (int) $expensePositions
                ->sum(fn (BudgetPosition $p) => $p->total_realized);

            $posAnggaran = $expensePositions->values()->map(function (BudgetPosition $pos, int $idx) {
                $kode = $pos->reference_code ?: sprintf('POS-%02d', $idx + 1);
                $items = $pos->items->map(fn (BudgetPositionItem $item) => [
                    'nama' => $item->name,
                    'pagu' => (int) ($item->amount ?? 0),
                    'realisasi' => (int) $item->total_realized,
                ])->values()->all();

                return [
                    'kode' => $kode,
                    'nama' => $pos->name,
                    'pagu' => (int) $pos->effective_pagu,
                    'realisasi' => (int) $pos->total_realized,
                    'items' => $items,
                ];
            })->all();
        }

        // Ambil kontribusi non-kas (in-kind / donasi warga) secara terpisah dari saldo kas riil
        $startOfYear = CarbonImmutable::create($tahun, 1, 1)->startOfYear();
        $effectiveStart = $startOfYear->lessThan($this->handoverStart())
            ? $this->handoverStart()
            : $startOfYear;
        $endOfYear = $startOfYear->endOfYear();

        $inKindRaw = InKindContribution::query()
            ->with(['position:id,name', 'item:id,name'])
            ->whereBetween('paid_at', [$effectiveStart->toDateString(), $endOfYear->toDateString()])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();

        $inKindTotal = (int) $inKindRaw->sum('estimated_amount');
        $inKindEntries = $inKindRaw->map(function (InKindContribution $row) {
            $typeLabel = match ($row->contribution_type) {
                'direct_payment' => 'Pembayaran Langsung',
                'goods' => 'Barang / Material',
                'loan_valuation' => 'Pinjaman / Fasilitas',
                default => 'Non-Kas',
            };

            return [
                'tanggal' => $row->paid_at?->format('Y-m-d') ?? '-',
                'donatur' => $row->donor_name,
                'blok' => $row->donor_unit_code ?: null,
                'jenis' => $typeLabel,
                'pos' => $row->position?->name ?? 'Umum',
                'item' => $row->item?->name ?? null,
                'nominal' => (int) $row->estimated_amount,
                'catatan' => $row->notes,
            ];
        })->values()->all();

        return view('keuangan.apbrt', [
            'tahun' => $tahun,
            'handover_start' => self::HANDOVER_START_DATE,
            'estimasi_pendapatan' => $estimasiPendapatan,
            'realisasi_pendapatan' => $realisasiPendapatan,
            'pagu_belanja' => $paguBelanja,
            'realisasi_belanja' => $realisasiBelanja,
            'trend' => $trend,
            'pos_anggaran' => $posAnggaran,
            'in_kind_total' => $inKindTotal,
            'in_kind_count' => $inKindRaw->count(),
            'in_kind_entries' => $inKindEntries,
        ]);
    }

    public function arusKas(Request $request): View
    {
        $tahun = (int) $request->query('tahun', (int) now()->format('Y'));
        $bulan = (string) $request->query('bulan', 'all');
        $tipe = (string) $request->query('tipe', 'all');
        $handoverStart = $this->handoverStart();

        $entriesChronological = LedgerEntry::query()
            ->with('position:id,name,reference_code')
            ->where('realized_at', '>=', $handoverStart)
            ->orderBy('realized_at')
            ->orderBy('id')
            ->get();

        $runningBalance = 0;
        $rowsWithBalance = collect();

        foreach ($entriesChronological as $entry) {
            $amount = (int) $entry->amount;
            $runningBalance += $entry->type === 'income' ? $amount : -$amount;

            $date = $entry->realized_at;
            $entryYear = $date ? (int) $date->format('Y') : null;
            $entryMonth = $date ? $date->format('m') : null;
            $mappedType = $entry->type === 'income' ? 'masuk' : 'keluar';

            $rowsWithBalance->push([
                'year' => $entryYear,
                'month' => $entryMonth,
                'tanggal' => $date?->format('Y-m-d') ?? '-',
                'kode' => $entry->reference_code ?: ('KAS-' . $entry->id),
                'tipe' => $mappedType,
                'pos' => $entry->position?->reference_code ?: ($entry->position?->name ?: 'Umum'),
                'uraian' => $entry->description,
                'nominal' => $amount,
                'saldo' => $runningBalance,
            ]);
        }

        $filtered = $rowsWithBalance
            ->filter(function (array $row) use ($tahun, $bulan, $tipe): bool {
                if ($row['year'] !== $tahun) {
                    return false;
                }
                if ($bulan !== 'all' && $row['month'] !== $bulan) {
                    return false;
                }
                if ($tipe !== 'all' && $row['tipe'] !== $tipe) {
                    return false;
                }

                return true;
            })
            ->sortByDesc('tanggal')
            ->values()
            ->all();

        return view('keuangan.arus-kas', [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'tipe' => $tipe,
            'handover_start' => self::HANDOVER_START_DATE,
            'trend' => $this->buildYearTrendFromHandover($tahun),
            'mutasi' => $filtered,
        ]);
    }

    private function handoverStart(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', self::HANDOVER_START_DATE)->startOfDay();
    }

    private function findPlanForYear(int $tahun): ?BudgetPlan
    {
        $plans = BudgetPlan::query()
            ->with([
                'positions' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
                'positions.items' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
                'positions.ledgerEntries' => fn ($q) => $q->where('realized_at', '>=', $this->handoverStart()),
                'positions.items.ledgerEntries' => fn ($q) => $q->where('realized_at', '>=', $this->handoverStart()),
            ])
            ->where('period_month', 'like', $tahun . '-%')
            ->orderByDesc('period_month')
            ->get();

        if ($plans->isEmpty()) {
            return null;
        }

        $mergedPositions = new Collection();
        foreach ($plans as $plan) {
            foreach ($plan->positions as $pos) {
                $mergedPositions->push($pos);
            }
        }

        $basePlan = $plans->first();
        $basePlan->setRelation('positions', $mergedPositions);

        return $basePlan;
    }

    private function buildRollingHandoverTrend(CarbonImmutable $anchor, int $monthsCount = 6): array
    {
        $handoverStart = $this->handoverStart();
        $firstMonth = $handoverStart->startOfMonth();
        $endMonth = $anchor->startOfMonth();

        $cursor = $firstMonth;
        $months = [];
        while ($cursor->lessThanOrEqualTo($endMonth) && count($months) < $monthsCount) {
            $months[] = $cursor;
            $cursor = $cursor->addMonth();
        }

        if (count($months) < $monthsCount) {
            for ($i = count($months); $i < $monthsCount; $i++) {
                $months[] = $firstMonth->addMonths($i);
            }
        }

        $entries = LedgerEntry::query()
            ->where('realized_at', '>=', $handoverStart)
            ->get(['type', 'amount', 'realized_at']);

        $grouped = $entries->groupBy(fn (LedgerEntry $e) => $e->realized_at?->format('Y-m') ?? '');

        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $labels = [];
        $masuk = [];
        $keluar = [];
        $saldo = [];
        $running = 0;

        foreach ($months as $month) {
            $key = $month->format('Y-m');
            $bucket = $grouped->get($key, collect());
            $mMasuk = (int) $bucket->where('type', 'income')->sum('amount');
            $mKeluar = (int) $bucket->where('type', 'expense')->sum('amount');
            $running += ($mMasuk - $mKeluar);

            $labels[] = $monthNames[(int) $month->format('n')] . ' ' . $month->format('y');
            $masuk[] = $mMasuk;
            $keluar[] = $mKeluar;
            $saldo[] = $running;
        }

        return [
            'labels' => $labels,
            'masuk' => $masuk,
            'keluar' => $keluar,
            'saldo' => $saldo,
        ];
    }

    private function buildYearTrendFromHandover(int $tahun): array
    {
        $handoverStart = $this->handoverStart();
        $startOfYear = CarbonImmutable::create($tahun, 1, 1)->startOfYear();
        $effectiveStart = $startOfYear->lessThan($handoverStart) ? $handoverStart : $startOfYear;
        $endOfYear = $startOfYear->endOfYear();

        $priorEntries = LedgerEntry::query()
            ->where('realized_at', '>=', $handoverStart)
            ->where('realized_at', '<', $effectiveStart)
            ->get(['type', 'amount']);

        $openingSaldo = (int) $priorEntries->sum(
            fn (LedgerEntry $e) => $e->type === 'income' ? (int) $e->amount : -(int) $e->amount
        );

        $yearEntries = LedgerEntry::query()
            ->whereBetween('realized_at', [$effectiveStart, $endOfYear])
            ->get(['type', 'amount', 'realized_at']);

        $grouped = $yearEntries->groupBy(
            fn (LedgerEntry $e) => (int) ($e->realized_at?->format('n') ?? 0)
        );

        $monthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $startMonth = $tahun === (int) $handoverStart->format('Y')
            ? (int) $handoverStart->format('n')
            : 1;

        $labels = [];
        $masuk = [];
        $keluar = [];
        $saldo = [];
        $running = $openingSaldo;

        for ($m = $startMonth; $m <= 12; $m++) {
            $bucket = $grouped->get($m, collect());
            $mMasuk = (int) $bucket->where('type', 'income')->sum('amount');
            $mKeluar = (int) $bucket->where('type', 'expense')->sum('amount');
            $running += ($mMasuk - $mKeluar);

            $labels[] = $monthNames[$m];
            $masuk[] = $mMasuk;
            $keluar[] = $mKeluar;
            $saldo[] = $running;
        }

        return [
            'labels' => $labels,
            'masuk' => $masuk,
            'keluar' => $keluar,
            'saldo' => $saldo,
        ];
    }
}