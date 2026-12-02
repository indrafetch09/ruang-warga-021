<?php

namespace App\Controllers;

use App\Models\Galeri;
use App\Models\Notulensi;
use App\Models\Pengumuman;
use Core\App;
use Core\Database;

class HomeController
{
    private const HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

    public function index()
    {
        $db = App::resolve(Database::class);

        $totalWarga = (int) ($db->query("SELECT COUNT(id) AS total FROM warga WHERE status_verifikasi = 'verified'")->find()['total'] ?? 0);
        $totalKK    = (int) ($db->query("SELECT COUNT(id) AS total FROM warga WHERE status_verifikasi = 'verified' AND status_keluarga = 'kepala_keluarga'")->find()['total'] ?? 0);

        $notulen = $db->query("SELECT * FROM notulensi ORDER BY tanggal DESC LIMIT 3")->get();
        $galeri  = $db->query("SELECT * FROM galeri ORDER BY tanggal DESC, id DESC LIMIT 6")->get();

        return view('user/index.view.php', [
            'totalWarga'     => $totalWarga,
            'totalKK'        => $totalKK,
            'pengumumanList' => Pengumuman::getPublished(3),
            'notulensiList'  => array_map(fn($r) => new Notulensi($r), $notulen),
            'galeriList'     => array_map(fn($r) => new Galeri($r), $galeri),
        ]);
    }

    public function about()
    {
        $db     = App::resolve(Database::class);
        $profil = $db->query("SELECT * FROM profil_rw LIMIT 1")->find();

        $raw = $db->query("SELECT * FROM kegiatan_rutin ORDER BY FIELD(hari, 'senin','selasa','rabu','kamis','jumat','sabtu','minggu')")->get();

        $byHari = array_fill_keys(self::HARI, []);
        foreach ($raw as $item) {
            $k = strtolower($item['hari'] ?? '');
            if (isset($byHari[$k])) {
                $byHari[$k][] = $item;
            }
        }

        return view('user/tentang-kami.php', [
            'profil'         => $profil,
            'kegiatanByHari' => $byHari,
            'daysMap'        => array_combine(self::HARI, array_map('ucfirst', self::HARI)),
        ]);
    }

    public function pengurus()
    {
        $db   = App::resolve(Database::class);
        $list = $db->query(
            "SELECT p.id, p.jabatan, p.kategori_jabatan, p.urutan, p.periode, COALESCE(w.nama, p.nama) AS nama
             FROM pengurus p
             LEFT JOIN warga w ON w.id = p.warga_id
             ORDER BY p.urutan ASC, p.id ASC"
        )->get();

        return view('user/pengurus-rw.php', ['pengurusList' => $list]);
    }
}
