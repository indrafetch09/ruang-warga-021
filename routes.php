<?php

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\GaleriController;
use App\Controllers\HomeController;
use App\Controllers\KegiatanController;
use App\Controllers\LaporanController;
use App\Controllers\NotulensiController;
use App\Controllers\PengaturanController;
use App\Controllers\PengumumanController;
use App\Controllers\PengurusController;
use App\Controllers\StatistikController;
use App\Controllers\WargaController;

$router = new \Core\Router();

// Kelompok middleware. CSRF untuk semua POST sudah otomatis di Router.
$auth  = ['auth'];
$rw    = ['auth', 'rw'];
$admin = ['auth', 'admin'];

// ==========================================
// 1. PUBLIK
// ==========================================
$router->get('/', [HomeController::class, 'index']);
$router->get('/tentang-kami', [HomeController::class, 'about']);
$router->get('/pengurus-rw', [HomeController::class, 'pengurus']);

$router->get('/layanan', fn() => view('user/layanan.php'));
$router->get('/tps', fn() => view('user/tps.php'));
$router->get('/tpst', fn() => redirect('/tps'));          // alias lama

// views/user/kegiatan.php tidak ada; jadwal kegiatan tampil di halaman Tentang Kami
$router->get('/kegiatan', fn() => redirect('/tentang-kami#jadwal'));

$router->get('/notulensi', [NotulensiController::class, 'index']);
$router->get('/notulensi/detail', [NotulensiController::class, 'show']);
$router->get('/notulensi/show', fn() => redirect('/notulensi/detail' . (isset($_GET['id']) ? '?id=' . (int) $_GET['id'] : '')));
$router->get('/statistik', [StatistikController::class, 'index']);
$router->get('/pengumuman', [PengumumanController::class, 'index']);
$router->get('/galeri', [GaleriController::class, 'index']);

$router->get('/contact', fn() => view('user/hubungi-kami.php'));
$router->get('/hubungi-kami', fn() => redirect('/contact'));
// Ganti nama file view jika berbeda (halaman "Peta & Lokasi Sekretariat")
$router->get('/lokasi', fn() => view('user/lokasi.php'));
$router->get('/maps', fn() => redirect('/lokasi'));

// Laporan bulanan DINONAKTIFKAN: views/admin/laporan/*.view.php tidak ada.
// Aktifkan lagi setelah view dan tabel laporan_bulanan dibuat.
// Laporan bulanan: lihat = login; tambah/ubah = RW
// $router->get('/laporan', [LaporanController::class, 'index'])->only($auth);
// $router->get('/laporan/create', [LaporanController::class, 'create'])->only($rw);
// $router->post('/laporan', [LaporanController::class, 'store'])->only($rw);


// ==========================================
// 2. AUTENTIKASI
// ==========================================
$router->get('/login', [AuthController::class, 'showLogin'])->only('guest');
$router->post('/login', [AuthController::class, 'login'])->only('guest');
$router->post('/logout', [AuthController::class, 'logout'])->only($auth);

// ==========================================
// 3. ADMIN
// ==========================================
$router->get('/admin', [AdminController::class, 'dashboard'])->only($auth);
$router->get('/dashboard', [AdminController::class, 'dashboard'])->only($auth);

// --- Warga (RT boleh; pembatasan wilayah dicek di controller) ---
$router->get('/admin/warga', [WargaController::class, 'index'])->only($auth);
$router->get('/admin/warga/create', [WargaController::class, 'create'])->only($auth);
$router->post('/admin/warga', [WargaController::class, 'store'])->only($auth);
$router->get('/admin/warga/edit', [WargaController::class, 'edit'])->only($auth);
$router->post('/admin/warga/update', [WargaController::class, 'update'])->only($auth);
$router->post('/admin/warga/delete', [WargaController::class, 'destroy'])->only($auth);
$router->get('/admin/warga/template', [WargaController::class, 'downloadTemplate'])->only($auth);
$router->post('/admin/warga/import', [WargaController::class, 'import'])->only($auth);
$router->post('/admin/warga/approve', [WargaController::class, 'approve'])->only($rw);
$router->post('/admin/warga/reject', [WargaController::class, 'reject'])->only($rw);

// --- Pengurus: lihat = RW; ubah = Super Admin ---
$router->get('/admin/pengurus', [PengurusController::class, 'index'])->only($rw);
$router->get('/admin/pengurus/create', [PengurusController::class, 'create'])->only($admin);
$router->post('/admin/pengurus', [PengurusController::class, 'store'])->only($admin);
$router->get('/admin/pengurus/edit', [PengurusController::class, 'edit'])->only($admin);
$router->post('/admin/pengurus/update', [PengurusController::class, 'update'])->only($admin);
$router->post('/admin/pengurus/delete', [PengurusController::class, 'destroy'])->only($admin);

