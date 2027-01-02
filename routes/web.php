<?php

use App\Http\Controllers\Api\V1\KeuanganWargaController;
use App\Http\Controllers\Api\V1\TimFormaturController;
use App\Models\Election;
use App\Models\Regulation;
use App\Models\UmkmStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Halaman Publik & Beranda Utama
Route::view('/', 'welcome')->name('home');
Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'register')->name('register');
Route::view('/dashboard', 'dashboard.index')->name('dashboard');
Route::view('/publikasi/berita', 'publikasi.berita')->name('publikasi.berita');
Route::view('/publikasi/pengumuman', 'publikasi.pengumuman')->name('publikasi.pengumuman');

// Redirect URL lama peta-kavling ke panel pengurus
Route::redirect('/peta-kavling', '/pengurus/peta-kavling', 301);

// Redirect permanen rute lama /tata-tertib ke /warga/tata-tertib
Route::redirect('/tata-tertib', '/warga/tata-tertib', 301);

// Transparansi Keuangan Warga (Ringkasan, APBRT, Arus Kas)
Route::prefix('keuangan')->name('keuangan.')->group(function () {
    Route::get('/', [KeuanganWargaController::class, 'index'])->name('index');
    Route::get('/apbrt', [KeuanganWargaController::class, 'apbrt'])->name('apbrt');
    Route::get('/arus-kas', [KeuanganWargaController::class, 'arusKas'])->name('arus-kas');
});

// Surat Suara Digital Langsung via Link Ajaib (Tanpa Wajib Login)
Route::get('/pemilihan/undangan/{token}', function (string $token) {
    return view('pemilihan.undangan', ['magicToken' => $token]);
})->where([
    'token' => '[A-Za-z0-9]+',
])->name('pemilihan.undangan');

// Pengaturan Modular (Hub + Sub-halaman Terfokus)
Route::prefix('pengaturan')->name('pengaturan.')->group(function () {
    Route::view('/', 'pengaturan.index')->name('index');
    Route::view('/akun', 'pengaturan.akun.index')->name('akun');
    Route::view('/hunian', 'pengaturan.hunian.index')->name('hunian');
    Route::view('/lapak', 'pengaturan.lapak.index')->name('lapak');
    Route::view('/wallet', 'pengaturan.wallet')->name('wallet');
});

// Halaman Publik Profil Kandidat Pemilihan (Tanpa Wajib Login)
Route::get('/pemilihan/kandidat', function (Request $request) {
    $elections = Election::query()
        ->withCount('candidates')
        ->orderByDesc('id')
        ->get(['id', 'title', 'status', 'starts_at', 'ends_at']);

    $requestedId = $request->query('election_id');

    $selectedElection = null;
    if ($requestedId !== null && $requestedId !== '' && ctype_digit((string) $requestedId)) {
        $selectedElection = Election::with('candidates')
            ->find((int) $requestedId);
    }

    if (! $selectedElection) {
        $selectedElection = Election::with('candidates')
            ->where('status', 'open')
            ->latest('id')
            ->first();
    }

    if (! $selectedElection) {
        $selectedElection = Election::with('candidates')
            ->latest('id')
            ->first();
    }

    $candidates = $selectedElection
        ? $selectedElection->candidates->sortBy('number')->values()
        : collect();

    $candidateNamesList = $candidates
        ->map(fn ($c) => "No. {$c->number} {$c->name}")
        ->implode(' • ');

    $pageTitle = $selectedElection
        ? "Calon Tetap — {$selectedElection->title}"
        : 'Profil Kandidat Pemilihan — PPMT';

    $ogTitle = $selectedElection
        ? "Kenali Kandidat: {$selectedElection->title}"
        : 'Profil Kandidat Pemilihan Warga PPMT';

    $ogDescription = $candidates->isNotEmpty()
        ? "Daftar calon tetap ({$candidates->count()} kandidat): {$candidateNamesList}."
        : 'Informasi profil, nomor urut, dan visi-misi calon pemilihan warga Perumahan Pesona Mandiri Turen.';

    // Thumbnail netral (bukan foto salah satu kandidat agar adil)
    $ogImage = url('/images/pemilihan-kandidat-banner.png');
    $ogUrl = $request->fullUrl();

    return view('pemilihan.kandidat', [
        'election' => $selectedElection,
        'elections' => $elections,
        'candidates' => $candidates,
        'pageTitle' => $pageTitle,
        'ogTitle' => $ogTitle,
        'ogDescription' => $ogDescription,
        'ogImage' => $ogImage,
        'ogUrl' => $ogUrl,
    ]);
})->name('pemilihan.kandidat');

