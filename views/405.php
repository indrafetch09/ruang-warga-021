<!DOCTYPE html>
<html lang="id">

<head>
    <?php $title = "405 - Metode Tidak Diizinkan";
    require base_path('views/partials/head.php'); ?>
</head>

<body class="bg-gray-100 flex items-center justify-center h-screen font-sans">
    <div class="text-center bg-white p-8 rounded-2xl shadow-lg max-w-md w-full mx-4">
        <h1 class="text-6xl font-extrabold text-amber-500 mb-2">405</h1>
        <h2 class="text-2xl font-bold text-gray-800 mb-4">Metode Tidak Diizinkan</h2>
        <p class="text-gray-600 mb-6">Halaman ini tidak dapat dibuka dengan cara tersebut. Gunakan tombol atau formulir yang tersedia di dalam aplikasi.</p>
        <a href="<?= \Core\Authenticator::check() ? '/dashboard' : '/' ?>" class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-3 rounded-xl transition duration-200 shadow-md">
            <?= \Core\Authenticator::check() ? 'Kembali ke Dasbor' : 'Kembali ke Beranda' ?>
        </a>
    </div>
</body>

</html>
