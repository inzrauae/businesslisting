<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Saves listing photos straight into public/uploads (works on cPanel without storage:link).
 * With GD it saves a large JPEG (max 1600px) and a thumbnail (max 600px).
 */
class ImageService
{
    public function store(UploadedFile $file, string $folder = 'listings'): array
    {
        $dir = "uploads/{$folder}/" . now()->format('Y/m');
        $abs = public_path($dir);
        File::ensureDirectoryExists($abs, 0755);
        $name = Str::uuid()->toString();

        $src = function_exists('imagecreatefromstring') ? @imagecreatefromstring((string) file_get_contents($file->getRealPath())) : false;
        if (! $src) {
            $ext = strtolower($file->guessExtension() ?: 'jpg');
            $file->move($abs, "{$name}.{$ext}");

            return ['path' => "{$dir}/{$name}.{$ext}", 'thumb_path' => null];
        }

        $src = $this->orient($src, $file->getRealPath());
        $this->saveJpeg($src, 1600, "{$abs}/{$name}.jpg", 82);
        $this->saveJpeg($src, 600, "{$abs}/{$name}_t.jpg", 75);
        imagedestroy($src);

        return ['path' => "{$dir}/{$name}.jpg", 'thumb_path' => "{$dir}/{$name}_t.jpg"];
    }

    public function delete(?string ...$paths): void
    {
        foreach ($paths as $p) {
            if ($p && str_starts_with($p, 'uploads/')) {
                File::delete(public_path($p));
            }
        }
    }

    private function saveJpeg(\GdImage $src, int $max, string $dest, int $quality): void
    {
        [$w, $h] = [imagesx($src), imagesy($src)];
        $scale = min(1, $max / max($w, $h));
        [$nw, $nh] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // flatten PNG transparency
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imageinterlace($dst, true);
        imagejpeg($dst, $dest, $quality);
        imagedestroy($dst);
    }

    /** Phone photos are often stored sideways with an EXIF rotation flag. */
    private function orient(\GdImage $img, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }
        $o = (int) (@exif_read_data($path)['Orientation'] ?? 1);

        return match ($o) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => $img,
        };
    }
}
