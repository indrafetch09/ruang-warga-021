<!DOCTYPE html>
<html lang="id">

<head>
    <?php $title = "403 - Akses Ditolak";
    require base_path('views/partials/head.php'); ?>
</head>

<body class="bg-gray-100 flex items-center justify-center h-screen font-sans">
    <div class="text-center bg-white p-8 rounded-2xl shadow-lg max-w-md w-full mx-4">
        <h1 class="text-6xl font-extrabold text-red-600 mb-2">403</h1>
        <h2 class="text-2xl font-bold text-gray-800 mb-4">Akses Ditolak</h2>
        <p class="text-gray-600 mb-6">Anda tidak memiliki izin untuk mengakses halaman ini.</p>
        <?php if (\Core\Authenticator::check()): ?>
            <a href="/dashboard" class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-3 rounded-xl transition duration-200 shadow-md">
                Kembali ke Dasbor
            </a>
        <?php else: ?>
            <a href="/login" class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-3 rounded-xl transition duration-200 shadow-md">
                Login Pengurus
            </a>
        <?php endif; ?>
    </div>
</body>

</html>
