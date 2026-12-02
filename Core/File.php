<?php

namespace Core;

class File
{
    /**
     * @param array $opts ext[], mime[], max (byte), prefix, image (bool)
     * @return string|null nama file baru, atau null jika tidak ada file diunggah
     * @throws \RuntimeException pesan siap tampil ke pengguna
     */
    public static function upload(string $input, string $dir, array $opts): ?string
    {
        $f = $_FILES[$input] ?? null;

        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($f['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException(self::errorMessage($f['error']));
        }

        $max = $opts['max'] ?? 5 * 1024 * 1024;
        if ($f['size'] > $max) {
            throw new \RuntimeException('Ukuran file maksimal ' . round($max / 1048576) . ' MB.');
        }

        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $opts['ext'], true)) {
            throw new \RuntimeException('Format file tidak diizinkan. Hanya: ' . strtoupper(implode(', ', $opts['ext'])) . '.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!empty($opts['mime']) && !in_array($mime, $opts['mime'], true)) {
            throw new \RuntimeException('Isi file tidak sesuai dengan formatnya.');
        }

        if (!empty($opts['image']) && @getimagesize($f['tmp_name']) === false) {
            throw new \RuntimeException('File bukan gambar yang valid.');
        }

        $target = rtrim(base_path($dir), '/\\') . DIRECTORY_SEPARATOR;
        if (!is_dir($target) && !mkdir($target, 0755, true) && !is_dir($target)) {
            throw new \RuntimeException('Folder unggahan tidak dapat dibuat.');
        }

        $name = ($opts['prefix'] ?? '') . bin2hex(random_bytes(12)) . '.' . $ext;

        if (!move_uploaded_file($f['tmp_name'], $target . $name)) {
            throw new \RuntimeException('Sistem gagal memindahkan file unggahan.');
        }

        return $name;
    }

    public static function delete(string $dir, ?string $name): void
    {
        if (!$name) {
            return;
        }
        $path = rtrim(base_path($dir), '/\\') . DIRECTORY_SEPARATOR . basename($name);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private static function errorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas yang diizinkan server.',
            UPLOAD_ERR_PARTIAL                        => 'File hanya terunggah sebagian. Coba lagi.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Server tidak dapat menyimpan file sementara.',
            default                                   => 'Terjadi kesalahan saat mengunggah file.',
        };
    }
}
