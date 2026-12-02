<?php

namespace App\Controllers;

use App\Models\User;
use App\Models\Warga;
use Core\App;
use Core\Crypt;
use Core\Database;
use Core\Session;
use Core\Validator;

class WargaController
{
    private function me(): User
    {
        return User::current();
    }

    private function db(): Database
    {
        return App::resolve(Database::class);
    }

    private function readNik($raw): string
    {
        $raw = (string) $raw;
        if ($raw === '') {
            return '';
        }
        $plain = Crypt::decrypt($raw);

        return ($plain !== false && $plain !== '') ? $plain : $raw;
    }

    /** Tambahkan nik_readable / nik_masked / nik_kk_readable ke setiap Warga. */
    private function decorate(array $list): array
    {
        foreach ($list as $w) {
            $nik = $this->readNik($w->nik ?? '');
            $kk  = $this->readNik($w->nik_kepala_keluarga ?? '');

            $w->nik_readable    = $nik;
            $w->nik_masked      = mask_nik($nik);
            $w->nik_kk_readable = $kk;
        }

        return $list;
    }

    /** RT hanya boleh menyentuh data wilayahnya sendiri. */
    private function authorizeRecord(array $warga, User $user): void
    {
        if ($user->isRt() && (int) $warga['rt'] !== (int) $user->getRtAssigned()) {
            abort(403);
        }
    }

    private function findOr404($id): array
    {
        $id = (int) $id;
        if ($id <= 0) {
            abort(404);
        }
        $w = $this->db()->query("SELECT * FROM warga WHERE id = :id", ['id' => $id])->find();
        if (!$w) {
            abort(404);
        }

        return $w;
    }

    // ------------------------------------------------------------------
    // Daftar
    // ------------------------------------------------------------------
    public function index()
    {
        $user = $this->me();

        if ($user->isRw()) {
            $wargaList   = Warga::getByStatus('verified');
            $pendingList = Warga::getByStatus('pending');
        } elseif ($user->isRt() && $user->getRtAssigned()) {
            $rt          = $user->getRtAssigned();
            $wargaList   = Warga::getByRtAndStatus($rt, 'verified');
            $pendingList = Warga::getByRtAndStatus($rt, 'pending');
        } else {
            abort(403);
        }

        return view('admin/daftar-warga.php', [
            'user'        => $user,
            'wargaList'   => $this->decorate($wargaList),
            'pendingList' => $this->decorate($pendingList),
        ]);
    }

    public function create()
    {
        return view('admin/tambah-warga.php', ['user' => $this->me()]);
    }

