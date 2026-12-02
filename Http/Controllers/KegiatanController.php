<?php

namespace App\Controllers;

use Core\App;
use Core\Database;
use Core\Session;
use Core\Validator;

/**
 * Role & CSRF sudah ditangani Router (route admin = ['auth','rw'] + csrf global),
 * jadi cek manual di dalam controller dihapus.
 */
class KegiatanController
{
    private const HARI     = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];
    private const KATEGORI = ['administrasi', 'kebersihan', 'keamanan', 'sosial', 'keagamaan'];

    private function db(): Database
    {
        return App::resolve(Database::class);
    }

    /** Publik: /kegiatan */
    public function index()
    {
        $raw = $this->db()->query("SELECT * FROM kegiatan_rutin ORDER BY FIELD(hari, 'senin','selasa','rabu','kamis','jumat','sabtu','minggu'), id")->get();

        $byHari = array_fill_keys(self::HARI, []);
        foreach ($raw as $item) {
            $k = strtolower($item['hari'] ?? '');
            if (isset($byHari[$k])) {
                $byHari[$k][] = $item;
            }
        }

        return view('user/kegiatan.php', ['kegiatanByHari' => $byHari]);
    }

    public function create()
    {
        return view('admin/tambah-kegiatan.php');
    }

    /** Validasi sesuai ukuran kolom DB (varchar 100/50/150/50/255) supaya tidak jadi error 500. */
    private function input(): array
    {
        $d = [
            'nama_kegiatan'         => trim((string) ($_POST['nama'] ?? '')),
            'hari'                  => strtolower(trim((string) ($_POST['hari'] ?? ''))),
            'kategori'              => strtolower(trim((string) ($_POST['kategori'] ?? ''))),
            'waktu_pelaksanaan'     => trim((string) ($_POST['waktu'] ?? '')),
            'lokasi'                => trim((string) ($_POST['lokasi'] ?? '')),
            'keterangan_frekuensi'  => trim((string) ($_POST['frekuensi'] ?? '')),
            'deskripsi_singkat'     => trim((string) ($_POST['deskripsi'] ?? '')),
            'persyaratan_ketentuan' => trim((string) ($_POST['persyaratan_ketentuan'] ?? '')),
        ];

        $err = [];
        if (!in_array($d['hari'], self::HARI, true))         { $err[] = 'Pilihan hari tidak valid.'; }
        if (!in_array($d['kategori'], self::KATEGORI, true)) { $err[] = 'Pilihan kategori tidak valid.'; }
        if (!Validator::string($d['nama_kegiatan'], 3, 100)) { $err[] = 'Nama kegiatan wajib diisi (3-100 karakter).'; }
        if (!Validator::string($d['waktu_pelaksanaan'], 1, 50)) { $err[] = 'Waktu pelaksanaan wajib diisi (maks. 50 karakter).'; }
        if (!Validator::string($d['lokasi'], 2, 150))        { $err[] = 'Lokasi wajib diisi (maks. 150 karakter).'; }
        if (mb_strlen($d['keterangan_frekuensi']) > 50)      { $err[] = 'Keterangan frekuensi maksimal 50 karakter.'; }
        if (mb_strlen($d['deskripsi_singkat']) > 255)        { $err[] = 'Deskripsi singkat maksimal 255 karakter.'; }

        // string kosong -> NULL (cek !== '' supaya "0" tidak ikut terhapus seperti empty())
        foreach (['lokasi', 'keterangan_frekuensi', 'deskripsi_singkat', 'persyaratan_ketentuan'] as $k) {
            $d[$k] = $d[$k] !== '' ? $d[$k] : null;
        }

        return [$d, $err];
    }

    public function store()
    {
        [$d, $err] = $this->input();

        if ($err) {
            Session::flash('error', implode(' ', $err)); // view kegiatan menampilkan satu string 'error'
            Session::flash('old', $_POST);
            return redirect('/admin/kegiatan/create');
        }

        $this->db()->query(
            "INSERT INTO kegiatan_rutin
                (nama_kegiatan, hari, kategori, waktu_pelaksanaan, lokasi, keterangan_frekuensi, deskripsi_singkat, persyaratan_ketentuan)
             VALUES
                (:nama_kegiatan, :hari, :kategori, :waktu_pelaksanaan, :lokasi, :keterangan_frekuensi, :deskripsi_singkat, :persyaratan_ketentuan)",
            $d
        );

        Session::flash('sukses', 'Kegiatan rutin berhasil ditambahkan ke jadwal warga!');

        return redirect('/admin/kegiatan');
    }

    public function edit()
    {
        $id       = (int) ($_GET['id'] ?? 0);
        $kegiatan = $id ? $this->db()->query("SELECT * FROM kegiatan_rutin WHERE id = :id", ['id' => $id])->find() : null;

        if (!$kegiatan) {
            abort(404);
        }

        return view('admin/edit-kegiatan.php', ['kegiatan' => $kegiatan]);
    }

    public function update()
    {
        $id = (int) ($_POST['id'] ?? 0);
        if (!$id || !$this->db()->query("SELECT id FROM kegiatan_rutin WHERE id = :id", ['id' => $id])->find()) {
            abort(404);
        }

        [$d, $err] = $this->input();

        if ($err) {
            Session::flash('error', implode(' ', $err));
            return redirect('/admin/kegiatan/edit?id=' . $id);
        }

        $d['id'] = $id;
        $this->db()->query(
            "UPDATE kegiatan_rutin SET
                nama_kegiatan = :nama_kegiatan, hari = :hari, kategori = :kategori,
                waktu_pelaksanaan = :waktu_pelaksanaan, lokasi = :lokasi,
                keterangan_frekuensi = :keterangan_frekuensi, deskripsi_singkat = :deskripsi_singkat,
                persyaratan_ketentuan = :persyaratan_ketentuan
             WHERE id = :id",
            $d
        );

        Session::flash('sukses', 'Jadwal kegiatan rutin berhasil diperbarui!');

        return redirect('/admin/kegiatan');
    }

    public function destroy()
    {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id) {
            $this->db()->query("DELETE FROM kegiatan_rutin WHERE id = :id", ['id' => $id]);
            Session::flash('sukses', 'Jadwal kegiatan rutin berhasil dihapus.');
        }

        return redirect('/admin/kegiatan');
    }

    public function adminIndex()
    {
        $search   = trim((string) ($_GET['search'] ?? ''));
        $hari     = in_array($_GET['hari'] ?? '', self::HARI, true) ? $_GET['hari'] : '';
        $kategori = in_array($_GET['kategori'] ?? '', self::KATEGORI, true) ? $_GET['kategori'] : '';

        $sql    = "SELECT * FROM kegiatan_rutin WHERE 1=1";
        $params = [];

        if ($search !== '') {
            // escape wildcard LIKE supaya "%" / "_" yang diketik pengguna dianggap huruf biasa
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $sql .= " AND (nama_kegiatan LIKE :s1 OR deskripsi_singkat LIKE :s2 OR persyaratan_ketentuan LIKE :s3 OR lokasi LIKE :s4)";
            $params += ['s1' => $like, 's2' => $like, 's3' => $like, 's4' => $like];
        }
        if ($hari !== '') {
            $sql .= " AND hari = :hari";
            $params['hari'] = $hari;
        }
        if ($kategori !== '') {
            $sql .= " AND kategori = :kategori";
            $params['kategori'] = $kategori;
        }

        $sql .= " ORDER BY FIELD(hari, 'senin','selasa','rabu','kamis','jumat','sabtu','minggu'), id DESC";

        return view('admin/kegiatan.php', [
            'kegiatanList' => $this->db()->query($sql, $params)->get(),
            'search'       => $search,
            'hari'         => $hari,
            'kategori'     => $kategori,
        ]);
    }
}
