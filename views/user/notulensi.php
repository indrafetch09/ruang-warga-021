<!doctype html>
<html lang="id">

<head>
    <?php $title = "Arsip Notulen Rapat - Ruang Warga 021";
    require base_path('views/partials/head.php'); ?>
</head>

<body class="bg-gray-50 flex flex-col min-h-screen">
    <!-- NAVBAR -->
    <?php require base_path('views/partials/navbar.php'); ?>

    <!-- HERO / HEADER BANNER -->
    <div class="bg-purple-900 text-white py-12 md:py-16 relative overflow-hidden">
        <div class="absolute inset-0 opacity-10 bg-[radial-gradient(#fff_1px,transparent_1px)] [background-size:16px_16px]"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="max-w-3xl">
                <h1 class="text-3xl md:text-5xl font-extrabold tracking-tight text-white mb-4">
                    Arsip Notulen Musyawarah
                </h1>
                <p class="text-base md:text-lg text-purple-200 leading-relaxed">
                    Transparansi dokumentasi hasil rapat, musyawarah warga, dan keputusan bersama pengurus RW 021.
                </p>
            </div>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="py-10 bg-white flex-1">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            <?php
            $currentSearch   = $search ?? ($_GET['q'] ?? '');
            $currentKategori = $kategori ?? ($_GET['kategori'] ?? '');
            $currentTahun    = (string)($tahun ?? ($_GET['tahun'] ?? ''));
            $availableYears  = !empty($tahunList) ? $tahunList : [date('Y')];
            $currentPage     = max(1, (int)($page ?? 1));
            $maxPages        = max(1, (int)($totalPages ?? 1));
            $buildPageUrl    = function ($p) use ($currentSearch, $currentKategori, $currentTahun) {
                $params = array_filter([
                    'q'        => $currentSearch,
                    'kategori' => $currentKategori,
                    'tahun'    => $currentTahun,
                    'page'     => $p > 1 ? $p : null,
                ]);
                return '/notulensi' . (!empty($params) ? '?' . http_build_query($params) : '');
            };
            ?>

            <!-- Filter & Search Bar (Method GET) -->
            <form action="/notulensi" method="GET" class="bg-white border border-gray-200 p-4 rounded-lg shadow-sm mb-10 flex flex-col md:flex-row gap-4 items-center justify-between">
                <div class="w-full md:w-1/2 relative">
                    <svg class="w-5 h-5 text-gray-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input type="text" name="q" value="<?= htmlspecialchars($currentSearch) ?>" placeholder="Cari judul atau kata kunci rapat..."
                        class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition text-sm" />
                </div>

                <div class="w-full md:w-auto flex gap-3">
                    <select name="kategori" onchange="this.form.submit()"
                        class="w-full md:w-auto px-4 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500 bg-white cursor-pointer">
                        <option value="">Semua Kategori</option>
                        <option value="rutin" <?= $currentKategori === 'rutin' ? 'selected' : '' ?>>Rapat Rutin</option>
                        <option value="khusus" <?= $currentKategori === 'khusus' ? 'selected' : '' ?>>Rapat Khusus</option>
                        <option value="laporan" <?= $currentKategori === 'laporan' ? 'selected' : '' ?>>Laporan Kas</option>
                    </select>

                    <select name="tahun" onchange="this.form.submit()"
                        class="w-full md:w-auto px-4 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500 bg-white cursor-pointer">
                        <option value="">Semua Tahun</option>
                        <?php foreach ($availableYears as $y): ?>
                            <option value="<?= htmlspecialchars((string)$y) ?>" <?= $currentTahun === (string)$y ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string)$y) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <!-- List of Notulensi -->
            <?php $listNotulensi = $notulensiList ?? []; ?>

            <?php if (empty($listNotulensi)): ?>
                <div class="py-16 text-center bg-gray-50 rounded-lg border border-dashed border-gray-300">
                    <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <h3 class="text-lg font-bold text-gray-800">Tidak ada arsip notulen ditemukan</h3>
                    <p class="text-sm text-gray-500 mt-1">Coba gunakan kata kunci lain atau ubah filter pencarian Anda.</p>
                </div>
            <?php else: ?>
                <div class="flex flex-col space-y-6">
                    <?php foreach ($listNotulensi as $item): ?>
                        <?php
                        $isObj = is_object($item);
                        $idVal = $isObj ? ($item->id ?? 1) : ($item['id'] ?? 1);
                        $tglVal = $isObj ? ($item->tanggal ?? 'now') : ($item['tanggal'] ?? 'now');
                        $dayVal = date('d', strtotime($tglVal));
                        $monthVal = date('M', strtotime($tglVal));
                        $yearVal = date('Y', strtotime($tglVal));
                        $katVal = $isObj ? ($item->kategori ?? 'rutin') : ($item['kategori'] ?? 'rutin');
                        $waktuVal = $isObj ? ($item->waktu_mulai ?? '') : ($item['waktu'] ?? '');
                        $judulVal = $isObj ? ($item->judul ?? '-') : ($item['judul'] ?? '-');
                        $ringkasanVal = $isObj ? ($item->hasil_pembahasan ?? $item->agenda ?? '') : ($item['ringkasan'] ?? '');

                        $badgeColor = match (strtolower($katVal)) {
                            'khusus' => 'text-purple-600 bg-purple-50',
                            'laporan' => 'text-amber-600 bg-amber-50',
                            default => 'text-emerald-600 bg-emerald-50',
                        };
                        $borderColor = match (strtolower($katVal)) {
                            'khusus' => 'border-l-purple-500',
                            'laporan' => 'border-l-amber-500',
                            default => 'border-l-emerald-500',
                        };
                        ?>
                        <div class="flex flex-col sm:flex-row gap-6 bg-white p-5 rounded-lg border border-gray-100 border-l-4 <?= $borderColor ?> hover:shadow-lg transition-all duration-300 group">
                            <!-- Tanggal Box -->
                            <div class="flex-shrink-0 w-24 flex flex-col rounded-lg overflow-hidden shadow-sm border border-purple-100">
                                <div class="bg-purple-100 py-2 flex flex-col items-center justify-center relative">
                                    <div class="absolute top-2 left-2 w-2 h-2 bg-purple-800 rounded-full"></div>
                                    <div class="absolute top-2 right-2 w-2 h-2 bg-purple-800 rounded-full"></div>
                                    <span class="text-2xl font-bold text-purple-800 mt-2"><?= htmlspecialchars($dayVal) ?></span>
                                    <span class="text-sm font-semibold text-purple-800 uppercase"><?= htmlspecialchars($monthVal) ?></span>
                                </div>
                                <div class="bg-purple-800 py-1.5 flex justify-center items-center">
                                    <span class="text-xs font-bold text-white tracking-widest"><?= htmlspecialchars($yearVal) ?></span>
                                </div>
                            </div>

                            <!-- Konten Notulensi -->
                            <div class="flex-1 flex flex-col justify-center">
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="text-xs font-semibold px-2.5 py-1 rounded-lg <?= $badgeColor ?>">
                                        <?= htmlspecialchars(ucfirst($katVal)) ?>
                                    </span>
                                    <?php if (!empty($waktuVal)): ?>
                                        <span class="text-xs text-gray-400 font-medium flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                            <?= htmlspecialchars($waktuVal) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <a href="/notulensi/detail?id=<?= $idVal ?>" class="inline-block">
                                    <h3 class="text-xl font-bold text-gray-900 group-hover:text-purple-600 transition-colors mb-2">
                                        <?= htmlspecialchars($judulVal) ?>
                                    </h3>
                                </a>

                                <p class="text-gray-600 text-sm leading-relaxed mb-4 line-clamp-2">
                                    <?= htmlspecialchars($ringkasanVal) ?>
                                </p>

                                <a href="/notulensi/detail?id=<?= $idVal ?>" class="text-sm font-bold text-purple-600 hover:text-purple-700 flex items-center gap-1 w-max">
                                    Baca Detail
                                    <span class="transform group-hover:translate-x-1 transition-transform">&rarr;</span>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination Dinamis -->
                <?php if ($maxPages > 1): ?>
                    <div class="mt-12 flex justify-center items-center gap-2">
                        <?php if ($currentPage > 1): ?>
                            <a href="<?= $buildPageUrl($currentPage - 1) ?>" class="w-10 h-10 flex items-center justify-center rounded-lg border border-gray-300 hover:bg-gray-50 text-gray-700 transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                                </svg>
                            </a>
                        <?php else: ?>
                            <span class="w-10 h-10 flex items-center justify-center rounded-lg border border-gray-200 text-gray-300 cursor-not-allowed">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                                </svg>
                            </span>
                        <?php endif; ?>

                        <?php for ($p = 1; $p <= $maxPages; $p++): ?>
                            <?php if ($p === $currentPage): ?>
                                <span class="w-10 h-10 flex items-center justify-center rounded-lg bg-purple-600 text-white font-bold shadow-md"><?= $p ?></span>
                            <?php else: ?>
                                <a href="<?= $buildPageUrl($p) ?>" class="w-10 h-10 flex items-center justify-center rounded-lg border border-gray-300 hover:bg-gray-50 text-gray-700 font-medium transition"><?= $p ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($currentPage < $maxPages): ?>
                            <a href="<?= $buildPageUrl($currentPage + 1) ?>" class="w-10 h-10 flex items-center justify-center rounded-lg border border-gray-300 hover:bg-gray-50 text-gray-700 transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                </svg>
                            </a>
                        <?php else: ?>
                            <span class="w-10 h-10 flex items-center justify-center rounded-lg border border-gray-200 text-gray-300 cursor-not-allowed">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                </svg>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

        </div>
    </div>

    <!-- FOOTER -->
    <?php require base_path('views/partials/footer.php'); ?>
</body>

</html>
