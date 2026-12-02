<?php

namespace App\Controllers;

use App\Models\Notulensi;
use App\Models\User;
use App\Models\Warga;
use Core\App;
use Core\Database;

class AdminController
{
    public function dashboard()
    {
        $db   = App::resolve(Database::class);
        $user = User::current();

        // Pengurus RT hanya melihat data wilayahnya
        $rt = $user->isRt() ? $user->getRtAssigned() : null;

        $countWarga = function (string $cond = '') use ($db, $rt): int {
            $where  = $cond ? [$cond] : [];
            $params = [];
            if ($rt) {
                $where[]       = 'rt = :rt';
                $params['rt']  = $rt;
            }
            $sql = 'SELECT COUNT(id) AS c FROM warga' . ($where ? ' WHERE ' . implode(' AND ', $where) : '');

            return (int) ($db->query($sql, $params)->find()['c'] ?? 0);
        };

        $count = fn(string $table) => (int) ($db->query("SELECT COUNT(id) AS c FROM {$table}")->find()['c'] ?? 0);

        $recentSql = "SELECT * FROM warga" . ($rt ? " WHERE rt = :rt" : "") . " ORDER BY created_at DESC LIMIT 5";
        $recent    = $db->query($recentSql, $rt ? ['rt' => $rt] : [])->get();

        $perRtSql = "SELECT rt, COUNT(id) AS total FROM warga" . ($rt ? " WHERE rt = :rt" : "") . " GROUP BY rt ORDER BY rt ASC";
        $wargaPerRt = [];
        foreach ($db->query($perRtSql, $rt ? ['rt' => $rt] : [])->get() as $row) {
            $wargaPerRt[(int) $row['rt']] = (int) $row['total'];
        }

        $notulen = $db->query("SELECT * FROM notulensi ORDER BY tanggal DESC LIMIT 5")->get();

        return view('admin/dashboard.php', [
            'user'            => $user,
            'totalWarga'      => $countWarga(),
            'totalKK'         => $countWarga("status_keluarga = 'kepala_keluarga'"),
            'totalVerified'   => $countWarga("status_verifikasi = 'verified'"),
            'totalPending'    => $countWarga("status_verifikasi = 'pending'"),
            'totalPengumuman' => $count('pengumuman'),
            'totalNotulensi'  => $count('notulensi'),
            'totalGaleri'     => $count('galeri'),
            'recentWarga'     => array_map(fn($r) => new Warga($r), $recent),
            'recentNotulensi' => array_map(fn($r) => new Notulensi($r), $notulen),
            'wargaPerRt'      => $wargaPerRt,
        ]);
    }
}
