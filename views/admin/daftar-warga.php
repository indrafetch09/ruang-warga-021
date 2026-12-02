<!doctype html>
<html lang="id">

<head>
    <?php $title = "Data Penduduk - Dasbor Pengurus RW 021";
    require base_path('views/partials/head.php'); ?>
</head>

<body class="bg-gray-50 flex flex-col min-h-screen text-gray-800">
    <!-- ADMIN HEADER -->
    <?php require base_path('views/partials/admin-header.php'); ?>

    <!-- WRAPPER SIDEBAR & MAIN CONTENT -->
    <div class="flex flex-1 max-w-[1400px] w-full mx-auto relative">
        <?php require base_path('views/partials/admin-sidebar.php'); ?>

        <main class="flex-1 w-full min-w-0 p-4 sm:p-6 lg:p-8 space-y-6">

            <?php
            // Role & Wilayah Pengurus
            $isRw = $user->isRw();
            $isRt = $user->isRt();
            $assignedRt = (int)($user->getRtAssigned() ?? 1);

            // Helper Ambil Properti Object / Array secara aman
            $getVal = function ($item, $key, $default = '-') {
                if (is_object($item)) return $item->$key ?? $default;
                if (is_array($item)) return $item[$key] ?? $default;
                return $default;
            };

            // Mapping Label & Badge Status Keluarga
            $formatStatusKeluarga = function ($status) {
                return match (strtolower((string)$status)) {
                    'kepala_keluarga' => ['label' => 'Kepala Keluarga', 'class' => 'bg-purple-100 text-purple-800 border-purple-200'],
                    'istri'           => ['label' => 'Istri', 'class' => 'bg-rose-100 text-rose-800 border-rose-200'],
                    'anak'            => ['label' => 'Anak', 'class' => 'bg-sky-100 text-sky-800 border-sky-200'],
                    'orang_tua'       => ['label' => 'Orang Tua / Mertua', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
                    default           => ['label' => 'Famili Lain', 'class' => 'bg-gray-100 text-gray-700 border-gray-200'],
                };
            };

            // Helper Format Alamat Pintar
            $formatAlamat = function ($blok, $nomor) {
                $b = trim((string)$blok);
                $n = trim((string)$nomor);

                if (empty($b) || $b === '-') {
                    return (!empty($n) && $n !== '-') ? 'No. ' . $n : '-';
                }

                if (preg_match('/^(?:JL|JALAN|GG|GANG|KOMP|KOMPLEK|KAV|KAVLING|PERUM)\b/i', $b)) {
                    return (!empty($n) && $n !== '-') ? "{$b} No. {$n}" : $b;
                }

                if (stripos($b, 'blok') === 0) {
                    return (!empty($n) && $n !== '-') ? "{$b} No. {$n}" : $b;
                }

                return (!empty($n) && $n !== '-') ? "Blok {$b} No. {$n}" : "Blok {$b}";
            };

            // Helper Convert Item ke Array Murni untuk JSON Modal Detail
            $toArray = function ($item) use ($getVal, $formatAlamat) {
                $blok  = $getVal($item, 'blok', '-');
                $nomor = $getVal($item, 'nomor', '-');
                $tgl   = $getVal($item, 'tanggal_lahir', '');

                return [
                    'id'                => $getVal($item, 'id', ''),
                    'nama'              => $getVal($item, 'nama', ''),
                    'nik_readable'      => $getVal($item, 'nik_readable', '***ENCRYPTED***'),
                    'nik_masked'        => $getVal($item, 'nik_masked', '***'),
                    'nik_kk_readable'   => $getVal($item, 'nik_kk_readable', '-'),
                    'tempat_lahir'      => $getVal($item, 'tempat_lahir', '-'),
                    'tanggal_lahir'     => $tgl ? tanggal_indo($tgl) : '-',
                    'jenis_kelamin'     => $getVal($item, 'jenis_kelamin', '-'),
                    'rt'                => $getVal($item, 'rt', 1),
                    'blok'              => $blok,
                    'nomor'             => $nomor,
                    'alamat_formatted'  => $formatAlamat($blok, $nomor),
                    'agama'             => $getVal($item, 'agama', '-'),
                    'pekerjaan'         => $getVal($item, 'pekerjaan', '-'),
                    'status_keluarga'   => $getVal($item, 'status_keluarga', 'famili_lain'),
                    'status_verifikasi' => $getVal($item, 'status_verifikasi', 'verified'),
                ];
            };

            $listWarga = $wargaList ?? [];
            $listPending = $pendingList ?? [];
            ?>

            <!-- PAGE HEADER & ACTION BUTTONS -->
            <div class="bg-white p-6 rounded-2xl border border-purple-100 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <h1 class="text-2xl md:text-3xl font-extrabold text-gray-900 tracking-tight">
                            Data <span class="text-purple-600">Penduduk</span>
                        </h1>
                        <?php if ($isRw): ?>
                            <span class="px-3 py-1 bg-purple-100 text-purple-700 font-bold text-xs rounded-full border border-purple-200">
                                Akses RW (Semua RT)
                            </span>
                        <?php else: ?>
                            <span class="px-3 py-1 bg-emerald-100 text-emerald-800 font-bold text-xs rounded-full border border-emerald-200">
                                Wilayah RT <?= sprintf('%02d', $assignedRt) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <p class="text-xs text-gray-500">
                        <?= $isRw ? 'Direktori data seluruh Kepala Keluarga (KK) dan warga terdaftar di RW 021.' : 'Direktori data warga terdaftar khusus di lingkungan RT ' . sprintf('%02d', $assignedRt) . '.' ?>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="openImportModal()" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition shadow-md flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        Import Excel (CSV)
                    </button>

                    <a href="/admin/warga/create" class="px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl text-xs transition shadow-md flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Tambah Warga Baru
                    </a>
                </div>
            </div>

            <!-- FLASH MESSAGE NOTIFICATION -->
            <?php require base_path('views/partials/flash.php'); ?>

            <!-- PRIVACY ALERT BANNER -->
            <div class="p-4 bg-sky-50 border border-sky-100 rounded-xl flex gap-3 items-start">
                <div class="mt-0.5 text-sky-500 flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div class="text-xs text-sky-800 leading-relaxed">
                    <strong class="font-bold">Keamanan & Privasi Data Warga:</strong>
                    NIK Warga dan NIK Kepala Keluarga dienkripsi secara ketat di basis data. Sebagai pengurus terautentikasi, Anda dapat meninjau rincian lengkap melalui ikon <span class="font-bold underline">mata (Detail)</span> di setiap baris.
                </div>
            </div>

            <!-- TABS SWITCHER -->
            <div class="flex border-b border-gray-200 gap-2">
                <button id="tab-verified-btn" onclick="switchTab('verified')" class="px-5 py-3 text-sm font-bold border-b-2 border-purple-600 text-purple-600 flex items-center gap-2 transition">
                    <span>Warga Terverifikasi</span>
                    <span class="px-2 py-0.5 text-xs bg-purple-100 text-purple-700 rounded-full font-extrabold"><?= count($listWarga) ?></span>
                </button>
                <button id="tab-pending-btn" onclick="switchTab('pending')" class="px-5 py-3 text-sm font-bold border-b-2 border-transparent text-gray-500 hover:text-purple-600 flex items-center gap-2 transition">
                    <span>Menunggu Persetujuan</span>
                    <?php if (count($listPending) > 0): ?>
                        <span class="px-2 py-0.5 text-xs bg-amber-100 text-amber-800 rounded-full font-extrabold animate-pulse"><?= count($listPending) ?></span>
                    <?php else: ?>
                        <span class="px-2 py-0.5 text-xs bg-gray-100 text-gray-600 rounded-full font-bold">0</span>
                    <?php endif; ?>
                </button>
            </div>

            <!-- TOOLBAR FILTER REALTIME -->
            <div class="flex flex-col md:flex-row justify-between items-center gap-4 bg-white p-4 rounded-xl border border-gray-100 shadow-sm">
                <div class="w-full md:w-1/2 relative">
                    <svg class="w-5 h-5 text-gray-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input type="text" id="searchInput" onkeyup="filterWargaRealtime()" placeholder="Ketik nama, NIK, blok, atau nomor rumah..." class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 transition text-sm font-medium" />
                </div>

                <div class="w-full md:w-auto flex flex-col sm:flex-row gap-3">
                    <select id="rtFilterSelect" onchange="filterWargaRealtime()" <?= $isRt ? 'disabled' : '' ?> class="w-full sm:w-auto px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg text-sm font-semibold text-gray-700 focus:outline-none focus:ring-2 focus:ring-purple-500 cursor-pointer">
                        <?php if ($isRw): ?>
                            <option value="">Semua Wilayah RT</option>
                            <?php for ($i = 1; $i <= 10; $i++): ?>
                                <option value="<?= $i ?>">RT <?= sprintf('%02d', $i) ?></option>
                            <?php endfor; ?>
                        <?php else: ?>
                            <option value="<?= $assignedRt ?>">RT <?= sprintf('%02d', $assignedRt) ?> (Wilayah Anda)</option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>

            <!-- TAB 1: TABEL WARGA TERVERIFIKASI -->
            <div id="tab-verified-content" class="space-y-6">
                <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
                    <?php if (empty($listWarga)): ?>
                        <div class="p-12 text-center">
                            <div class="w-16 h-16 bg-purple-50 text-purple-600 rounded-full flex items-center justify-center mx-auto mb-3">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                            </div>
                            <h3 class="text-base font-bold text-gray-800">Tidak ada data warga terverifikasi</h3>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse whitespace-nowrap">
                                <thead>
                                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-gray-500 font-bold">
                                        <th class="px-6 py-4">No</th>
                                        <th class="px-6 py-4">Nama Warga</th>
                                        <th class="px-6 py-4">Status Keluarga</th>
                                        <th class="px-6 py-4">Alamat Rumah</th>
                                        <th class="px-6 py-4 text-center">RT</th>
                                        <th class="px-6 py-4 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                                    <?php $no = 1;
                                    foreach ($listWarga as $w): ?>
                                        <?php
                                        $wArr = $toArray($w);
                                        $skInfo = $formatStatusKeluarga($wArr['status_keluarga']);
                                        $detailJson = htmlspecialchars(json_encode($wArr), ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <tr class="warga-row hover:bg-purple-50/40 transition-colors" data-rt="<?= (int)$wArr['rt'] ?>">
                                            <td class="px-6 py-4 font-medium text-gray-400 row-number"><?= $no++ ?></td>
                                            <td class="px-6 py-4 font-bold text-gray-900">
                                                <?= htmlspecialchars($wArr['nama']) ?>
                                                <span class="block text-[11px] text-gray-400 font-normal">NIK: <?= htmlspecialchars($wArr['nik_readable']) ?></span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span class="px-2.5 py-1 font-bold text-xs rounded-full border <?= $skInfo['class'] ?>">
                                                    <?= htmlspecialchars($skInfo['label']) ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 font-medium">
                                                <?= htmlspecialchars($wArr['alamat_formatted']) ?>
                                            </td>
                                            <td class="px-6 py-4 text-center font-bold text-purple-700">
                                                RT <?= sprintf('%02d', $wArr['rt']) ?>
                                            </td>
                                            <td class="px-6 py-4 text-center">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <button type="button" data-detail-warga="<?= $detailJson ?>" class="p-1.5 bg-purple-50 text-purple-700 border border-purple-200 hover:bg-purple-100 rounded-lg transition cursor-pointer" title="Detail Warga" aria-label="Detail Warga">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                        </svg>
                                                    </button>
                                                    <a href="/admin/warga/edit?id=<?= $wArr['id'] ?>" class="p-1.5 bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 rounded-lg transition" title="Edit Warga" aria-label="Edit Warga">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                        </svg>
                                                    </a>
                                                    <?php if ($isRw): ?>
                                                        <form action="/admin/warga/delete" method="POST" class="inline" onsubmit="return confirm('Hapus permanen data warga <?= htmlspecialchars(addslashes($wArr['nama'])) ?>?')">
                                                            <?= \Core\Csrf::field() ?>
                                                            <input type="hidden" name="id" value="<?= $wArr['id'] ?>">
                                                            <button type="submit" class="p-1.5 bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 rounded-lg transition cursor-pointer" title="Hapus Warga" aria-label="Hapus Warga">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                                </svg>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="emptyVerifiedState" class="hidden">
                                        <td colspan="6" class="p-8 text-center text-gray-400 font-medium">
                                            Tidak ada data warga yang cocok dengan pencarian.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TAB 2: TABEL MENUNGGU PERSETUJUAN -->
            <div id="tab-pending-content" class="space-y-6 hidden">
                <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
                    <div class="p-4 bg-amber-50 border-b border-amber-100 flex items-center justify-between">
                        <span class="text-xs font-bold text-amber-900 uppercase tracking-wider">
                            Daftar Pengajuan Warga Baru (Perlu Verifikasi / ACC RW)
                        </span>
                        <?php if ($isRw): ?>
                            <span class="text-xs text-amber-700 font-semibold">Anda memiliki hak akses untuk ACC data</span>
                        <?php else: ?>
                            <span class="text-xs text-amber-700 font-semibold">Menunggu tinjauan & persetujuan Pengurus RW</span>
                        <?php endif; ?>
                    </div>

                    <?php if (empty($listPending)): ?>
                        <div class="p-12 text-center">
                            <div class="w-16 h-16 bg-emerald-50 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-3">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </div>
                            <h3 class="text-base font-bold text-gray-800">Tidak ada pengajuan pending</h3>
                            <p class="text-xs text-gray-500 mt-1">Semua data warga yang diajukan telah diverifikasi.</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse whitespace-nowrap">
                                <thead>
                                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-gray-500 font-bold">
                                        <th class="px-6 py-4">Nama Warga</th>
                                        <th class="px-6 py-4">Status Keluarga</th>
                                        <th class="px-6 py-4">Alamat Rumah</th>
                                        <th class="px-6 py-4 text-center">RT</th>
                                        <th class="px-6 py-4 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                                    <?php foreach ($listPending as $pw): ?>
                                        <?php
                                        $pwArr = $toArray($pw);
                                        $skInfo = $formatStatusKeluarga($pwArr['status_keluarga']);
                                        $detailPendingJson = htmlspecialchars(json_encode($pwArr), ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <tr class="warga-row hover:bg-amber-50/30 transition-colors" data-rt="<?= (int)$pwArr['rt'] ?>">
                                            <td class="px-6 py-4 font-bold text-gray-900">
                                                <?= htmlspecialchars($pwArr['nama']) ?>
                                                <span class="block text-[11px] text-gray-400 font-normal">NIK: <?= htmlspecialchars($pwArr['nik_readable']) ?></span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span class="px-2.5 py-1 font-bold text-xs rounded-full border <?= $skInfo['class'] ?>">
                                                    <?= htmlspecialchars($skInfo['label']) ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 font-medium">
                                                <?= htmlspecialchars($pwArr['alamat_formatted']) ?>
                                            </td>
                                            <td class="px-6 py-4 text-center font-bold text-purple-700">
                                                RT <?= sprintf('%02d', $pwArr['rt']) ?>
                                            </td>
                                            <td class="px-6 py-4 text-center">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <button type="button" data-detail-warga="<?= $detailPendingJson ?>" class="p-1.5 bg-purple-50 text-purple-700 border border-purple-200 hover:bg-purple-100 rounded-lg transition cursor-pointer" title="Detail Warga" aria-label="Detail Warga">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                        </svg>
                                                    </button>

                                                    <?php if ($isRw): ?>
                                                        <form action="/admin/warga/approve" method="POST" class="inline">
                                                            <?= \Core\Csrf::field() ?>
                                                            <input type="hidden" name="warga_id" value="<?= $pwArr['id'] ?>">
                                                            <button type="submit" class="p-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 rounded-lg transition cursor-pointer" title="Setujui (ACC)" aria-label="Setujui (ACC)" onclick="return confirm('Setujui (ACC) pengajuan warga ini?')">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                                </svg>
                                                            </button>
                                                        </form>

                                                        <form action="/admin/warga/reject" method="POST" class="inline">
                                                            <?= \Core\Csrf::field() ?>
                                                            <input type="hidden" name="warga_id" value="<?= $pwArr['id'] ?>">
                                                            <button type="submit" class="p-1.5 bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 rounded-lg transition cursor-pointer" title="Tolak" aria-label="Tolak" onclick="return confirm('Tolak pengajuan warga ini?')">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                                </svg>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form action="/admin/warga/delete" method="POST" class="inline" onsubmit="return confirm('Batalkan dan hapus pengajuan warga ini?')">
                                                            <?= \Core\Csrf::field() ?>
                                                            <input type="hidden" name="id" value="<?= $pwArr['id'] ?>">
                                                            <button type="submit" class="p-1.5 bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 rounded-lg transition cursor-pointer" title="Batalkan Pengajuan">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                                </svg>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="emptyPendingState" class="hidden">
                                        <td colspan="5" class="p-8 text-center text-gray-400 font-medium">
                                            Tidak ada pengajuan warga yang cocok dengan pencarian.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>

    <!-- MODAL IMPORT DATA WARGA DARI EXCEL/CSV -->
    <div id="importModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden flex flex-col">
            <div class="px-6 py-4 bg-emerald-700 text-white flex justify-between items-center">
                <h3 class="text-base font-bold flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    Import Data Warga dari File Excel
                </h3>
                <button type="button" onclick="closeImportModal()" class="text-white/80 hover:text-white text-2xl font-bold">&times;</button>
            </div>

            <form action="/admin/warga/import" method="POST" enctype="multipart/form-data" class="p-6 space-y-5 text-sm">
                <?= \Core\Csrf::field() ?>

                <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl space-y-2">
                    <p class="text-xs font-bold text-emerald-950">Gunakan format template yang telah disediakan:</p>
                    <p class="text-[11px] text-emerald-800 leading-relaxed">
                        Unduh file template, isi data warga di Excel, lalu simpan (<em>Save As</em>) dengan format <strong>CSV (Comma Delimited)</strong>.
                    </p>
                    <a href="/admin/warga/template" class="inline-flex items-center gap-1.5 text-xs font-extrabold text-emerald-700 hover:text-emerald-900 underline mt-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Unduh Template File Excel (.CSV)
                    </a>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Pilih File CSV / Excel Warga</label>
                    <input type="file" name="file_import" accept=".csv" required class="w-full px-3 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer" />
                </div>

                <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                    <button type="button" onclick="closeImportModal()" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs rounded-xl transition">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-md transition flex items-center gap-1.5">
                        Proses Import Data
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL POPUP DETAIL WARGA -->
    <div id="detailModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden flex flex-col">
            <div class="px-6 py-4 bg-purple-700 text-white flex justify-between items-center">
                <h3 class="text-lg font-bold">Rincian Data Kependudukan</h3>
                <button type="button" onclick="closeDetailModal()" class="text-white/80 hover:text-white text-2xl font-bold">&times;</button>
            </div>

            <div class="p-6 space-y-4 text-sm text-gray-700">
                <div class="grid grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl border border-gray-100">
                    <div>
                        <span class="text-xs text-gray-400 font-bold uppercase block">Nama Lengkap</span>
                        <p id="m-nama" class="font-bold text-gray-900 text-base">-</p>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 font-bold uppercase block">Status Verifikasi</span>
                        <p id="m-status-verifikasi" class="font-bold text-purple-700">-</p>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="flex justify-between border-b border-gray-100 pb-2">
                        <span class="text-gray-500 font-medium">NIK Warga:</span>
                        <span id="m-nik" class="font-bold text-gray-900">-</span>
                    </div>
                    <div class="flex justify-between border-b border-gray-100 pb-2">
                        <span class="text-gray-500 font-medium">NIK Kepala Keluarga:</span>
                        <span id="m-nik-kk" class="font-bold text-gray-900">-</span>
                    </div>
                    <div class="flex justify-between border-b border-gray-100 pb-2">
                        <span class="text-gray-500 font-medium">Hubungan Keluarga:</span>
                        <span id="m-status-keluarga" class="font-bold text-purple-700">-</span>
                    </div>
                    <div class="flex justify-between border-b border-gray-100 pb-2">
                        <span class="text-gray-500 font-medium">Tempat / Tanggal Lahir:</span>
                        <span id="m-ttl" class="font-bold text-gray-900">-</span>
                    </div>
                    <div class="flex justify-between border-b border-gray-100 pb-2">
                        <span class="text-gray-500 font-medium">Jenis Kelamin:</span>
                        <span id="m-jk" class="font-bold text-gray-900">-</span>
                    </div>
                    <div class="flex justify-between border-b border-gray-100 pb-2">
                        <span class="text-gray-500 font-medium">Alamat Domisili:</span>
                        <span id="m-alamat" class="font-bold text-gray-900">-</span>
                    </div>
                    <div class="flex justify-between border-b border-gray-100 pb-2">
                        <span class="text-gray-500 font-medium">Wilayah RT:</span>
                        <span id="m-rt" class="font-bold text-purple-700">-</span>
                    </div>
                    <div class="flex justify-between border-b border-gray-100 pb-2">
                        <span class="text-gray-500 font-medium">Agama / Pekerjaan:</span>
                        <span id="m-agama-pekerjaan" class="font-bold text-gray-900">-</span>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end">
                <button type="button" onclick="closeDetailModal()" class="px-5 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold text-xs rounded-xl transition">
                    Tutup Detail
                </button>
            </div>
        </div>
    </div>

    <!-- SCRIPT TERPUSAT -->
    <script src="/script.js"></script>
</body>

</html>
