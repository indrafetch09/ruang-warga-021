<?php

namespace App\Controllers;

use App\Models\Pengurus;
use App\Models\Warga;
use Core\App;
use Core\Database;
use Core\Session;

class PengurusController
{
    private function db(): Database
    {
        return App::resolve(Database::class);
    }

    /** Route: ['auth','rw'] */
    public function index()
    {
        $list = $this->db()->query(
            "SELECT p.id, p.warga_id, p.jabatan, p.kategori_jabatan, p.urutan, p.periode,
                    COALESCE(w.nama, p.nama) AS nama
             FROM pengurus p
             LEFT JOIN warga w ON w.id = p.warga_id
             ORDER BY p.urutan ASC, p.id ASC"
        )->get();

        return view('admin/pengurus.php', ['pengurusList' => $list]);
    }

    /** Route berikut: ['auth','admin'] */
    public function create()
    {
        return view('admin/tambah-pengurus.php', ['wargaList' => Warga::getByStatus('verified')]);
    }

    private function input(?int $ignoreId = null): array
    {
        $err = [];

        $wargaId = (int) ($_POST['warga_id'] ?? 0);
        $warga   = $wargaId ? Warga::find($wargaId) : null;
        if (!$warga) {
            $err[] = 'Silakan cari dan pilih warga terlebih dahulu.';
        } elseif ($warga->status_verifikasi !== 'verified') {
            $err[] = 'Warga yang dipilih belum terverifikasi.';
        }

        $kategori = (string) ($_POST['kategori_jabatan'] ?? '');
        $jabatan  = (string) ($_POST['jabatan'] ?? '');

        if (!isset(Pengurus::JABATAN[$kategori])) {
            $err[] = 'Kategori hirarki tidak valid.';
        } elseif (!in_array($jabatan, Pengurus::JABATAN[$kategori], true)) {
            $err[] = 'Jabatan tidak sesuai dengan kategori yang dipilih.';
        } elseif (in_array($kategori, Pengurus::UNIK, true)) {
            $sql    = "SELECT id FROM pengurus WHERE jabatan = :j" . ($ignoreId ? " AND id != :id" : "") . " LIMIT 1";
            $params = ['j' => $jabatan] + ($ignoreId ? ['id' => $ignoreId] : []);
            if ($this->db()->query($sql, $params)->find()) {
                $err[] = "Jabatan {$jabatan} sudah dipegang orang lain. Cabut dulu atau edit data yang ada.";
            }
        }

        $periode = trim((string) ($_POST['periode'] ?? ''));
        if ($periode === '') {
            $periode = Pengurus::PERIODE_DEFAULT;
        } elseif (mb_strlen($periode) > 50) {
            $err[] = 'Periode maksimal 50 karakter.';
        }

        $urutan = (int) ($_POST['urutan'] ?? 0);
        if ($urutan <= 0) {
            $urutan = Pengurus::URUTAN[$kategori] ?? 99;
        }

        return [[
            'warga_id'         => $wargaId,
            'nama'             => $warga ? (string) $warga->nama : '',
            'jabatan'          => $jabatan,
            'kategori_jabatan' => $kategori,
            'urutan'           => $urutan,
            'periode'          => $periode,
        ], $err];
    }

    public function store()
    {
        [$d, $err] = $this->input();

        if ($err) {
            Session::flash('errors', $err);
            return redirect('/admin/pengurus/create');
        }

        $this->db()->query(
            "INSERT INTO pengurus (warga_id, nama, jabatan, kategori_jabatan, urutan, periode)
             VALUES (:warga_id, :nama, :jabatan, :kategori_jabatan, :urutan, :periode)",
            $d
        );

        Session::flash('sukses', 'Pengurus RW 021 berhasil ditambahkan!');

        return redirect('/admin/pengurus');
    }

    public function edit()
    {
        $id       = (int) ($_GET['id'] ?? 0);
        $pengurus = $id ? $this->db()->query("SELECT * FROM pengurus WHERE id = :id", ['id' => $id])->find() : null;

        if (!$pengurus) {
            abort(404);
        }

        return view('admin/edit-pengurus.php', ['pengurus' => $pengurus, 'wargaList' => Warga::getByStatus('verified')]);
    }

    public function update()
    {
        $id = (int) ($_POST['id'] ?? 0);
        if (!$id || !$this->db()->query("SELECT id FROM pengurus WHERE id = :id", ['id' => $id])->find()) {
            abort(404);
        }

        [$d, $err] = $this->input($id);

        if ($err) {
            Session::flash('errors', $err);
            return redirect('/admin/pengurus/edit?id=' . $id);
        }

        $d['id'] = $id;
        $this->db()->query(
            "UPDATE pengurus SET warga_id = :warga_id, nama = :nama, jabatan = :jabatan,
                    kategori_jabatan = :kategori_jabatan, urutan = :urutan, periode = :periode
             WHERE id = :id",
            $d
        );

        Session::flash('sukses', 'Data pengurus berhasil diperbarui!');

        return redirect('/admin/pengurus');
    }

    public function destroy()
    {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id) {
            $this->db()->query("DELETE FROM pengurus WHERE id = :id", ['id' => $id]);
            Session::flash('sukses', 'Pengurus berhasil dihapus.');
        }

        return redirect('/admin/pengurus');
    }
}
