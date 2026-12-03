<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Saves listing photos straight into public/uploads (works on cPanel without storage:link).
 * With GD it saves a large JPEG (max 1600px) and a thumbnail (max 600px), both with the Trilink
 * watermark (public/assets/watermark.png) in the bottom-right corner.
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
        $this->watermark($dst);
        imageinterlace($dst, true);
        imagejpeg($dst, $dest, $quality);
        imagedestroy($dst);
    }

    /** Logo in the bottom-right corner, about a fifth of the photo width (never tiny on small photos). */
    private function watermark(\GdImage $img): void
    {
        static $mark = null;
        $mark ??= is_file($f = public_path('assets/watermark.png')) ? @imagecreatefrompng($f) : false;
        if (! $mark) {
            return;
        }
        [$w, $h] = [imagesx($img), imagesy($img)];
        $mw = (int) max(90, min($w * 0.2, 340));
        $mh = (int) round(imagesy($mark) * $mw / imagesx($mark));
        if ($mw > $w * 0.6 || $mh > $h * 0.6) {
            return; // photo too small to mark sensibly
        }
        $margin = (int) max(8, $w * 0.02);
        imagealphablending($img, true);
        imagecopyresampled($img, $mark, $w - $mw - $margin, $h - $mh - $margin, 0, 0, $mw, $mh, imagesx($mark), imagesy($mark));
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
