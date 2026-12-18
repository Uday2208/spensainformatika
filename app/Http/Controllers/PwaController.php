<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\PwaIkon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PwaController extends Controller
{
    public function manifest(): Response
    {
        $manifest = [
            'name' => 'Spensa Informatika',
            'short_name' => 'Spensa Informatika',
            'description' => 'Portal pembelajaran Informatika SMP Negeri 1 Sumedang.',
            'lang' => 'id',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'theme_color' => '#173a63',
            'background_color' => '#faf8f3',
            'icons' => [
                ['src' => '/pwa/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/pwa/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'maskable'],
                ['src' => '/pwa/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/pwa/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];

        return response(json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 200, [
            'Content-Type' => 'application/manifest+json; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function icon(Request $request, int $size): Response
    {
        abort_unless(in_array($size, [192, 512], true), 404);

        $logo = (string) (Setting::publik()['app_logo'] ?? '');
        $etag = '"' . hash('sha256', $size . '|' . $logo) . '"';
        if ($request->header('If-None-Match') === $etag) {
            return response('', 304, ['ETag' => $etag]);
        }

        // Runtime tanpa GD memakai ikon logo resmi yang tertanam.
        $png = function_exists('imagecreatetruecolor')
            ? $this->buatIkonPng($size, $logo)
            : (PwaIkon::png($size) ?? $this->buatIkonPng($size, $logo));

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
            'ETag' => $etag,
        ]);
    }

    public function offline()
    {
        return response()->view('pwa.offline')->header('Cache-Control', 'public, max-age=3600');
    }

    private function buatIkonPng(int $size, string $logo): string
    {
        $kanvas = imagecreatetruecolor($size, $size);
        // Latar kertas hangat identitas sekolah; logo di tengah dengan
        // ruang aman maskable agar tidak terpotong bentuk ikon HP.
        $latar = imagecolorallocate($kanvas, 0xfa, 0xf8, 0xf3);
        imagefill($kanvas, 0, 0, $latar);

        $sumber = $this->bacaLogo($logo);
        if ($sumber !== null) {
            $lebarAsli = imagesx($sumber);
            $tinggiAsli = imagesy($sumber);
            $kotak = (int) round($size * 0.76);
            $skala = min($kotak / max(1, $lebarAsli), $kotak / max(1, $tinggiAsli));
            $lebar = max(1, (int) round($lebarAsli * $skala));
            $tinggi = max(1, (int) round($tinggiAsli * $skala));
            imagecopyresampled(
                $kanvas,
                $sumber,
                intdiv($size - $lebar, 2),
                intdiv($size - $tinggi, 2),
                0,
                0,
                $lebar,
                $tinggi,
                $lebarAsli,
                $tinggiAsli
            );
            imagedestroy($sumber);
        } else {
            // Cadangan bila logo belum diatur: bidang biru sekolah + huruf S.
            $biru = imagecolorallocate($kanvas, 0x17, 0x3a, 0x63);
            $putih = imagecolorallocate($kanvas, 0xff, 0xff, 0xff);
            $margin = (int) round($size * 0.12);
            imagefilledrectangle($kanvas, $margin, $margin, $size - $margin, $size - $margin, $biru);
            $font = 5;
            $teks = 'S';
            imagestring(
                $kanvas,
                $font,
                intdiv($size - imagefontwidth($font) * strlen($teks), 2),
                intdiv($size - imagefontheight($font), 2),
                $teks,
                $putih
            );
        }

        ob_start();
        imagepng($kanvas);
        $png = (string) ob_get_clean();
        imagedestroy($kanvas);

        return $png;
    }

    private function bacaLogo(string $logo): mixed
    {
        if ($logo === '' || !function_exists('imagecreatefromstring')) {
            return null;
        }

        $data = null;
        if (str_starts_with($logo, 'data:image')) {
            $koma = strpos($logo, ',');
            if ($koma !== false) {
                $data = base64_decode(substr($logo, $koma + 1), true) ?: null;
            }
        } else {
            $path = public_path('uploads/logo/' . basename($logo));
            if (is_file($path)) {
                $data = file_get_contents($path) ?: null;
            }
        }

        if ($data === null) {
            return null;
        }

        $img = @imagecreatefromstring($data);

        return $img === false ? null : $img;
    }
}
