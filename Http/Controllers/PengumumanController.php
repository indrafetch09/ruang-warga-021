<?php

namespace App\Controllers;

use App\Models\Pengumuman;
use Core\App;
use Core\Database;
use Core\Session;
use Core\Validator;

class PengumumanController
{
    private function db(): Database
    {
        return App::resolve(Database::class);
    }

    /** Publik: /pengumuman */
    public function index()
    {
        $search   = trim((string) ($_GET['q'] ?? $_GET['search'] ?? ''));
        $kategori = strtolower(trim((string) ($_GET['kategori'] ?? '')));
        if (!array_key_exists($kategori, Pengumuman::KATEGORI)) {
            $kategori = '';
        }

        $sql    = "SELECT * FROM pengumuman WHERE is_published = 1";
        $params = [];

        if ($search !== '') {
            $sql .= " AND (judul LIKE :s1 OR pesan LIKE :s2)";
            $params['s1'] = $params['s2'] = "%{$search}%";
        }
        if ($kategori !== '') {
            $sql .= " AND kategori = :kategori";
            $params['kategori'] = $kategori;
        }

        $sql .= " ORDER BY tanggal_publikasi DESC, id DESC";

        return view('user/pengumuman.php', [
            'pengumumanList' => $this->db()->query($sql, $params)->get(),
            'search'         => $search,
            'kategori'       => $kategori,
        ]);
    }

    public function create()
    {
        return view('admin/tambah-pengumuman.php');
    }

    private function input(): array
    {
        $d = [
            'judul'             => trim((string) ($_POST['judul'] ?? '')),
            'kategori'          => strtolower(trim((string) ($_POST['kategori'] ?? Pengumuman::KATEGORI_DEFAULT))),
            'tanggal_publikasi' => (string) ($_POST['tanggal_publikasi'] ?? date('Y-m-d')),
            'pesan'             => trim((string) ($_POST['pesan'] ?? '')),
            'label_tombol'      => trim((string) ($_POST['label_tombol'] ?? '')),
            'tautan_url'        => trim((string) ($_POST['tautan_url'] ?? '')),
            'is_published'      => !empty($_POST['is_published']) ? 1 : 0,
        ];

        $err = [];

        if (!Validator::string($d['judul'], 3, 150))                { $err['judul'] = 'Judul pengumuman harus diisi (3 - 150 karakter).'; }
        if (!array_key_exists($d['kategori'], Pengumuman::KATEGORI)) { $err['kategori'] = 'Kategori pengumuman tidak valid.'; }
        if (!Validator::date($d['tanggal_publikasi']))              { $err['tanggal'] = 'Tanggal tampil tidak valid.'; }
        if (!Validator::string($d['pesan'], 10))                    { $err['pesan'] = 'Isi pesan pengumuman minimal 10 karakter.'; }
        if (mb_strlen($d['label_tombol']) > 50)                     { $err['label'] = 'Label tombol maksimal 50 karakter.'; }

        if ($d['tautan_url'] !== '') {
            // hanya http/https; menolak javascript:, data:, dll.
            if (!filter_var($d['tautan_url'], FILTER_VALIDATE_URL) || safe_url($d['tautan_url']) === '' || mb_strlen($d['tautan_url']) > 255) {
                $err['tautan_url'] = 'URL tautan harus diawali http:// atau https:// dan valid.';
            }
        }

        $d['label_tombol'] = $d['label_tombol'] !== '' ? $d['label_tombol'] : null;
        $d['tautan_url']   = $d['tautan_url'] !== '' ? $d['tautan_url'] : null;

        return [$d, $err];
    }

    public function store()
    {
        [$d, $err] = $this->input();

        if ($err) {
            Session::flash('errors', $err);
            Session::flash('old', $_POST);
            return redirect('/admin/pengumuman/create');
        }

        $this->db()->query(
            "INSERT INTO pengumuman (judul, kategori, tanggal_publikasi, pesan, label_tombol, tautan_url, is_published, created_at)
             VALUES (:judul, :kategori, :tanggal_publikasi, :pesan, :label_tombol, :tautan_url, :is_published, NOW())",
            $d
        );

        Session::flash('sukses', 'Pengumuman berhasil dibuat dan dipublikasikan!');

        return redirect('/admin/pengumuman');
    }

    public function edit()
    {
        $id         = (int) ($_GET['id'] ?? 0);
        $pengumuman = $id ? $this->db()->query("SELECT * FROM pengumuman WHERE id = :id", ['id' => $id])->find() : null;

        if (!$pengumuman) {
            abort(404);
        }

        return view('admin/edit-pengumuman.php', ['pengumuman' => $pengumuman]);
    }

    public function update()
    {
        $id = (int) ($_POST['id'] ?? 0);
        if (!$id || !$this->db()->query("SELECT id FROM pengumuman WHERE id = :id", ['id' => $id])->find()) {
            abort(404);
        }

        [$d, $err] = $this->input();

        if ($err) {
            Session::flash('errors', $err);
            return redirect('/admin/pengumuman/edit?id=' . $id);
        }

        $d['id'] = $id;
        $this->db()->query(
            "UPDATE pengumuman SET judul = :judul, kategori = :kategori, tanggal_publikasi = :tanggal_publikasi,
                    pesan = :pesan, label_tombol = :label_tombol, tautan_url = :tautan_url, is_published = :is_published
             WHERE id = :id",
            $d
        );

        Session::flash('sukses', 'Pengumuman berhasil diperbarui!');

        return redirect('/admin/pengumuman');
    }

    public function destroy()
    {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id) {
            $this->db()->query("DELETE FROM pengumuman WHERE id = :id", ['id' => $id]);
            Session::flash('sukses', 'Pengumuman berhasil dihapus.');
        }

        return redirect('/admin/pengumuman');
    }

    public function adminIndex()
    {
        $search   = trim((string) ($_GET['search'] ?? ''));
        $kategori = strtolower(trim((string) ($_GET['kategori'] ?? '')));
        $status   = $_GET['status'] ?? '';

        $sql    = "SELECT * FROM pengumuman WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $sql .= " AND (judul LIKE :s1 OR pesan LIKE :s2)";
            $params['s1'] = $params['s2'] = "%{$search}%";
        }
        if (array_key_exists($kategori, Pengumuman::KATEGORI)) {
            $sql .= " AND kategori = :kategori";
            $params['kategori'] = $kategori;
        }
        if ($status === 'published') {
            $sql .= " AND is_published = 1";
        } elseif ($status === 'draft') {
            $sql .= " AND is_published = 0";
        }

        $sql .= " ORDER BY tanggal_publikasi DESC, id DESC";

        return view('admin/pengumuman.php', [
            'pengumumanList' => $this->db()->query($sql, $params)->get(),
            'search'         => $search,
            'kategori'       => $kategori,
            'status'         => $status,
        ]);
    }
}