    // ------------------------------------------------------------------
    // Validasi input form (dipakai store & update)
    // ------------------------------------------------------------------
    private function validated(array $in, User $user, ?int $ignoreId = null): array
    {
        $err = [];

        $nik   = preg_replace('/\D/', '', (string) ($in['nik'] ?? ''));
        $nikKk = preg_replace('/\D/', '', (string) ($in['nik_kepala_keluarga'] ?? ''));
        if (strlen($nik) !== 16)   { $err[] = 'NIK warga harus 16 digit angka.'; }
        if (strlen($nikKk) !== 16) { $err[] = 'NIK kepala keluarga harus 16 digit angka.'; }

        $hash = null;
        if (strlen($nik) === 16) {
            $hash = Crypt::hash($nik);
            if (Warga::nikHashExists($hash, $ignoreId)) {
                $err[] = 'NIK tersebut sudah terdaftar atas nama warga lain.';
            }
        }

        $nama = trim((string) ($in['nama'] ?? ''));
        if (!Validator::string($nama, 2, 100)) { $err[] = 'Nama lengkap wajib diisi (2-100 karakter).'; }

        $status = strtolower(trim((string) ($in['status_keluarga'] ?? 'famili_lain')));
        if (!in_array($status, Warga::STATUS_KELUARGA, true)) { $status = 'famili_lain'; }

        $jk = (string) ($in['jenis_kelamin'] ?? '');
        if (!in_array($jk, ['L', 'P'], true)) { $err[] = 'Jenis kelamin wajib dipilih.'; }

        $tgl = trim((string) ($in['tanggal_lahir'] ?? ''));
        if ($tgl === '') {
            $tgl = null;
        } elseif (!Validator::date($tgl) || $tgl > date('Y-m-d')) {
            $err[] = 'Tanggal lahir tidak valid.';
        }

        $agama = strtolower(trim((string) ($in['agama'] ?? '')));
        if ($agama === '') {
            $agama = null;
        } elseif (!in_array($agama, Warga::AGAMA, true)) {
            $err[] = 'Agama tidak valid.';
        }

        $pekerjaan = trim((string) ($in['pekerjaan'] ?? ''));
        if ($pekerjaan === '') {
            $pekerjaan = Warga::PEKERJAAN_DEFAULT;
        } elseif (!in_array($pekerjaan, Warga::PEKERJAAN, true)) {
            $err[] = 'Pekerjaan tidak valid.';
        }

        $rt = $user->isRt() ? (int) $user->getRtAssigned() : (int) ($in['rt'] ?? 0);
        if ($rt < 1 || $rt > 10) { $err[] = 'RT harus dipilih (01-10).'; }

        $blok  = trim((string) ($in['blok'] ?? ''));
        $nomor = trim((string) ($in['nomor'] ?? ''));
        if ($blok === '' || mb_strlen($blok) > 20)   { $err[] = 'Blok wajib diisi (maks. 20 karakter).'; }
        if ($nomor === '' || mb_strlen($nomor) > 20) { $err[] = 'Nomor rumah wajib diisi (maks. 20 karakter).'; }

        $tempat = trim((string) ($in['tempat_lahir'] ?? ''));
        if (mb_strlen($tempat) > 50) { $err[] = 'Tempat lahir maksimal 50 karakter.'; }

        $data = [
            'nik'                 => $nik !== '' ? Crypt::encrypt($nik) : '',
            'nik_hash'            => $hash,
            'nik_kepala_keluarga' => $nikKk !== '' ? Crypt::encrypt($nikKk) : '',
            'nama'                => $nama,
            'tempat_lahir'        => $tempat !== '' ? $tempat : null,
            'tanggal_lahir'       => $tgl,
            'jenis_kelamin'       => $jk,
            'rt'                  => sprintf('%02d', $rt),
            'blok'                => $blok,
            'nomor'               => $nomor,
            'agama'               => $agama,
            'pekerjaan'           => $pekerjaan,
            'status_keluarga'     => $status,
        ];

        return [$data, $err];
    }

    private function failBack(array $errors, string $to)
    {
        Session::flash('errors', $errors);
        Session::flash('old', $_POST);

        return redirect($to);
    }

    // ------------------------------------------------------------------
    // Simpan / ubah / hapus
    // ------------------------------------------------------------------
    public function store()
    {
        $user = $this->me();
        [$data, $err] = $this->validated($_POST, $user);

        if ($err) {
            return $this->failBack($err, '/admin/warga/create');
        }

        $data['status_verifikasi'] = $user->isRw() ? 'verified' : 'pending';
        $data['created_by']        = $user->id;

        $this->db()->query(
            "INSERT INTO warga
                (nik, nik_hash, nik_kepala_keluarga, nama, tempat_lahir, tanggal_lahir, jenis_kelamin, rt, blok, nomor, agama, pekerjaan, status_keluarga, status_verifikasi, created_by, created_at)
             VALUES
                (:nik, :nik_hash, :nik_kepala_keluarga, :nama, :tempat_lahir, :tanggal_lahir, :jenis_kelamin, :rt, :blok, :nomor, :agama, :pekerjaan, :status_keluarga, :status_verifikasi, :created_by, NOW())",
            $data
        );

        Session::flash('sukses', $user->isRt()
            ? 'Pengajuan warga baru berhasil dikirim dan menunggu persetujuan (ACC) dari RW.'
            : 'Data warga baru berhasil disimpan.');

        return redirect('/admin/warga');
    }

    public function edit()
    {
        $user  = $this->me();
        $warga = $this->findOr404($_GET['id'] ?? 0);
        $this->authorizeRecord($warga, $user);

        $warga['nik_readable']    = $this->readNik($warga['nik'] ?? '');
        $warga['nik_kk_readable'] = $this->readNik($warga['nik_kepala_keluarga'] ?? '');

        return view('admin/edit-warga.php', ['user' => $user, 'warga' => $warga]);
    }