Route::get('/pemilihan/daftar-pemilih-tetap', function (Request $request) {
    $elections = Election::query()
        ->orderByDesc('id')
        ->get(['id', 'title', 'status', 'starts_at', 'ends_at']);

    $requestedId = $request->query('election_id');
    $selectedElection = null;

    if ($requestedId !== null && $requestedId !== '' && ctype_digit((string) $requestedId)) {
        $selectedElection = Election::find((int) $requestedId);
    }

    if (! $selectedElection) {
        $selectedElection = Election::where('status', 'open')
            ->latest('id')
            ->first()
            ?? Election::latest('id')->first();
    }

    $dptEntries = collect();
    if ($selectedElection) {
        $dptEntries = \App\Models\ElectionUnitVoter::query()
            ->select('election_unit_voters.*')
            ->join('units', 'units.id', '=', 'election_unit_voters.unit_id')
            ->with([
                'unit:id,code,block,number,zone,occupancy_status,sort_order',
                'voterUser:id,name',
            ])
            ->where('election_unit_voters.election_id', $selectedElection->id)
            ->orderBy('units.id')
            ->get()
            ->map(function (\App\Models\ElectionUnitVoter $row) {
                $voterName = $row->voterUser?->name ?: 'Belum ditetapkan';

                return [
                    'unit_id' => $row->unit_id,
                    'unit_code' => $row->unit?->code ?? '-',
                    'block' => $row->unit?->block ?? '',
                    'voter_name' => $voterName,
                    'voting_mode' => $row->voting_mode ?? 'onsite',
                ];
            })
            ->values();
    }

    return view('pemilihan.daftar-pemilih-tetap', [
        'election' => $selectedElection,
        'elections' => $elections,
        'dptEntries' => $dptEntries,
    ]);
})->name('pemilihan.daftar-pemilih-tetap');

Route::view('/pemilihan/tata-tertib', 'pemilihan.tata-tertib')->name('pemilihan.tata-tertib');

Route::view('/pengurus/tata-tertib', 'pengurus.tata-tertib.index')
    ->name('pengurus.tata-tertib');

// Dashboard Live Data OBS (Tanpa Login) — mendukung fallback aktif/terbaru & eksplisit {election}
$renderLiveData = function (Request $request, ?Election $election = null) {
    $allowedScenes = [
        'dpt',
        'dpt-luring',
        'dpt-daring',
        'luring',
        'daring',
        'hadir',
        'hadir-total',
        'hadir-luring',
        'hadir-daring',
        'suara',
        'suara-masuk',
        'suara-sah',
        'suara-tidak-sah',
        'kandidat',
        'penghitungan',
        'partisipasi',
        'countdown',
        'ringkasan',
    ];
    $scene = in_array($request->query('s'), $allowedScenes, true)
        ? $request->query('s')
        : 'ringkasan';

    $bg = in_array($request->query('bg'), ['transparent', 'dark', 'light'], true)
        ? $request->query('bg')
        : 'transparent';

    $pos = in_array($request->query('pos'), ['center', 'top', 'bottom', 'left', 'right'], true)
        ? $request->query('pos')
        : 'center';

    $showLabel = $request->query('label', '1') !== '0';
    $interval = max(2, min(30, (int) $request->query('interval', 2)));
    $pad = max(0, min(64, (int) $request->query('pad', 12)));

    $electionId = $election?->id;
    if (! $electionId) {
        $reqId = $request->query('election_id');
        if ($reqId !== null && ctype_digit((string) $reqId)) {
            $electionId = (int) $reqId;
        }
    }

    return view('pemilihan.live-data', [
        'scene' => $scene,
        'bg' => $bg,
        'pos' => $pos,
        'showLabel' => $showLabel,
        'interval' => $interval,
        'pad' => $pad,
        'electionId' => $electionId,
        'candidateId' => ctype_digit((string) $request->query('candidate_id'))
            ? (int) $request->query('candidate_id')
            : null,
        'candidateNumber' => ctype_digit((string) $request->query('number'))
            ? (int) $request->query('number')
            : null,
    ]);
};

