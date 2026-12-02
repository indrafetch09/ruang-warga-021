<?php

namespace App\Controllers;

use App\Models\LaporanBulanan;
use Core\App;
use Core\Database;
use Core\Session;

/** index: ['auth'] | create & store: ['auth','rw'] */
class LaporanController
{
    private function db(): Database
    {
        return App::resolve(Database::class);
    }

    public function index()
    {
        $id = (int) ($_GET['id'] ?? 0);

        if ($id) {
            $laporan = LaporanBulanan::find($id);
            if (!$laporan) {
                abort(404);
            }
            return view('admin/laporan/show.view.php', ['heading' => 'Detail Laporan Bulanan', 'laporan' => $laporan]);
        }

        $rows = $this->db()->query('SELECT * FROM ' . LaporanBulanan::$table . ' ORDER BY tahun DESC, bulan DESC')->get();

        return view('admin/laporan/index.view.php', [
            'heading'  => 'Laporan Bulanan',
            'laporans' => array_map(fn($r) => new LaporanBulanan($r), $rows),
        ]);
    }

    public function create()
    {
        $id      = (int) ($_GET['id'] ?? 0);
        $laporan = $id ? LaporanBulanan::find($id) : null;

        if ($id && !$laporan) {
            abort(404);
        }

        return view('admin/laporan/create.view.php', [
            'heading' => $id ? 'Edit Laporan Bulanan' : 'Tambah Laporan Bulanan',
            'laporan' => $laporan,
        ]);
    }

    public function store()
    {
        $id    = (int) ($_POST['id'] ?? 0);
        $bulan = (int) ($_POST['bulan'] ?? 0);
        $tahun = (int) ($_POST['tahun'] ?? 0);

        if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
            Session::flash('error', 'Bulan (1-12) dan tahun (2000-2100) tidak valid.');
            redirect('/laporan/create' . ($id ? '?id=' . $id : ''));
        }

        $dupe = $this->db()->query(
            'SELECT id FROM ' . LaporanBulanan::$table . ' WHERE bulan = :b AND tahun = :t' . ($id ? ' AND id != :id' : '') . ' LIMIT 1',
            ['b' => $bulan, 't' => $tahun] + ($id ? ['id' => $id] : [])
        )->find();

        if ($dupe) {
            Session::flash('error', 'Laporan untuk bulan dan tahun tersebut sudah ada.');
            redirect('/laporan/create' . ($id ? '?id=' . $id : ''));
        }

        if ($id) {
            $this->db()->query(
                'UPDATE ' . LaporanBulanan::$table . ' SET bulan = :b, tahun = :t, updated_at = NOW() WHERE id = :id',
                ['b' => $bulan, 't' => $tahun, 'id' => $id]
            );
            Session::flash('sukses', 'Laporan bulanan berhasil diperbarui.');
        } else {
            $this->db()->query('INSERT INTO ' . LaporanBulanan::$table . ' (bulan, tahun) VALUES (:b, :t)', ['b' => $bulan, 't' => $tahun]);
            Session::flash('sukses', 'Laporan bulanan berhasil dibuat.');
        }

        redirect('/laporan');
    }
}
