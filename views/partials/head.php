<?php
$protocol   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host       = $_SERVER['HTTP_HOST'] ?? 'rw021bojongnangka.id';
$uri        = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
$currentUrl = $protocol . $host . $uri;

// 1. Deteksi otomatis halaman Admin / Login agar tidak terindeks Google
$isPrivate = str_starts_with($uri, '/admin') || in_array($uri, ['/dashboard', '/login'], true);

// 2. Pemetaan SEO terpusat berdasarkan route publik (tidak perlu ubah view satu-satu)
$seoMap = [
    '/' => [
        'title' => 'Ruang Warga 021 - Portal Resmi RW 021 Dasana Indah Bojong Nangka',
        'desc'  => 'Portal resmi sistem informasi, papan pengumuman, layanan administrasi, arsip notulensi, dan kegiatan warga RW 021 Dasana Indah, Bojong Nangka, Kelapa Dua, Tangerang.',
    ],
    '/tentang-kami' => [
        'title' => 'Tentang Kami & Jadwal Kegiatan - Ruang Warga 021',
        'desc'  => 'Profil wilayah RW 021 Dasana Indah Bojong Nangka beserta jadwal kegiatan rutin mingguan dan bulanan warga.',
    ],
    '/pengurus-rw' => [
        'title' => 'Struktur Pengurus RW 021 - Ruang Warga 021',
        'desc'  => 'Daftar susunan pengurus aktif RW 021 dan ketua RT di lingkungan Dasana Indah, Kelurahan Bojong Nangka.',
    ],
    '/layanan' => [
        'title' => 'Layanan Administrasi Warga - Ruang Warga 021',
        'desc'  => 'Panduan persyaratan dan prosedur pengurusan surat pengantar RT/RW serta layanan administrasi warga RW 021.',
    ],
    '/tps' => [
        'title' => 'Informasi TPS & Pengelolaan Sampah - Ruang Warga 021',
        'desc'  => 'Jadwal pengangkutan sampah dan informasi Tempat Pengelolaan Sampah (TPS) lingkungan RW 021 Bojong Nangka.',
    ],
    '/notulensi' => [
        'title' => 'Arsip Notulensi Musyawarah - Ruang Warga 021',
        'desc'  => 'Transparansi dokumentasi hasil rapat, musyawarah warga, dan keputusan bersama pengurus RW 021.',
    ],
    '/statistik' => [
        'title' => 'Statistik & Demografi Warga - Ruang Warga 021',
        'desc'  => 'Data statistik kependudukan, jumlah kepala keluarga, dan sebaran warga di wilayah RW 021 Bojong Nangka.',
    ],
    '/pengumuman' => [
        'title' => 'Papan Pengumuman & Informasi Warga - Ruang Warga 021',
        'desc'  => 'Pemberitahuan resmi pengurus, edaran penting, dan agenda kegiatan terbaru bagi seluruh warga RW 021.',
    ],
    '/galeri' => [
        'title' => 'Galeri Dokumentasi Kegiatan - Ruang Warga 021',
        'desc'  => 'Dokumentasi foto gotong royong, posyandu, perayaan hari besar, dan kebersamaan warga RW 021.',
    ],
    '/contact' => [
        'title' => 'Hubungi Pengurus - Ruang Warga 021',
        'desc'  => 'Saluran komunikasi, aspirasi, dan kontak resmi pengurus RW 021 Dasana Indah Bojong Nangka.',
    ],
    '/lokasi' => [
        'title' => 'Peta & Lokasi Sekretariat RW 021 - Ruang Warga 021',
        'desc'  => 'Alamat lengkap dan peta lokasi Balai Warga serta Sekretariat RW 021 Dasana Indah, Kelapa Dua, Tangerang.',
    ],
];

$routeSeo = $seoMap[$uri] ?? [];

// Prioritas: variabel dari view (jika ada) -> mapping route di atas -> default
$headTitle  = $title ?? $pageTitle ?? $routeSeo['title'] ?? 'Ruang Warga 021 - Portal Resmi RW 021 Bojong Nangka';
$headDesc   = $description ?? $pageDesc ?? $routeSeo['desc'] ?? 'Portal Resmi Sistem Informasi & Layanan Digital Warga RW 021 Dasana Indah, Bojong Nangka, Kelapa Dua, Tangerang.';
$headRobots = $robots ?? ($isPrivate ? 'noindex, nofollow' : 'index, follow');
$headImage  = $ogImage ?? ($protocol . $host . '/images/og-default.jpg');
?>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title><?= htmlspecialchars($headTitle) ?></title>

<!-- SEO & Meta Tags -->
<meta name="description" content="<?= htmlspecialchars($headDesc) ?>" />
<meta name="keywords" content="RW 021, Dasana Indah, Bojong Nangka, Kelapa Dua, Tangerang, Ruang Warga, Sistem Informasi RW" />
<meta name="author" content="Pengurus RW 021" />
<meta name="robots" content="<?= htmlspecialchars($headRobots) ?>" />
<link rel="canonical" href="<?= htmlspecialchars($currentUrl) ?>" />

<!-- Open Graph / Social Meta (Preview WhatsApp & Sosmed) -->
<meta property="og:type" content="website" />
<meta property="og:locale" content="id_ID" />
<meta property="og:url" content="<?= htmlspecialchars($currentUrl) ?>" />
<meta property="og:title" content="<?= htmlspecialchars($headTitle) ?>" />
<meta property="og:description" content="<?= htmlspecialchars($headDesc) ?>" />
<meta property="og:image" content="<?= htmlspecialchars($headImage) ?>" />
<meta property="og:site_name" content="Ruang Warga 021" />

<!-- Twitter Card -->
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="<?= htmlspecialchars($headTitle) ?>" />
<meta name="twitter:description" content="<?= htmlspecialchars($headDesc) ?>" />
<meta name="twitter:image" content="<?= htmlspecialchars($headImage) ?>" />

<?php if (!$isPrivate): ?>
    <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "GovernmentOrganization",
            "name": "Pengurus RW 021 Dasana Indah Bojong Nangka",
            "alternateName": "Ruang Warga 021",
            "url": "<?= htmlspecialchars($protocol . $host) ?>",
            "address": {
                "@type": "PostalAddress",
                "addressLocality": "Kelapa Dua",
                "addressRegion": "Banten",
                "addressCountry": "ID"
            }
        }
    </script>
<?php endif; ?>

<!-- Stylesheets & Fonts -->
<link rel="icon" type="image/svg+xml" href="/images/favicon.svg" />
<link rel="stylesheet" href="/css/theme.css" />
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
