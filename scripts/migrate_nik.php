<?php
/**
 * Enkripsi ulang NIK ke format AES-GCM + isi kolom nik_hash.
 *
 *   php scripts/migrate_nik.php --dry    (hanya laporan)
 *   php scripts/migrate_nik.php          (eksekusi)
 *
 * Prasyarat: database/migrations.sql sudah dijalankan dan APP_KEY ada di .env.
 */

const BASE_PATH = __DIR__ . '/../';

require BASE_PATH . 'vendor/autoload.php';
require BASE_PATH . 'Core/functions.php';
require BASE_PATH . 'bootstrap.php';

use Core\App;
use Core\Crypt;
use Core\Database;

$dry = in_array('--dry', $argv ?? [], true);
$db  = App::resolve(Database::class);

$rows = $db->query("SELECT id, nama, nik, nik_kepala_keluarga FROM warga")->get();

$seen = [];
$ok = $fail = $dupe = 0;

if (!$dry) {
    $db->connection->beginTransaction();
}

foreach ($rows as $r) {
    $nik = Crypt::decrypt((string) $r['nik']);
    $kk  = Crypt::decrypt((string) $r['nik_kepala_keluarga']);

    if ($nik === false || $kk === false) {
        echo "GAGAL dekripsi  id={$r['id']} ({$r['nama']}): cek APP_KEY\n";
        $fail++;
        continue;
    }

    $hash = Crypt::hash($nik);

    if (isset($seen[$hash])) {
        echo "DUPLIKAT        id={$r['id']} ({$r['nama']}) sama dengan id={$seen[$hash]}; nik_hash dikosongkan\n";
        $hashToStore = null;
        $dupe++;
    } else {
        $seen[$hash] = $r['id'];
        $hashToStore = $hash;
    }

    if (!$dry) {
        $db->query(
            "UPDATE warga SET nik = :nik, nik_kepala_keluarga = :kk, nik_hash = :h WHERE id = :id",
            ['nik' => Crypt::encrypt($nik), 'kk' => Crypt::encrypt($kk), 'h' => $hashToStore, 'id' => $r['id']]
        );
    }
    $ok++;
}

if (!$dry) {
    $db->connection->commit();
}

echo "\n" . ($dry ? '[DRY RUN] ' : '') . "Selesai. Diproses: {$ok}, gagal: {$fail}, duplikat: {$dupe}\n";