Route::get('/pemilihan/live-data', fn (Request $request) => $renderLiveData($request, null))
    ->name('pemilihan.live-data');

Route::get('/pemilihan/{election}/live-data', fn (Request $request, Election $election) => $renderLiveData($request, $election))
    ->where('election', '[0-9]+')
    ->name('pemilihan.live-data.election');

// Ruang Detail & Partisipasi Warga (Mockup Bertahap)
Route::prefix('warga')->name('warga.')->group(function () {
    Route::view('/pemilihan', 'warga.pemilihan')->name('pemilihan');
    Route::view('/', 'warga.index')->name('index');
    Route::redirect('/keuangan', '/keuangan', 301);
    Route::view('/wallet-iuran', 'warga.wallet-iuran')->name('wallet-iuran');

    Route::prefix('tata-tertib')->name('tata-tertib.')->group(function () {
        Route::get('/', function () {
            $regulations = Regulation::query()
                ->where('status', '!=', 'draft')
                ->with(['currentVersion:id,regulation_id,version_label,version_number'])
                ->withCount(['amendments', 'discussions'])
                ->orderByDesc('id')
                ->get();

            return view('tata-tertib.index', [
                'initialRegulations' => $regulations,
            ]);
        })->name('index');

        Route::view('/panduan', 'tata-tertib.panduan')->name('panduan');

        Route::get('/{slug}', function (string $slug) {
            $regulation = Regulation::query()
                ->where('slug', $slug)
                ->with(['currentVersion', 'versions'])
                ->withCount(['amendments', 'discussions'])
                ->first();

            return view('tata-tertib.show', [
                'slug' => $slug,
                'regulation' => $regulation,
            ]);
        })->name('show');

        Route::get('/{slug}/diskusi', function (string $slug) {
            $regulation = Regulation::query()
                ->where('slug', $slug)
                ->with(['currentVersion'])
                ->first();

            return view('tata-tertib.diskusi', [
                'slug' => $slug,
                'regulation' => $regulation,
            ]);
        })->name('diskusi');
    });
});