    public function update()
    {
        $user     = $this->me();
        $existing = $this->findOr404($_POST['id'] ?? 0);
        $this->authorizeRecord($existing, $user);

        [$data, $err] = $this->validated($_POST, $user, (int) $existing['id']);
        if ($err) {
            return $this->failBack($err, '/admin/warga/edit?id=' . (int) $existing['id']);
        }

        // Perubahan oleh RT harus disetujui ulang oleh RW
        $data['status_verifikasi'] = $user->isRt() ? 'pending' : $existing['status_verifikasi'];
        $data['id']                = (int) $existing['id'];

        $this->db()->query(
            "UPDATE warga SET
                nik = :nik, nik_hash = :nik_hash, nik_kepala_keluarga = :nik_kepala_keluarga, nama = :nama,
                tempat_lahir = :tempat_lahir, tanggal_lahir = :tanggal_lahir, jenis_kelamin = :jenis_kelamin,
                rt = :rt, blok = :blok, nomor = :nomor, agama = :agama, pekerjaan = :pekerjaan,
                status_keluarga = :status_keluarga, status_verifikasi = :status_verifikasi
             WHERE id = :id",
            $data
        );

        Session::flash('sukses', $user->isRt()
            ? 'Data warga diperbarui dan dikirim ulang untuk persetujuan RW.'
            : 'Data warga berhasil diperbarui!');

        return redirect('/admin/warga');
    }

    public function approve()
    {
        $this->setVerification('verified', 'Data warga berhasil diverifikasi (ACC).');
    }

    public function reject()
    {
        $this->setVerification('rejected', 'Pengajuan data warga telah ditolak.');
    }

    private function setVerification(string $status, string $message): void
    {
        if (!$this->me()->isRw()) {
            abort(403);
        }

        $id = (int) ($_POST['warga_id'] ?? 0);
        if ($id > 0) {
            $this->db()->query("UPDATE warga SET status_verifikasi = :s WHERE id = :id", ['s' => $status, 'id' => $id]);
            Session::flash('sukses', $message);
        }

        redirect('/admin/warga');
    }

    public function destroy()
    {
        $user = $this->me();
        $id   = (int) ($_POST['id'] ?? $_POST['warga_id'] ?? 0);
        $w    = $this->findOr404($id);

        if ($user->isRt()) {
            $this->authorizeRecord($w, $user);
            if ($w['status_verifikasi'] !== 'pending') {
                Session::flash('error', 'Pengurus RT hanya dapat menghapus pengajuan yang masih menunggu persetujuan.');
                return redirect('/admin/warga');
            }
        }

        $dipakai = $this->db()->query("SELECT 1 FROM pengurus WHERE warga_id = :id LIMIT 1", ['id' => $id])->find();
        if ($dipakai) {
            Session::flash('error', 'Warga ini masih menjabat sebagai pengurus. Cabut jabatannya terlebih dahulu.');
            return redirect('/admin/warga');
        }

        $this->db()->query("DELETE FROM warga WHERE id = :id", ['id' => $id]);
        Session::flash('sukses', 'Data warga berhasil dihapus.');

        return redirect('/admin/warga');
    }

