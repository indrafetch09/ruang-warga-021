<?php

namespace App\Models;

use Core\App;
use Core\Database;
use Core\Model;

class Warga extends Model
{
    public static $table = 'warga';

    public const AGAMA = ['islam', 'kristen', 'katolik', 'hindu', 'buddha', 'konghucu'];

    public const STATUS_KELUARGA = ['kepala_keluarga', 'istri', 'anak', 'orang_tua', 'famili_lain'];

    /** Harus identik dengan ENUM warga.pekerjaan dan pekerjaanMapping di script.js */
    public const PEKERJAAN = [
        'Pegawai Negeri Sipil (PNS)', 'Tentara Nasional Indonesia (TNI)', 'Kepolisian RI (POLRI)', 'Anggota DPR-RI', 'Anggota DPD',
        'Anggota BPK', 'Presiden', 'Wakil Presiden', 'Anggota Mahkamah Konstitusi', 'Anggota Kabinet / Kementerian',
        'Duta Besar / Kepala Perwakilan', 'Gubernur', 'Wakil Gubernur', 'Bupati', 'Wakil Bupati', 'Walikota', 'Wakil Walikota',
        'Anggota DPRD Propinsi', 'Anggota DPRD Kabupaten / Kota', 'Anggota Lembaga Tinggi Lainnya', 'Perangkat Desa', 'Kepala Desa',
        'Belum/Tidak Bekerja', 'Mengurus Rumah Tangga', 'Pelajar/Mahasiswa', 'Pensiunan', 'Karyawan Swasta', 'Wiraswasta', 'Pedagang',
        'Karyawan BUMN', 'Karyawan BUMD', 'Karyawan Honorer', 'Perdagangan', 'Pialang', 'Manajer', 'Konsultan', 'Pengacara', 'Notaris',
        'Akuntan', 'Penterjemah', 'Guru', 'Dosen', 'Peneliti', 'Asisten Ahli', 'Dokter', 'Perawat', 'Bidan', 'Apoteker',
        'Psikiater / Psikolog', 'Tabib', 'Paraji', 'Industri', 'Konstruksi', 'Tenaga Tata Usaha', 'Buruh Harian Lepas',
        'Pekerja Pengolahan, Kerajinan', 'Mekanik', 'Teknisi', 'Operator', 'Pilot', 'Pelaut', 'Sopir', 'Transportasi',
        'Pembantu Rumah Tangga', 'Tukang Cukur', 'Tukang Listrik', 'Tukang Batu', 'Tukang Kayu', 'Tukang Sol Sepatu',
        'Tukang Las / Pandai Besi', 'Tukang Jahit', 'Tukang Gigi', 'Penata Rias', 'Penata Busana', 'Penata Rambut', 'Juru Masak',
        'Cheff', 'Arsitek', 'Wartawan', 'Seniman', 'Artis', 'Perancang Busana', 'Penyiar Televisi', 'Penyiar Radio', 'Promotor Acara',
        'Ustadz / Mubaligh', 'Imam Masjid', 'Pendeta', 'Pastor', 'Biarawati', 'Paranormal', 'Petani / Pekebun', 'Peternak',
        'Nelayan / Perikanan', 'Buruh Tani / Perkebunan', 'Buruh Nelayan / Perikanan', 'Buruh Peternakan', 'Atlet', 'Lainnya',
    ];

    public const PEKERJAAN_DEFAULT = 'Karyawan Swasta';

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function getByRt($rtNumber)
    {
        $db   = App::resolve(Database::class);
        $rows = $db->query("SELECT * FROM " . static::$table . " WHERE rt = :rt ORDER BY nama ASC", ['rt' => $rtNumber])->get();

        return array_map(fn($row) => new static($row), $rows);
    }

    public static function getByStatus($status)
    {
        $db   = App::resolve(Database::class);
        $rows = $db->query("SELECT * FROM " . static::$table . " WHERE status_verifikasi = :status ORDER BY nama ASC", ['status' => $status])->get();

        return array_map(fn($row) => new static($row), $rows);
    }

    public static function getByRtAndStatus($rtNumber, $status)
    {
        $db   = App::resolve(Database::class);
        $rows = $db->query(
            "SELECT * FROM " . static::$table . " WHERE rt = :rt AND status_verifikasi = :status ORDER BY nama ASC",
            ['rt' => $rtNumber, 'status' => $status]
        )->get();

        return array_map(fn($row) => new static($row), $rows);
    }

    public static function nikHashExists(string $hash, ?int $ignoreId = null): bool
    {
        $db = App::resolve(Database::class);

        if ($ignoreId) {
            $r = $db->query("SELECT id FROM " . static::$table . " WHERE nik_hash = :h AND id != :id LIMIT 1", ['h' => $hash, 'id' => $ignoreId])->find();
        } else {
            $r = $db->query("SELECT id FROM " . static::$table . " WHERE nik_hash = :h LIMIT 1", ['h' => $hash])->find();
        }

        return (bool) $r;
    }
}