// Panel Pengurus Modular (Hub + Sub-halaman Terfokus)
Route::prefix('pengurus')->name('pengurus.')->group(function () {
    Route::view('/pemilihan', 'pengurus.pemilihan')->name('pemilihan');
    Route::view('/pemilihan/dpt', 'pengurus.pemilihan-dpt')->name('pemilihan.dpt');
    Route::view('/pemilihan/daftar-hadir', 'pengurus.pemilihan-daftar-hadir');
    Route::view('/', 'pengurus.index')->name('index');
    Route::view('/paguyuban', 'pengurus.paguyuban')->name('paguyuban');
    Route::view('/takmir', 'pengurus.takmir')->name('takmir');

    Route::get('/tim-formatur', TimFormaturController::class)->name('tim-formatur');

    Route::view('/aset', 'pengurus.aset')->name('aset');
    Route::view('/aspirasi', 'pengurus.aspirasi')->name('aspirasi');
    Route::view('/publikasi/berita', 'pengurus.publikasi.berita')->name('publikasi.berita');
    Route::view('/publikasi', 'pengurus.publikasi')->name('publikasi');
    Route::view('/kegiatan', 'pengurus.kegiatan-sumber-daya')->name('kegiatan');
    Route::view('/keuangan', 'pengurus.keuangan.index')->name('keuangan');
    Route::view('/keuangan/pagu-anggaran', 'pengurus.keuangan.pagu-anggaran')->name('keuangan.pagu-anggaran');
    Route::view('/keuangan/buku-besar', 'pengurus.keuangan.buku-besar')->name('keuangan.buku-besar');
    Route::view('/keuangan/postur-anggaran', 'pengurus.keuangan.postur-anggaran')->name('keuangan.postur-anggaran');
    Route::view('/keuangan/iuran-blok', 'pengurus.keuangan.iuran-blok')->name('keuangan.iuran-blok');
    Route::view('/takmir/aset', 'pengurus.takmir.aset')->name('takmir.aset');
    Route::view('/pasar-tetangga', 'pengurus.pasar-tetangga')->name('pasar-tetangga');
    Route::redirect('/buku-induk', '/pengurus/kependudukan', 301);
    Route::redirect('/demografi', '/pengurus/kependudukan/demografi', 301);
    Route::prefix('kependudukan')->name('kependudukan.')->group(function () {
        Route::view('/', 'pengurus.kependudukan.index')->name('index');
        Route::view('/pendaftaran-jabatan', 'pengurus.kependudukan.pendaftaran-jabatan')
            ->name('pendaftaran-jabatan');
        Route::view('/demografi', 'pengurus.kependudukan.demografi')
            ->name('demografi');
    });
    Route::view('/peta-kavling', 'siteplan')->name('siteplan');
    Route::view('/hak-akses', 'pengurus.hak-akses')->name('hak-akses');
    Route::view('/pemadupadanan-kontak', 'admin-wa-contacts')->name('wa-contacts');
    Route::view('/log-aktivitas', 'pengurus.log-aktivitas.index')->name('log-aktivitas.index');
});
Route::redirect('/admin', '/pengurus');

