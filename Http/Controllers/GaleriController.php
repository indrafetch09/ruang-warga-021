<?php

namespace App\Controllers;

use Core\App;
use Core\Database;
use Core\File;
use Core\Session;
use Core\Validator;

class GaleriController
{
    private const KATEGORI = ['sosial', 'perayaan', 'kesehatan', 'pertemuan', 'lainnya'];
    private const DIR      = 'public/uploads/galeri/';
    private const FOTO     = [
        'ext'    => ['jpg', 'jpeg', 'png', 'webp'],
        'mime'   => ['image/jpeg', 'image/png', 'image/webp'],
        'max'    => 10 * 1024 * 1024,
        'prefix' => 'galeri_',
        'image'  => true,
    ];

    private function db(): Database
    {
        return App::resolve(Database::class);
    }

    /** Publik: /galeri */
    public function index()
    {
        $kategori = $_GET['kategori'] ?? '';
        if (!in_array($kategori, self::KATEGORI, true)) {
            $kategori = '';
        }

        $sql    = "SELECT * FROM galeri" . ($kategori ? " WHERE kategori = :k" : "") . " ORDER BY tanggal DESC, id DESC";
        $rows   = $this->db()->query($sql, $kategori ? ['k' => $kategori] : [])->get();
        $galeri = array_map(fn($r) => new \App\Models\Galeri($r), $rows);

        return view('user/galeri.php', ['galeriList' => $galeri, 'kategori' => $kategori]);
    }

    public function create()
    {
        $recent = $this->db()->query("SELECT * FROM galeri ORDER BY created_at DESC LIMIT 6")->get();

        return view('admin/tambah-galeri.php', ['recentGaleri' => $recent]);
    }

    private function input(): array
    {
        $err      = [];
        $judul    = trim((string) ($_POST['judul'] ?? ''));
        $tanggal  = (string) ($_POST['tanggal'] ?? date('Y-m-d'));
        $kategori = (string) ($_POST['kategori'] ?? '');

        if (!Validator::string($judul, 3, 150))        { $err[] = 'Judul harus 3-150 karakter.'; }
        if (!Validator::date($tanggal))                { $err[] = 'Tanggal tidak valid.'; }
        if (!in_array($kategori, self::KATEGORI, true)) { $err[] = 'Silakan pilih kategori kegiatan yang valid.'; }

        return [[
            'judul'     => $judul,
            'tanggal'   => $tanggal,
            'kategori'  => $kategori,
            'deskripsi' => trim((string) ($_POST['deskripsi'] ?? '')),
        ], $err];
    }

    public function store()
    {
        [$data, $err] = $this->input();

        if (!$err) {
            try {
                $file = File::upload('foto_file', self::DIR, self::FOTO);
                if (!$file) {
                    $err[] = 'File foto wajib diunggah!';
                }
            } catch (\RuntimeException $e) {
                $err[] = $e->getMessage();
            }
        }

        if ($err) {
            Session::flash('errors', $err);
            Session::flash('old', $_POST);
            return redirect('/admin/galeri/create');
        }

        $data['file_foto'] = $file;
        $this->db()->query(
            "INSERT INTO galeri (judul, tanggal, kategori, deskripsi, file_foto)
             VALUES (:judul, :tanggal, :kategori, :deskripsi, :file_foto)",
            $data
        );

        Session::flash('sukses', 'Dokumentasi berhasil ditambahkan ke Galeri Warga.');

        return redirect('/admin/galeri');
    }

    public function edit()
    {
        $id     = (int) ($_GET['id'] ?? 0);
        $galeri = $id ? $this->db()->query("SELECT * FROM galeri WHERE id = :id", ['id' => $id])->find() : null;

        if (!$galeri) {
            abort(404);
        }

        return view('admin/edit-galeri.php', ['galeri' => $galeri]);
    }

    public function update()
    {
        $id   = (int) ($_POST['id'] ?? 0);
        $lama = $id ? $this->db()->query("SELECT * FROM galeri WHERE id = :id", ['id' => $id])->find() : null;

        if (!$lama) {
            abort(404);
        }

        [$data, $err] = $this->input();
        $fileBaru = null;

        if (!$err) {
            try {
                $fileBaru = File::upload('foto_file', self::DIR, self::FOTO);
            } catch (\RuntimeException $e) {
                $err[] = $e->getMessage();
            }
        }

        if ($err) {
            Session::flash('errors', $err);
            return redirect('/admin/galeri/edit?id=' . $id);
        }

        $data['file_foto'] = $fileBaru ?: $lama['file_foto'];
        $data['id']        = $id;

        $this->db()->query(
            "UPDATE galeri SET judul = :judul, tanggal = :tanggal, kategori = :kategori,
                    deskripsi = :deskripsi, file_foto = :file_foto
             WHERE id = :id",
            $data
        );

        if ($fileBaru) {
            File::delete(self::DIR, $lama['file_foto']);
        }

        Session::flash('sukses', 'Dokumentasi galeri berhasil diperbarui!');

        return redirect('/admin/galeri');
    }

    public function destroy()
    {
        $id     = (int) ($_POST['id'] ?? 0);
        $galeri = $id ? $this->db()->query("SELECT * FROM galeri WHERE id = :id", ['id' => $id])->find() : null;

        if ($galeri) {
            $this->db()->query("DELETE FROM galeri WHERE id = :id", ['id' => $id]);
            File::delete(self::DIR, $galeri['file_foto']);
            Session::flash('sukses', 'Dokumentasi galeri berhasil dihapus.');
        }

        return redirect('/admin/galeri');
    }

    public function adminIndex()
    {
        $search   = trim((string) ($_GET['search'] ?? ''));
        $kategori = $_GET['kategori'] ?? '';
        if (!in_array($kategori, self::KATEGORI, true)) {
            $kategori = '';
        }

        $sql    = "SELECT * FROM galeri WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $sql .= " AND (judul LIKE :s1 OR deskripsi LIKE :s2)";
            $params['s1'] = $params['s2'] = "%{$search}%";
        }
        if ($kategori !== '') {
            $sql .= " AND kategori = :kategori";
            $params['kategori'] = $kategori;
        }

        $sql .= " ORDER BY tanggal DESC, created_at DESC";

        return view('admin/galeri.php', [
            'galeriList' => $this->db()->query($sql, $params)->get(),
            'search'     => $search,
            'kategori'   => $kategori,
        ]);
    }
}
