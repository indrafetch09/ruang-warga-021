<?php

namespace App\Controllers;

use Core\App;
use Core\Database;

class StatistikController
{
    public function index()
    {
        $db = App::resolve(Database::class);

        $one = fn(string $sql) => (int) ($db->query($sql)->find()['total'] ?? 0);

        $totalWarga = $one("SELECT COUNT(id) AS total FROM warga WHERE status_verifikasi = 'verified'");
        $totalKK    = $one("SELECT COUNT(id) AS total FROM warga WHERE status_verifikasi = 'verified' AND status_keluarga = 'kepala_keluarga'");
        $totalAll   = $one("SELECT COUNT(id) AS total FROM warga");

        $pctVerified = $totalAll > 0 ? round(($totalWarga / $totalAll) * 100) . '%' : '0%';

        $summaryData = [
            'total_kk'   => $totalKK,
            'total_jiwa' => $totalWarga,
            'total_rt'   => 10,
            'verifikasi' => $pctVerified,
        ];

        $rows = $db->query(
            "SELECT rt,
                    SUM(status_keluarga = 'kepala_keluarga') AS kk,
                    COUNT(id) AS jiwa
             FROM warga
             WHERE status_verifikasi = 'verified'
             GROUP BY rt"
        )->get();

        $listDataRt = $chartBarLabels = $chartBarKk = $chartBarJiwa = [];
        for ($i = 1; $i <= 10; $i++) {
            $listDataRt[$i]   = ['kk' => 0, 'jiwa' => 0];
            $chartBarLabels[] = 'RT ' . sprintf('%02d', $i);
        }
        foreach ($rows as $r) {
            $n = (int) $r['rt'];
            if ($n >= 1 && $n <= 10) {
                $listDataRt[$n] = ['kk' => (int) $r['kk'], 'jiwa' => (int) $r['jiwa']];
            }
        }
        for ($i = 1; $i <= 10; $i++) {
            $chartBarKk[]   = $listDataRt[$i]['kk'];
            $chartBarJiwa[] = $listDataRt[$i]['jiwa'];
        }

        $genderStats = ['L' => 0, 'P' => 0];
        foreach ($db->query("SELECT jenis_kelamin, COUNT(id) AS total FROM warga WHERE status_verifikasi = 'verified' GROUP BY jenis_kelamin")->get() as $g) {
            $jk = strtoupper($g['jenis_kelamin'] ?? '');
            if (isset($genderStats[$jk])) {
                $genderStats[$jk] = (int) $g['total'];
            }
        }

        // Warga tanpa tanggal lahir otomatis tidak masuk kelompok mana pun
        $u = $db->query(
            "SELECT
                COALESCE(SUM(TIMESTAMPDIFF(YEAR, tanggal_lahir, CURDATE()) < 12), 0) AS anak,
                COALESCE(SUM(TIMESTAMPDIFF(YEAR, tanggal_lahir, CURDATE()) BETWEEN 12 AND 25), 0) AS remaja,
                COALESCE(SUM(TIMESTAMPDIFF(YEAR, tanggal_lahir, CURDATE()) BETWEEN 26 AND 59), 0) AS dewasa,
                COALESCE(SUM(TIMESTAMPDIFF(YEAR, tanggal_lahir, CURDATE()) >= 60), 0) AS lansia
             FROM warga WHERE status_verifikasi = 'verified' AND tanggal_lahir IS NOT NULL"
        )->find();

        return view('user/statistik.php', [
            'summaryData'     => $summaryData,
            'listDataRt'      => $listDataRt,
            'genderStats'     => $genderStats,
            'chartBarLabels'  => $chartBarLabels,
            'chartBarKk'      => $chartBarKk,
            'chartBarJiwa'    => $chartBarJiwa,
            'chartGenderData' => [$genderStats['L'], $genderStats['P']],
            'chartUsiaData'   => [(int) $u['anak'], (int) $u['remaja'], (int) $u['dewasa'], (int) $u['lansia']],
        ]);
    }
}