// Komunitas, Agenda & Pasar Tetangga
Route::prefix('komunitas')->group(function () {
    Route::view('/', 'komunitas.index')->name('komunitas');
    Route::view('/aspirasi', 'komunitas.aspirasi')->name('komunitas.aspirasi');
    Route::view('/agenda', 'komunitas.agenda')->name('komunitas.agenda');
    Route::view('/pasar-tetangga', 'komunitas.pasar-tetangga.index')->name('komunitas.pasar-tetangga');
    Route::view('/my-ppmt', 'komunitas.my-ppmt')->name('komunitas.my-ppmt');

    // Sharable Deep Link Produk / Jasa Pasar Tetangga (dengan Open Graph Preview WhatsApp)
    Route::get('/pasar-tetangga/p/{store}/{itemId}', function (int $store, string $itemId) {
        $storeModel = UmkmStore::query()
            ->with(['unit:id,code', 'owner:id,name', 'owner.profile:user_id,display_name,privacy_settings'])
            ->where('id', $store)
            ->where('is_suspended', false)
            ->first();

        $sharedItem = null;

        if ($storeModel) {
            $ownerProfile = $storeModel->owner?->profile;
            $privacy = $ownerProfile?->privacy_settings ?? [];
            $showFullName = (bool) ($privacy['show_full_name'] ?? false);
            $publicOwnerName = $ownerProfile?->display_name
                ?: ($showFullName ? $storeModel->owner?->name : explode(' ', trim((string) $storeModel->owner?->name))[0]);

            $catalog = is_array($storeModel->catalog_items) ? $storeModel->catalog_items : [];
            $foundProduct = null;
            $foundKey = $itemId;

            if ($itemId !== 'store') {
                foreach ($catalog as $idx => $prod) {
                    $currentKey = (string) ($prod['id'] ?? $idx);
                    if ($currentKey === $itemId) {
                        $foundProduct = $prod;
                        $foundKey = $currentKey;
                        break;
                    }
                }
            }

            if ($foundProduct) {
                $priceNum = (float) ($foundProduct['price'] ?? 0);
                $sharedItem = [
                    'id' => "live-{$storeModel->id}-{$foundKey}",
                    'storeId' => $storeModel->id,
                    'itemKey' => $foundKey,
                    'name' => $foundProduct['name'] ?? $storeModel->store_name,
                    'category' => $foundProduct['category'] ?? $storeModel->category ?? 'lainnya',
                    'badgeType' => $foundProduct['badge_type'] ?? ($storeModel->status === 'open_po' ? 'po' : 'ready'),
                    'numericPrice' => $priceNum,
                    'unitNote' => $foundProduct['unit_note'] ?? '',
                    'unitCode' => $storeModel->unit?->code ?? 'PPMT',
                    'storeName' => $storeModel->store_name,
                    'ownerName' => $publicOwnerName ?: 'Warga PPMT',
                    'storeStatus' => $storeModel->status === 'closed' ? 'closed' : 'open',
                    'operatingHours' => $storeModel->operating_hours ?? '',
                    'isFeatured' => (bool) $storeModel->is_currently_featured,
                    'isAvailable' => ($foundProduct['is_available'] ?? true) !== false,
                    'deliveryTag' => $foundProduct['delivery_tag'] ?? '',
                    'imageUrl' => $foundProduct['image_url'] ?? '',
                    'description' => $foundProduct['description'] ?? $storeModel->description ?? '',
                ];
            } elseif ($itemId === 'store' || empty($catalog)) {
                $catCode = $storeModel->category ?? 'lainnya';
                $sharedItem = [
                    'id' => "store-{$storeModel->id}",
                    'storeId' => $storeModel->id,
                    'itemKey' => 'store',
                    'name' => $storeModel->store_name,
                    'category' => $catCode,
                    'badgeType' => $storeModel->status === 'open_po' ? 'po' : ($catCode === 'jasa' ? 'service' : ($catCode === 'pinjam_alat' ? 'loan' : 'ready')),
                    'numericPrice' => 0,
                    'unitNote' => 'Lapak Usaha Warga',
                    'unitCode' => $storeModel->unit?->code ?? 'PPMT',
                    'storeName' => $storeModel->store_name,
                    'ownerName' => $publicOwnerName ?: 'Warga PPMT',
                    'storeStatus' => $storeModel->status === 'closed' ? 'closed' : 'open',
                    'operatingHours' => $storeModel->operating_hours ?? '',
                    'isFeatured' => (bool) $storeModel->is_currently_featured,
                    'isAvailable' => true,
                    'deliveryTag' => '',
                    'imageUrl' => '',
                    'description' => $storeModel->description ?? '',
                ];
            }
        }

        return view('komunitas.pasar-tetangga.index', [
            'sharedItem' => $sharedItem,
        ]);
    })->where([
        'store' => '[0-9]+',
        'itemId' => '[A-Za-z0-9\-_]+',
    ])->name('komunitas.pasar-tetangga.item');
});

// Redirect permanen rute lama /agenda ke /komunitas/agenda (meneruskan query string)
Route::get('/agenda', function (Request $request) {
    $query = $request->getQueryString();

    return redirect('/komunitas/agenda' . ($query ? '?' . $query : ''), 301);
});

// Permalink Berita Warga: /berita/{slug}
Route::get('/berita/{slug}', function (string $slug) {
    return view('news.show', ['slug' => $slug]);
});

// Redirect permanen permalink lama /berita/YYYY/MM/DD/slug ke /berita/slug
Route::get('/berita/{year}/{month}/{day}/{slug}', function (string $year, string $month, string $day, string $slug) {
    return redirect()->route('news.show', ['slug' => $slug], 301);
})->where([
    'year'  => '\d{4}',
    'month' => '\d{2}',
    'day'   => '\d{2}',
    'slug'  => '[A-Za-z0-9\-]+',
]);

Route::get('/pemilihan/{election}/penghitungan-suara', function (int $election) {
    $electionModel = Election::with('candidates')->findOrFail($election);

    return view('pemilihan.penghitungan-suara', [
        'election' => $electionModel,
    ]);
})->where('election', '[0-9]+')->name('pemilihan.penghitungan-suara');

Route::get('/pemilihan/{election}/obs-penghitungan', function (Request $request, Election $election) use ($renderLiveData) {
    $request->query->set('s', 'penghitungan');

    return $renderLiveData($request, $election);
})->where('election', '[0-9]+')->name('pemilihan.obs-penghitungan');