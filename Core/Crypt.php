<?php

namespace Core;

use Exception;

/**
 * Format baru  : "v2:" + base64(iv12 | tag16 | ciphertext)  (AES-256-GCM, terautentikasi)
 * Format lama  : base64(iv16 | ciphertext)                    (AES-256-CBC) -> hanya bisa DIBACA
 * APP_KEY wajib diisi di .env (minimal 32 karakter acak). Tidak ada kunci default lagi.
 */
class Crypt
{
    private const LEGACY_DEFAULT_KEY = 'SistemInformasiRW21-RahasiaSuper'; // hanya untuk membaca data lama
    private const PREFIX = 'v2:';

    private static function appKey(?string $key = null): string
    {
        $k = $key ?? env('APP_KEY');
        if (!is_string($k) || strlen($k) < 16) {
            throw new Exception('APP_KEY belum diset (atau terlalu pendek) di file .env');
        }
        return $k;
    }

    public static function encrypt(string $data, ?string $key = null): string
    {
        $k   = hash('sha256', self::appKey($key), true);
        $iv  = random_bytes(12);
        $tag = '';

        $ct = openssl_encrypt($data, 'aes-256-gcm', $k, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($ct === false) {
            throw new Exception('Gagal melakukan enkripsi data.');
        }

        return self::PREFIX . base64_encode($iv . $tag . $ct);
    }

    /** @return string|false */
    public static function decrypt(string $payload, ?string $key = null)
    {
        if ($payload === '') {
            return false;
        }

        if (str_starts_with($payload, self::PREFIX)) {
            $raw = base64_decode(substr($payload, strlen(self::PREFIX)), true);
            if ($raw === false || strlen($raw) < 29) {
                return false;
            }
            $k = hash('sha256', self::appKey($key), true);
            return openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $k, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        }

        return self::decryptLegacy($payload, $key);
    }

    private static function decryptLegacy(string $payload, ?string $key)
    {
        $raw = base64_decode($payload, true);
        if ($raw === false) {
            return false;
        }

        $ivLen = openssl_cipher_iv_length('AES-256-CBC');
        $iv    = substr($raw, 0, $ivLen);
        $enc   = substr($raw, $ivLen);

        if (strlen($iv) !== $ivLen || $enc === '') {
            return false;
        }

        $candidates = array_filter([$key ?? env('APP_KEY'), self::LEGACY_DEFAULT_KEY]);

        foreach ($candidates as $k) {
            $plain = openssl_decrypt($enc, 'AES-256-CBC', $k, 0, $iv);
            // data kita hanya teks ASCII (NIK); tolak hasil sampah
            if ($plain !== false && preg_match('/^[\x20-\x7E]+$/', $plain)) {
                return $plain;
            }
        }

        return false;
    }

    /** Hash deterministik (blind index) untuk pencarian & deteksi duplikat NIK. */
    public static function hash(string $value): string
    {
        $normalized = preg_replace('/\D/', '', $value);
        return hash_hmac('sha256', $normalized, self::appKey());
    }
}
