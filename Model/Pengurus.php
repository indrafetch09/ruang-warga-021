<?php

namespace App\Models;

use Core\Model;

class Pengurus extends Model
{
    public static $table = 'pengurus';

    public const PERIODE_DEFAULT = '2025 - 2028';

    /** kategori_jabatan => jabatan yang valid (harus sama dengan ENUM DB & script.js) */
    public const JABATAN = [
        'penasehat'     => ['Penasehat'],
        'ketua'         => ['Ketua RW 021'],
        'sekretaris'    => ['Sekretaris'],
        'bendahara'     => ['Bendahara'],
        'seksi'         => ['Pembangunan & Infrastruktur', 'Keamanan & Ketertiban', 'Pemberdayaan Masyarakat', 'Kepemudaan, Olah Raga & Seni', 'Humas'],
        'tim_pendukung' => ['Team Kebersihan', 'Hansip', 'Karang Taruna', 'PKK', 'Posyandu'],
        'ketua_rt'      => ['Ketua RT 001', 'Ketua RT 002', 'Ketua RT 003', 'Ketua RT 004', 'Ketua RT 005', 'Ketua RT 006', 'Ketua RT 007', 'Ketua RT 008', 'Ketua RT 009', 'Ketua RT 010'],
    ];

    public const URUTAN = [
        'penasehat' => 1, 'ketua' => 2, 'sekretaris' => 3, 'bendahara' => 4,
        'seksi' => 5, 'tim_pendukung' => 6, 'ketua_rt' => 7,
    ];

    /** Kategori yang hanya boleh dipegang satu orang per jabatan */
    public const UNIK = ['ketua', 'sekretaris', 'bendahara', 'ketua_rt'];

    public function warga()
    {
        return $this->belongsTo(Warga::class, 'warga_id');
    }
}
