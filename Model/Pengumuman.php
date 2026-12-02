<?php

namespace App\Models;

use Core\App;
use Core\Database;
use Core\Model;

class Pengumuman extends Model
{
    public static $table = 'pengumuman';

    /** Key harus sama dengan ENUM kolom `kategori` (lihat database/migrations.sql: tambah 'umum'). */
    public const KATEGORI = [
        'urgent'   => 'Penting / Urgent',
        'kegiatan' => 'Kegiatan',
        'info'     => 'Informasi',
        'umum'     => 'Umum',
    ];

    public const KATEGORI_DEFAULT = 'umum';

    public static function labelKategori(?string $kategori): string
    {
        $kategori = strtolower(trim((string) $kategori));

        return self::KATEGORI[$kategori] ?? ucfirst($kategori ?: self::KATEGORI_DEFAULT);
    }

    public static function getPublished(?int $limit = null)
    {
        $db  = App::resolve(Database::class);
        $sql = "SELECT * FROM " . static::$table . " WHERE is_published = 1 ORDER BY tanggal_publikasi DESC, id DESC";

        if ($limit !== null) {
            $rows = $db->query($sql . " LIMIT :limit", ['limit' => $limit])->get();
        } else {
            $rows = $db->query($sql)->get();
        }

        return array_map(fn($row) => new static($row), $rows);
    }
}