    // ------------------------------------------------------------------
    // Template CSV (cocok dengan parser import)
    // ------------------------------------------------------------------
    public function downloadTemplate()
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="template_warga.csv"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['No', 'Nama', 'NIK', 'NIK KK', 'Jenis Kelamin', 'Tempat, Tgl Lahir', 'Agama', 'Alamat', 'RT', 'Status Hubungan', 'Pekerjaan'], ';');
        // Awalan ' mencegah Excel mengubah NIK menjadi 3.60E+15 (dibuang otomatis saat import)
        fputcsv($out, [1, 'Budi Santoso', "'3603012345678901", "'3603012345678901", 'L', 'Tangerang, 17-08-1980', 'islam', 'Blok TA 14 No. 11', 5, 'Kepala Keluarga', 'Karyawan Swasta'], ';');
        fputcsv($out, [2, 'Siti Aminah', "'3603015678901234", "'3603012345678901", 'P', 'Jakarta, 02-05-1985', 'islam', 'Blok TA 14 No. 11', 5, 'Istri', 'Mengurus Rumah Tangga'], ';');
        fclose($out);
        exit;
    }

    // ------------------------------------------------------------------
    // Import CSV
    // ------------------------------------------------------------------
    public function import()
    {
        $user = $this->me();
        $db   = $this->db();
        $f    = $_FILES['file_import'] ?? null;

        if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) {
            Session::flash('error', 'Silakan pilih file CSV yang valid.');
            return redirect('/admin/warga');
        }
        if ($f['size'] > 5 * 1024 * 1024) {
            Session::flash('error', 'Ukuran file import maksimal 5 MB.');
            return redirect('/admin/warga');
        }
        if (!in_array(strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)), ['csv', 'txt'], true)) {
            Session::flash('error', 'Hanya file .csv yang diterima.');
            return redirect('/admin/warga');
        }

        $h = fopen($f['tmp_name'], 'r');
        if (!$h) {
            Session::flash('error', 'Gagal membaca file.');
            return redirect('/admin/warga');
        }

        if (fread($h, 4) === "PK\x03\x04") {
            fclose($h);
            Session::flash('error', 'File masih berformat .xlsx. Buka di Excel, Save As, pilih CSV (Comma delimited) (*.csv).');
            return redirect('/admin/warga');
        }
        rewind($h);

        // --- cari baris header (maks 15 baris pertama) ---
        $lines = [];
        for ($i = 0; $i < 15 && ($l = fgets($h)) !== false; $i++) {
            $lines[] = $l;
        }

        $headerIdx = null;
        foreach ($lines as $i => $l) {
            $low = strtolower($l);
            if (str_contains($low, 'nama') && str_contains($low, 'nik')) {
                $headerIdx = $i;
                break;
            }
        }
        if ($headerIdx === null) {
            fclose($h);
            Session::flash('error', 'Baris header tidak ditemukan. Gunakan template dan pastikan kolom Nama dan NIK ada.');
            return redirect('/admin/warga');
        }

        $hl    = $lines[$headerIdx];
        $count = [';' => substr_count($hl, ';'), ',' => substr_count($hl, ','), "\t" => substr_count($hl, "\t")];
        arsort($count);
        $delimiter = array_key_first($count);

        rewind($h);
        $header = null;
        for ($i = 0; $i <= $headerIdx; $i++) {
            $header = fgetcsv($h, 0, $delimiter);
        }
        $header[0] = ltrim((string) ($header[0] ?? ''), "\xEF\xBB\xBF");

        $map = $this->detectColumns($header);
        if (!isset($map['nik'], $map['nama'])) {
            fclose($h);
            Session::flash('error', 'Kolom NIK atau Nama tidak terdeteksi pada header.');
            return redirect('/admin/warga');
        }

        // --- siapkan data pembanding ---
        $existing = [];
        foreach ($db->query("SELECT nik_hash FROM warga WHERE nik_hash IS NOT NULL")->get() as $r) {
            $existing[$r['nik_hash']] = true;
        }

        $statusVerifikasi = $user->isRw() ? 'verified' : 'pending';
        $ok               = 0;
        $skipped          = [];
        $currentKkNik     = null;
        $line             = $headerIdx + 1;

        $db->connection->beginTransaction();

        try {
            while (($row = fgetcsv($h, 0, $delimiter)) !== false) {
                $line++;
                $row = array_map([$this, 'cleanCell'], $row);
                if (empty(array_filter($row, fn($v) => $v !== ''))) {
                    continue;
                }

                $get = fn(string $k) => isset($map[$k]) ? ($row[$map[$k]] ?? '') : '';

                $nikRaw = $get('nik');
                $nama   = $get('nama');

                if (preg_match('/^\d+(?:[.,]\d+)?E\+\d+$/i', $nikRaw)) {
                    $skipped[] = "Baris {$line}: NIK rusak format ilmiah Excel (3.60E+15). Format kolom NIK sebagai Text.";
                    continue;
                }
                $nik = preg_replace('/\D/', '', $nikRaw);

                if (strlen($nik) !== 16) {
                    $skipped[] = "Baris {$line}: NIK harus 16 digit.";
                    continue;
                }
                if ($nama === '') {
                    $skipped[] = "Baris {$line}: nama kosong.";
                    continue;
                }

                $hash = Crypt::hash($nik);
                if (isset($existing[$hash])) {
                    $skipped[] = "Baris {$line}: NIK sudah terdaftar ({$nama}).";
                    continue;
                }

                $jkRaw = strtoupper($get('jenis_kelamin'));
                if (str_starts_with($jkRaw, 'P') || str_contains($jkRaw, 'PEREMPUAN') || str_contains($jkRaw, 'WANITA')) {
                    $jk = 'P';
                } elseif (str_starts_with($jkRaw, 'L') || str_contains($jkRaw, 'LAKI') || str_contains($jkRaw, 'PRIA')) {
                    $jk = 'L';
                } else {
                    $skipped[] = "Baris {$line}: jenis kelamin tidak terbaca.";
                    continue;
                }

                $alamat = $get('alamat');
                $rtRaw  = $get('rt');
                if ($rtRaw === '' && preg_match('/RT\.?\s*([0-9]+)/i', $alamat, $m)) {
                    $rtRaw = $m[1];
                }
                $rt = $user->isRt() ? (int) $user->getRtAssigned() : (int) preg_replace('/\D/', '', $rtRaw);
                if ($rt < 1 || $rt > 10) {
                    $skipped[] = "Baris {$line}: RT tidak terbaca / di luar 01-10.";
                    continue;
                }

                $statusKel = $this->normalizeStatus($get('status_keluarga'));
                if ($statusKel === 'kepala_keluarga') {
                    $currentKkNik = $nik;
                    $nikKk        = $nik;
                } else {
                    $kkRaw = preg_replace('/\D/', '', $get('nik_kk'));
                    $nikKk = strlen($kkRaw) === 16 ? $kkRaw : ($currentKkNik ?? $nik);
                }

                [$blok, $nomor] = $this->parseAlamat($alamat, $get('blok'), $get('nomor'));
                [$tempat, $tgl] = $this->parseTtl($get('ttl'));

                $db->query(
                    "INSERT INTO warga
                        (nik, nik_hash, nik_kepala_keluarga, nama, tempat_lahir, tanggal_lahir, jenis_kelamin, rt, blok, nomor, agama, pekerjaan, status_keluarga, status_verifikasi, created_by, created_at)
                     VALUES
                        (:nik, :nik_hash, :nik_kk, :nama, :tempat, :tgl, :jk, :rt, :blok, :nomor, :agama, :pekerjaan, :status_keluarga, :status_verifikasi, :created_by, NOW())",
                    [
                        'nik'               => Crypt::encrypt($nik),
                        'nik_hash'          => $hash,
                        'nik_kk'            => Crypt::encrypt($nikKk),
                        'nama'              => mb_substr($nama, 0, 100),
                        'tempat'            => $tempat !== null ? mb_substr($tempat, 0, 50) : null,
                        'tgl'               => $tgl,
                        'jk'                => $jk,
                        'rt'                => sprintf('%02d', $rt),
                        'blok'              => $blok,
                        'nomor'             => $nomor,
                        'agama'             => $this->normalizeAgama($get('agama')),
                        'pekerjaan'         => $this->normalizePekerjaan($get('pekerjaan')),
                        'status_keluarga'   => $statusKel,
                        'status_verifikasi' => $statusVerifikasi,
                        'created_by'        => $user->id,
                    ]
                );

                $existing[$hash] = true;
                $ok++;
            }

            $db->connection->commit();
        } catch (\Throwable $e) {
            $db->connection->rollBack();
            fclose($h);
            error_log((string) $e);
            Session::flash('error', 'Import dibatalkan karena terjadi kesalahan pada baris ' . $line . '. Tidak ada data yang tersimpan.');
            return redirect('/admin/warga');
        }

        fclose($h);

        if ($ok > 0) {
            Session::flash('sukses', "Berhasil mengimpor {$ok} data warga.");
        }
        if ($skipped) {
            $shown = array_slice($skipped, 0, 8);
            $more  = count($skipped) > 8 ? ' ... dan ' . (count($skipped) - 8) . ' baris lain.' : '';
            Session::flash('error', count($skipped) . ' baris dilewati: ' . implode(' | ', $shown) . $more);
        }
        if ($ok === 0 && !$skipped) {
            Session::flash('error', 'Tidak ada data warga yang diimpor.');
        }

        return redirect('/admin/warga');
    }

    // ------------------------------------------------------------------
    // Helper import
    // ------------------------------------------------------------------
    private function cleanCell($v): string
    {
        $v = preg_replace('/[\r\n\t]+/', ' ', (string) $v);

        return trim(preg_replace('/\s+/', ' ', $v), " '\"");
    }

    private function detectColumns(array $header): array
    {
        $map = [];

        foreach ($header as $idx => $col) {
            $c = strtolower(trim(preg_replace('/[\xEF\xBB\xBF\r\n\t]/', ' ', (string) $col)));
            $c = preg_replace('/\([^)]*\)/', '', $c);
            $c = trim(preg_replace('/[^a-z0-9_ ]/', '', $c));

            if ($c === '' || in_array($c, ['no', 'no urut', 'nomor urut'], true)) {
                continue;
            }
            if (str_contains($c, 'orang tua') || str_contains($c, 'ayah') || str_contains($c, 'ibu') || str_contains($c, 'wali')) {
                continue;
            }

            if (str_contains($c, 'nik kk') || str_contains($c, 'no kk')) {
                $map['nik_kk'] = $idx;
            } elseif (str_contains($c, 'nik') || str_contains($c, 'ktp')) {
                $map['nik'] = $idx;
            } elseif (str_contains($c, 'hubungan') || str_contains($c, 'shdk') || str_contains($c, 'status keluarga') || str_contains($c, 'status dalam')) {
                $map['status_keluarga'] = $idx;
            } elseif (str_contains($c, 'nama')) {
                $map['nama'] ??= $idx;
            } elseif (str_contains($c, 'tempat') || str_contains($c, 'ttl') || str_contains($c, 'lahir')) {
                $map['ttl'] = $idx;
            } elseif (str_contains($c, 'kelamin') || $c === 'jk' || str_contains($c, 'gender')) {
                $map['jenis_kelamin'] = $idx;
            } elseif (str_contains($c, 'alamat') || str_contains($c, 'domisili')) {
                $map['alamat'] = $idx;
            } elseif ($c === 'rt' || str_contains($c, 'rukun tetangga')) {
                $map['rt'] = $idx;
            } elseif (str_contains($c, 'blok')) {
                $map['blok'] = $idx;
            } elseif (str_contains($c, 'no rumah') || str_contains($c, 'nomor rumah')) {
                $map['nomor'] = $idx;
            } elseif (str_contains($c, 'agama')) {
                $map['agama'] = $idx;
            } elseif (str_contains($c, 'pekerjaan') || str_contains($c, 'profesi')) {
                $map['pekerjaan'] = $idx;
            }
        }

        return $map;
    }

    private function normalizeStatus($raw): string
    {
        $c = strtolower(trim(preg_replace('/\s+/', ' ', (string) $raw)));

        if (str_contains($c, 'kepala') || str_contains($c, 'suami')) return 'kepala_keluarga';
        if (str_contains($c, 'istri')) return 'istri';
        if (str_contains($c, 'anak')) return 'anak';
        if (str_contains($c, 'orang tua') || str_contains($c, 'mertua') || str_contains($c, 'ayah') || str_contains($c, 'ibu')) return 'orang_tua';

        return 'famili_lain';
    }

    private function normalizeAgama($raw): ?string
    {
        $c = strtolower(trim((string) $raw));
        if ($c === '') return null;
        if (str_contains($c, 'islam')) return 'islam';
        if (str_contains($c, 'kristen') || str_contains($c, 'protestan')) return 'kristen';
        if (str_contains($c, 'katol') || str_contains($c, 'katho')) return 'katolik';
        if (str_contains($c, 'hindu')) return 'hindu';
        if (str_contains($c, 'budh') || str_contains($c, 'budd')) return 'buddha';
        if (str_contains($c, 'konghu') || str_contains($c, 'khonghu')) return 'konghucu';

        return null;
    }

    private function parseTtl($raw): array
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return [null, null];
        }

        $tempat = null;
        $tglStr = $raw;
        if (str_contains($raw, ',')) {
            [$t, $tglStr] = array_map('trim', explode(',', $raw, 2));
            $tempat = $t !== '' ? $t : null;
        }

        $tgl = null;
        if (preg_match('/(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})/', $tglStr, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            $tgl = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        } elseif (preg_match('/(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})/', $tglStr, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $tgl = sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        }

        if ($tgl !== null && $tgl > date('Y-m-d')) {
            $tgl = null;
        }

        return [$tempat, $tgl];
    }

    private function normalizePekerjaan($raw): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', preg_replace('/[\r\n\t]+/', ' ', (string) $raw)));
        if ($clean === '') {
            return Warga::PEKERJAAN_DEFAULT;
        }

        if (str_contains($clean, '-')) {
            $parts = explode('-', $clean);
            $clean = trim(end($parts));
        }

        $lower = strtolower($clean);

        foreach (Warga::PEKERJAAN as $item) {
            if (strtolower($item) === $lower) {
                return $item;
            }
        }

        $rules = [
            ['swasta|karyawan', 'Karyawan Swasta'],
            ['rumah tangga|irt|pengurus rumah|mengurus', 'Mengurus Rumah Tangga'],
            ['pelajar|mahasis', 'Pelajar/Mahasiswa'],
            ['blm|belum|tidak bekerja', 'Belum/Tidak Bekerja'],
            ['wira|usaha', 'Wiraswasta'],
            ['pns|pegawai negeri|asn', 'Pegawai Negeri Sipil (PNS)'],
            ['dokter', 'Dokter'], ['perawat', 'Perawat'], ['bidan', 'Bidan'],
            ['bumn', 'Karyawan BUMN'], ['bumd', 'Karyawan BUMD'], ['honorer', 'Karyawan Honorer'],
            ['guru', 'Guru'], ['dosen', 'Dosen'],
            ['tni|tentara', 'Tentara Nasional Indonesia (TNI)'],
            ['polri|polisi', 'Kepolisian RI (POLRI)'],
            ['dagang', 'Pedagang'], ['pensiun', 'Pensiunan'],
            ['buruh', 'Buruh Harian Lepas'], ['sopir|driver', 'Sopir'],
            ['tani|kebun', 'Petani / Pekebun'],
        ];

        foreach ($rules as [$pattern, $result]) {
            if (preg_match('/' . $pattern . '/', $lower)) {
                return $result;
            }
        }

        return 'Lainnya';
    }

    private function parseAlamat($alamatRaw, $blokInput = '', $nomorInput = ''): array
    {
        $blok  = trim((string) $blokInput);
        $nomor = trim((string) $nomorInput);

        if ($alamatRaw !== '' && $alamatRaw !== null) {
            $raw = trim(preg_replace('/\s+/', ' ', preg_replace('/[\r\n\t]+/', ' ', (string) $alamatRaw)));

            if ($nomor === '' || $nomor === '-') {
                if (preg_match('/(?:NO\.?|NOMOR|KAV\.?|UNIT)\s*[:.]?\s*([0-9A-Z\/\-\.]+)/i', $raw, $m)) {
                    $nomor = trim($m[1], " .,-");
                } elseif (preg_match('/-\s*([0-9A-Z\/\.]+)$/i', $raw, $m)) {
                    $nomor = trim($m[1], " .,-");
                } elseif (preg_match('/\/([0-9A-Z\-]+)$/i', $raw, $m)) {
                    $nomor = trim($m[1], " .,-");
                }
            }

            if ($blok === '' || $blok === '-') {
                if (preg_match('/(?:JL\.?|JALAN|GG\.?|GANG|KOMP\.?|KOMPLEK)\s+([A-Z0-9\.\s\/-]+?)(?=\s*(?:NO|NOMOR|RT|RW|-|\/|,|$))/i', $raw, $m)) {
                    $blok = trim($m[0], " -.,");
                } elseif (preg_match('/(?:BLOK|BLK)\s*[:.]?\s*([A-Z0-9\.\s\/-]+?)(?=\s*(?:NO|NOMOR|RT|RW|-|\/|,|$))/i', $raw, $m)) {
                    $blok = trim(trim(str_replace(['.', ':'], '', $m[1])), " -.,");
                } else {
                    $c = preg_replace('/(?:NO\.?|NOMOR|KAV\.?|UNIT)\s*[:.]?\s*[0-9A-Z\/\-\.]+/i', '', $raw);
                    $c = preg_replace('/-\s*[0-9A-Z\/\.]+$/i', '', $c);
                    $c = preg_replace('/RT\.?\s*[0-9]+\s*(?:RW\.?\s*[0-9]+)?/i', '', $c);
                    $c = trim(preg_replace('/^[^,]+,\s*/', '', $c));
                    $blok = trim($c, " ,.-");
                }
            }
        }

        return [
            $blok !== '' ? mb_substr($blok, 0, 20) : '-',
            $nomor !== '' ? mb_substr($nomor, 0, 20) : '-',
        ];
    }
}
