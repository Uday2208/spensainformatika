<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class FileStorageService
{
    /**
     * Upload a file and return the saved relative path/filename.
     * Supports both local storage and cloud disks seamlessly.
     */
    public static function upload(UploadedFile $file, string $directory = 'uploads'): string
    {
        // Deteksi apakah sedang berjalan di lingkungan Serverless Read-Only (Vercel / Lambda)
        $isServerless = isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || file_exists('/var/task');

        if ($isServerless) {
            // Lingkungan Serverless (Vercel): Simpan sebagai Micro-Data URI langsung ke database
            $mime = $file->getMimeType() ?: 'image/jpeg';
            $data = file_get_contents($file->getRealPath());
            // Kompres gambar sebelum masuk database (plan DB kecil):
            // maks 1200px JPEG q75, lalu diperkecil bertahap sampai
            // <= 600 KB agar Base64 tidak membengkakkan database
            // (audit butir 16).
            if (str_starts_with($mime, 'image/') && $mime !== 'image/gif' && function_exists('imagecreatefromstring')) {
                $img = @imagecreatefromstring($data);
                if ($img) {
                    foreach ([[1200, 75], [1000, 65], [800, 55], [640, 45]] as [$maksSisi, $kualitas]) {
                        $w = imagesx($img); $h = imagesy($img);
                        $salinan = $img;
                        if ($w > $maksSisi || $h > $maksSisi) {
                            $scale = $maksSisi / max($w, $h);
                            $salinan = imagescale($img, max(1, (int)($w*$scale)), max(1, (int)($h*$scale)));
                        }
                        ob_start(); imagejpeg($salinan, null, $kualitas); $compressed = ob_get_clean();
                        if ($compressed && strlen($compressed) < strlen($data)) { $data = $compressed; $mime = 'image/jpeg'; }
                        if (strlen($data) <= 600 * 1024) break;
                    }
                }
            }
            return 'data:' . $mime . ';base64,' . base64_encode($data);
        }

        $ekstensi = $file->guessExtension() ?: $file->getClientOriginalExtension();
        $filename = time() . '_' . Str::random(10) . '.' . $ekstensi;
        
        $disk = config('filesystems.default') ?: 'public';

        if (empty($disk) || $disk === 'public' || $disk === 'local' || !config()->has("filesystems.disks.{$disk}")) {
            // Environment Local (XAMPP): Simpan ke public_path
            $publicDir = public_path("uploads/{$directory}");
            if (!File::exists($publicDir)) {
                @File::makeDirectory($publicDir, 0755, true, true);
            }
            $file->move($publicDir, $filename);
            
            // Mirroring ke storage/app/public jika ada
            $storagePublicDir = storage_path("app/public/uploads/{$directory}");
            if (!File::exists($storagePublicDir)) {
                @File::makeDirectory($storagePublicDir, 0755, true, true);
            }
            @File::copy($publicDir . '/' . $filename, $storagePublicDir . '/' . $filename);
        } else {
            // Cloud disk (S3, R2, dll.)
            Storage::disk($disk)->putFileAs("uploads/{$directory}", $file, $filename, 'public');
        }

        return $filename;
    }

    /**
     * Delete a file safely from storage.
     */
    public static function delete(?string $filename, string $directory = 'uploads'): bool
    {
        if (empty($filename)) {
            return false;
        }

        // Jika data adalah Base64 Data URI, tidak ada file fisik yang perlu dihapus
        if (Str::startsWith($filename, 'data:')) {
            return true;
        }

        $disk = config('filesystems.default') ?: 'public';

        if (empty($disk) || $disk === 'public' || $disk === 'local' || !config()->has("filesystems.disks.{$disk}")) {
            $publicPath = public_path("uploads/{$directory}/" . $filename);
            if (File::exists($publicPath)) {
                @File::delete($publicPath);
            }

            $storagePath = storage_path("app/public/uploads/{$directory}/" . $filename);
            if (File::exists($storagePath)) {
                @File::delete($storagePath);
            }
            return true;
        } else {
            return Storage::disk($disk)->delete("uploads/{$directory}/" . $filename);
        }
    }

    /**
     * Get public URL of the file.
     */
    public static function url(?string $filename, string $directory = 'uploads'): string
    {
        if (empty($filename)) {
            return '';
        }

        // Jika URL eksternal (Cloud Image Provider seperti ImgBB, Cloudinary, S3, dll.)
        if (Str::startsWith($filename, ['http://', 'https://'])) {
            return $filename;
        }

        // Jika Base64 Data URI (gambar, pdf, dokumen)
        if (Str::startsWith($filename, 'data:')) {
            return $filename;
        }

        $disk = config('filesystems.default') ?: 'public';

        if (empty($disk) || $disk === 'public' || $disk === 'local' || !config()->has("filesystems.disks.{$disk}")) {
            return asset("uploads/{$directory}/" . $filename);
        }

        return Storage::disk($disk)->url("uploads/{$directory}/" . $filename);
    }
}
