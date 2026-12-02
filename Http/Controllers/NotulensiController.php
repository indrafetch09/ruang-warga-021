<?php

namespace App\Controllers;

use App\Models\Notulensi;
use App\Models\User;
use Core\App;
use Core\Database;
use Core\File;
use Core\Session;
use Core\Validator;

class NotulensiController
{
    private const KATEGORI = ['rutin', 'khusus', 'laporan'];
    private const DIR      = 'public/uploads/notulensi/';
    private const DOKUMEN  = [
        'ext'    => ['pdf', 'doc', 'docx'],
        'mime'   => [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',            // finfo sering melaporkan .docx sebagai zip
            'application/CDFV2',          // .doc lama
            'application/x-ole-storage',
        ],
        'max'    => 5 * 1024 * 1024,
        'prefix' => 'notulen_',
    ];

    private function db(): Database
    {
        return App::resolve(Database::class);
    }

    // ------------------------------------------------------------------
    // Publik
    // ------------------------------------------------------------------
    public function index()
    {
        $perPage  = 10;
        $page     = max(1, (int) ($_GET['page'] ?? 1));
        $search   = trim((string) ($_GET['q'] ?? $_GET['search'] ?? ''));
        $kategori = in_array($_GET['kategori'] ?? '', self::KATEGORI, true) ? $_GET['kategori'] : '';
        $tahun    = preg_match('/^\d{4}$/', (string) ($_GET['tahun'] ?? '')) ? $_GET['tahun'] : '';

        $where  = " WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $where .= " AND (judul LIKE :s1 OR hasil_pembahasan LIKE :s2)";
            $params['s1'] = $params['s2'] = "%{$search}%";
        }
        if ($kategori !== '') {
            $where .= " AND kategori = :kategori";
            $params['kategori'] = $kategori;
        }
        if ($tahun !== '') {
            $where .= " AND YEAR(tanggal) = :tahun";
            $params['tahun'] = (int) $tahun;
        }

        $total      = (int) ($this->db()->query("SELECT COUNT(*) AS c FROM notulensi" . $where, $params)->find()['c'] ?? 0);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min($page, $totalPages);

        $rows = $this->db()->query(
            "SELECT * FROM notulensi" . $where . " ORDER BY tanggal DESC, id DESC LIMIT :lim OFFSET :off",
            $params + ['lim' => $perPage, 'off' => ($page - 1) * $perPage]
        )->get();

        $tahunList = array_column(
            $this->db()->query("SELECT DISTINCT YEAR(tanggal) AS y FROM notulensi ORDER BY y DESC")->get(),
            'y'
        );

