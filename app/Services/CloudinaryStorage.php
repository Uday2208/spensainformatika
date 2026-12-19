<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Object storage gambar Cloudinary (paket gratis, tanpa kartu).
 * Upload/destroy bertanda tangan server-side; secret hanya dari env
 * Vercel (CLOUDINARY_API_SECRET), tidak pernah dikirim ke browser.
 * Bila env belum diisi atau Cloudinary gagal, pemanggil memakai
 * fallback lama (data URI di database / file lokal) agar upload
 * pengguna tidak pernah putus gara-gara storage eksternal.
 */
class CloudinaryStorage
{
    public static function terkonfigurasi(): bool
    {
        return filled(config('services.cloudinary.cloud_name'))
            && filled(config('services.cloudinary.api_key'))
            && filled(config('services.cloudinary.api_secret'));
    }

    /** Upload bytes gambar; kembalikan secure_url atau null bila gagal. */
    public static function uploadBytes(string $bytes, string $mime, string $directory): ?string
    {
        if (!self::terkonfigurasi() || !str_starts_with($mime, 'image/') || $bytes === '' || strlen($bytes) > 10 * 1024 * 1024) {
            return null;
        }
        $folder = trim((string) config('services.cloudinary.folder', 'spensainformatika'), '/') . '/' . trim($directory, '/');
        $params = [
            'folder' => $folder,
            'overwrite' => 'false',
            'public_id' => now()->format('YmdHis') . '_' . Str::lower(Str::random(12)),
            'timestamp' => (string) time(),
        ];
        $ext = match ($mime) {
            'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', default => 'jpg',
        };
        try {
            $response = Http::timeout(20)->attach('file', $bytes, 'gambar.' . $ext)
                ->post(self::endpoint('image/upload'), $params + [
                    'api_key' => (string) config('services.cloudinary.api_key'),
                    'signature' => self::tandaTangan($params),
                ]);
            $url = $response->successful() ? (string) $response->json('secure_url', '') : '';
            if (str_starts_with($url, 'https://res.cloudinary.com/')) {
                return $url;
            }
            Log::warning('Cloudinary upload gagal, fallback storage lama', ['status' => $response->status()]);
        } catch (\Throwable $e) {
            Log::warning('Cloudinary upload error, fallback storage lama', ['error' => $e->getMessage()]);
        }
        return null;
    }

    /** Hapus aset dari URL Cloudinary kita; URL lain diabaikan. */
    public static function deleteUrl(?string $url): bool
    {
        $publicId = self::publicIdDariUrl($url);
        if ($publicId === null || !self::terkonfigurasi()) {
            return false;
        }
        $params = ['public_id' => $publicId, 'timestamp' => (string) time()];
        try {
            $response = Http::timeout(15)->asForm()->post(self::endpoint('image/destroy'), $params + [
                'api_key' => (string) config('services.cloudinary.api_key'),
                'signature' => self::tandaTangan($params),
            ]);
            return $response->successful() && in_array($response->json('result'), ['ok', 'not found'], true);
        } catch (\Throwable $e) {
            Log::warning('Cloudinary destroy error', ['error' => $e->getMessage()]);
            return false;
        }
    }

    public static function publicIdDariUrl(?string $url): ?string
    {
        if (!$url || !preg_match('#^https://res\.cloudinary\.com/([^/]+)/image/upload/(?:v\d+/)?(.+)$#', $url, $m)) {
            return null;
        }
        if ($m[1] !== (string) config('services.cloudinary.cloud_name')) {
            return null;
        }
        $path = urldecode($m[2]);
        return preg_replace('/\.[a-z0-9]+$/i', '', $path) ?: null;
    }

    private static function endpoint(string $aksi): string
    {
        return 'https://api.cloudinary.com/v1_1/' . config('services.cloudinary.cloud_name') . '/' . $aksi;
    }

    private static function tandaTangan(array $params): string
    {
        ksort($params);
        $bagian = [];
        foreach ($params as $k => $v) {
            $bagian[] = $k . '=' . $v;
        }
        return sha1(implode('&', $bagian) . config('services.cloudinary.api_secret'));
    }
}