// --- Notulensi: daftar = login; ubah = RW (ganti ke $auth jika RT juga boleh) ---
$router->get('/admin/notulensi', [NotulensiController::class, 'adminIndex'])->only($auth);
$router->get('/admin/notulensi/create', [NotulensiController::class, 'create'])->only($rw);
$router->post('/admin/notulensi', [NotulensiController::class, 'store'])->only($rw);
$router->get('/admin/notulensi/edit', [NotulensiController::class, 'edit'])->only($rw);
$router->post('/admin/notulensi/update', [NotulensiController::class, 'update'])->only($rw);
$router->post('/admin/notulensi/delete', [NotulensiController::class, 'destroy'])->only($rw);

// --- Galeri: daftar = login; ubah = RW ---
$router->get('/admin/galeri', [GaleriController::class, 'adminIndex'])->only($auth);
$router->get('/admin/galeri/create', [GaleriController::class, 'create'])->only($rw);
$router->post('/admin/galeri', [GaleriController::class, 'store'])->only($rw);
$router->get('/admin/galeri/edit', [GaleriController::class, 'edit'])->only($rw);
$router->post('/admin/galeri/update', [GaleriController::class, 'update'])->only($rw);
$router->post('/admin/galeri/delete', [GaleriController::class, 'destroy'])->only($rw);

// --- Kegiatan rutin: RW ---
$router->get('/admin/kegiatan', [KegiatanController::class, 'adminIndex'])->only($rw);
$router->get('/admin/kegiatan/create', [KegiatanController::class, 'create'])->only($rw);
$router->post('/admin/kegiatan', [KegiatanController::class, 'store'])->only($rw);
$router->get('/admin/kegiatan/edit', [KegiatanController::class, 'edit'])->only($rw);
$router->post('/admin/kegiatan/update', [KegiatanController::class, 'update'])->only($rw);
$router->post('/admin/kegiatan/delete', [KegiatanController::class, 'destroy'])->only($rw);

// --- Pengumuman: RW ---
$router->get('/admin/pengumuman', [PengumumanController::class, 'adminIndex'])->only($rw);
$router->get('/admin/pengumuman/create', [PengumumanController::class, 'create'])->only($rw);
$router->post('/admin/pengumuman', [PengumumanController::class, 'store'])->only($rw);
$router->get('/admin/pengumuman/edit', [PengumumanController::class, 'edit'])->only($rw);
$router->post('/admin/pengumuman/update', [PengumumanController::class, 'update'])->only($rw);
$router->post('/admin/pengumuman/delete', [PengumumanController::class, 'destroy'])->only($rw);

// --- Pengaturan ---
$router->get('/admin/pengaturan', [PengaturanController::class, 'index'])->only($auth);
$router->post('/admin/pengaturan/profile', [PengaturanController::class, 'updateProfile'])->only($auth);
$router->post('/admin/pengaturan/password', [PengaturanController::class, 'updatePassword'])->only($auth);
$router->post('/admin/pengaturan/reset-password', [PengaturanController::class, 'resetUserPassword'])->only($admin);
$router->get('/sitemap.xml', function () {
    header('Content-Type: application/xml; charset=utf-8');
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $base     = $protocol . ($_SERVER['HTTP_HOST'] ?? 'rw021bojongnangka.id');

    $staticPages = [
        '/',
        '/tentang-kami',
        '/pengurus-rw',
        '/layanan',
        '/tps',
        '/notulensi',
        '/statistik',
        '/pengumuman',
        '/galeri',
        '/contact',
        '/lokasi'
    ];

    $db = \Core\App::resolve(\Core\Database::class);
    $notulensi = $db->query("SELECT id, tanggal FROM notulensi ORDER BY tanggal DESC")->get();

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($staticPages as $path) {
        echo "  <url><loc>" . htmlspecialchars($base . $path) . "</loc><changefreq>weekly</changefreq></url>\n";
    }
    foreach ($notulensi as $n) {
        $loc = $base . '/notulensi/detail?id=' . (int)$n['id'];
        $mod = !empty($n['tanggal']) ? date('Y-m-d', strtotime($n['tanggal'])) : date('Y-m-d');
        echo "  <url><loc>" . htmlspecialchars($loc) . "</loc><lastmod>{$mod}</lastmod></url>\n";
    }
    echo '</urlset>';
    exit;
});