        return view('user/notulensi.php', [
            'notulensiList' => array_map(fn($r) => new Notulensi($r), $rows),
            'search'        => $search,
            'kategori'      => $kategori,
            'tahun'         => $tahun,
            'tahunList'     => $tahunList,
            'page'          => $page,
            'totalPages'    => $totalPages,
            'total'         => $total,
        ]);
    }

    public function show()
    {
        $id        = (int) ($_GET['id'] ?? 0);
        $notulensi = $id ? Notulensi::find($id) : null;

        if (!$notulensi) {
            abort(404);
        }

        return view('user/detail-notulensi.php', ['notulensi' => $notulensi]);
    }

    // ------------------------------------------------------------------
    // Admin (route dibatasi ['auth','rw'])
    // ------------------------------------------------------------------
    public function create()
    {
        return view('admin/tambah-notulensi.php', ['user' => User::current()]);
    }

    private function input(): array
    {
        $err = [];
        $d   = [
            'judul'            => trim((string) ($_POST['judul'] ?? '')),
            'kategori'         => (string) ($_POST['kategori'] ?? ''),
            'no_surat'         => trim((string) ($_POST['no_surat'] ?? '')) ?: null,
            'tanggal'          => (string) ($_POST['tanggal'] ?? ''),
            'waktu_mulai'      => trim((string) ($_POST['waktu_mulai'] ?? '')),
            'waktu_selesai'    => trim((string) ($_POST['waktu_selesai'] ?? '')) ?: null,
            'lokasi'           => trim((string) ($_POST['lokasi'] ?? '')),
            'notulis'          => trim((string) ($_POST['notulis'] ?? '')),
            'agenda'           => trim((string) ($_POST['agenda'] ?? '')),
            'hasil_pembahasan' => trim((string) ($_POST['hasil_pembahasan'] ?? '')),
            'keputusan_akhir'  => trim((string) ($_POST['keputusan_akhir'] ?? '')),
        ];

        if (!Validator::string($d['judul'], 3, 150))            { $err[] = 'Judul rapat harus 3-150 karakter.'; }
        if (!in_array($d['kategori'], self::KATEGORI, true))    { $err[] = 'Kategori rapat tidak valid.'; }
        if (!Validator::date($d['tanggal']))                    { $err[] = 'Tanggal rapat tidak valid.'; }
        if (!Validator::time($d['waktu_mulai']))                { $err[] = 'Waktu mulai tidak valid (format JJ:MM).'; }
        if ($d['waktu_selesai'] !== null && !Validator::time($d['waktu_selesai'])) { $err[] = 'Waktu selesai tidak valid.'; }
        if (!Validator::string($d['lokasi'], 2, 100))           { $err[] = 'Lokasi wajib diisi (maks. 100 karakter).'; }
        if (!Validator::string($d['notulis'], 2, 100))          { $err[] = 'Notulis wajib diisi (maks. 100 karakter).'; }
        if ($d['no_surat'] !== null && mb_strlen($d['no_surat']) > 50) { $err[] = 'Nomor surat maksimal 50 karakter.'; }
        foreach (['agenda' => 'Agenda', 'hasil_pembahasan' => 'Hasil pembahasan', 'keputusan_akhir' => 'Keputusan akhir'] as $k => $label) {
            if ($d[$k] === '') { $err[] = "{$label} wajib diisi."; }
        }

        return [$d, $err];
    }

    public function store()
    {
        [$d, $err] = $this->input();
        $file      = null;

        if (!$err) {
            try {
                $file = File::upload('lampiran', self::DIR, self::DOKUMEN);
            } catch (\RuntimeException $e) {
                $err[] = $e->getMessage();
            }
        }

        if ($err) {
            Session::flash('errors', $err);
            Session::flash('old', $_POST);
            return redirect('/admin/notulensi/create');
        }

        $d['file_lampiran'] = $file;
        $this->db()->query(
            "INSERT INTO notulensi
                (judul, kategori, no_surat, tanggal, waktu_mulai, waktu_selesai, lokasi, notulis, agenda, hasil_pembahasan, keputusan_akhir, file_lampiran)
             VALUES
                (:judul, :kategori, :no_surat, :tanggal, :waktu_mulai, :waktu_selesai, :lokasi, :notulis, :agenda, :hasil_pembahasan, :keputusan_akhir, :file_lampiran)",
            $d
        );

        Session::flash('sukses', 'Notulensi berhasil disimpan dan dipublikasikan.');

        return redirect('/admin/notulensi');
    }

    public function edit()
    {
        $id        = (int) ($_GET['id'] ?? 0);
        $notulensi = $id ? Notulensi::find($id) : null;

        if (!$notulensi) {
            abort(404);
        }

        return view('admin/edit-notulensi.php', ['notulensi' => $notulensi, 'user' => User::current()]);
    }

    public function update()
    {
        $id   = (int) ($_POST['id'] ?? 0);
        $lama = $id ? Notulensi::find($id) : null;

        if (!$lama) {
            abort(404);
        }

        [$d, $err] = $this->input();
        $baru      = null;

        if (!$err) {
            try {
                $baru = File::upload('lampiran', self::DIR, self::DOKUMEN);
            } catch (\RuntimeException $e) {
                $err[] = $e->getMessage();
            }
        }

        if ($err) {
            Session::flash('errors', $err);
            return redirect('/admin/notulensi/edit?id=' . $id);
        }

        $d['file_lampiran'] = $baru ?: $lama->file_lampiran;
        $d['id']            = $id;

        $this->db()->query(
            "UPDATE notulensi SET
                judul = :judul, kategori = :kategori, no_surat = :no_surat, tanggal = :tanggal,
                waktu_mulai = :waktu_mulai, waktu_selesai = :waktu_selesai, lokasi = :lokasi, notulis = :notulis,
                agenda = :agenda, hasil_pembahasan = :hasil_pembahasan, keputusan_akhir = :keputusan_akhir,
                file_lampiran = :file_lampiran
             WHERE id = :id",
            $d
        );

        if ($baru) {
            File::delete(self::DIR, $lama->file_lampiran);
        }

        Session::flash('sukses', 'Notulensi rapat berhasil diperbarui!');

        return redirect('/admin/notulensi');
    }

    public function destroy()
    {
        $id        = (int) ($_POST['id'] ?? 0);
        $notulensi = $id ? Notulensi::find($id) : null;

        if ($notulensi) {
            $this->db()->query("DELETE FROM notulensi WHERE id = :id", ['id' => $id]);
            File::delete(self::DIR, $notulensi->file_lampiran);
            Session::flash('sukses', 'Notulensi rapat berhasil dihapus.');
        }

        return redirect('/admin/notulensi');
    }

    /** Daftar kelola (login: RW & RT boleh melihat) */
    public function adminIndex()
    {
        $search   = trim((string) ($_GET['search'] ?? ''));
        $kategori = in_array($_GET['kategori'] ?? '', self::KATEGORI, true) ? $_GET['kategori'] : '';

        $sql    = "SELECT * FROM notulensi WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $sql .= " AND (judul LIKE :s1 OR hasil_pembahasan LIKE :s2 OR no_surat LIKE :s3)";
            $params['s1'] = $params['s2'] = $params['s3'] = "%{$search}%";
        }
        if ($kategori !== '') {
            $sql .= " AND kategori = :kategori";
            $params['kategori'] = $kategori;
        }

        $sql .= " ORDER BY tanggal DESC, id DESC";

        return view('admin/notulensi.php', [
            'notulensiList' => $this->db()->query($sql, $params)->get(),
            'search'        => $search,
            'kategori'      => $kategori,
        ]);
    }
}
