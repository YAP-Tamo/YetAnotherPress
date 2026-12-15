<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImagePipeline
{
    public const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public static function settings(): array
    {
        return [
            'max_width' => max(0, min(4096, (int) SiteSetting::getValue('media_max_width', '1600'))),
            'quality' => max(50, min(98, (int) SiteSetting::getValue('media_quality', '85'))),
            'watermark_enabled' => SiteSetting::getValue('media_watermark_enabled', '1') === '1',
            'watermark_text' => (string) SiteSetting::getValue('media_watermark_text', '© RetroPC Lab TAMO-3'),
            'watermark_position' => (string) SiteSetting::getValue('media_watermark_position', 'bottom-right'),
        ];
    }

    /**
     * Extract safe camera/photo EXIF metadata (excluding GPS / personal location data).
     */
    public static function extractSafeExif(string $filePath, string $mime): array
    {
        if (!function_exists('exif_read_data') || !in_array($mime, ['image/jpeg', 'image/tiff'], true)) {
            return [];
        }

        $raw = @exif_read_data($filePath, 'IFD0,EXIF', true);
        if (!is_array($raw)) {
            return [];
        }

        $ifd0 = $raw['IFD0'] ?? [];
        $exif = $raw['EXIF'] ?? [];
        $result = [];

        $make = trim((string) ($ifd0['Make'] ?? ''));
        $model = trim((string) ($ifd0['Model'] ?? ''));
        if ($make !== '' || $model !== '') {
            $camera = ($make !== '' && $model !== '' && stripos($model, $make) === 0)
                ? $model
                : trim($make . ' ' . $model);
            $result['camera'] = mb_substr($camera, 0, 100);
        }

        $taken = trim((string) ($exif['DateTimeOriginal'] ?? $ifd0['DateTime'] ?? ''));
        if ($taken !== '') {
            // Convert YYYY:MM:DD HH:MM:SS -> YYYY-MM-DD HH:MM
            $normalized = preg_replace('/^(\d{4}):(\d{2}):(\d{2})\s+(\d{2}:\d{2}).*$/', '$1-$2-$3 $4', $taken);
            $result['taken_at'] = $normalized ?: $taken;
        }

        if (!empty($exif['ExposureTime'])) {
            $result['shutter'] = self::formatExposure((string) $exif['ExposureTime']);
        }
        if (!empty($exif['FNumber'])) {
            $f = self::evalFraction((string) $exif['FNumber']);
            if ($f > 0) {
                $result['aperture'] = 'f/' . round($f, 1);
            }
        }
        if (!empty($exif['ISOSpeedRatings'])) {
            $iso = is_array($exif['ISOSpeedRatings']) ? reset($exif['ISOSpeedRatings']) : $exif['ISOSpeedRatings'];
            if (is_numeric($iso)) {
                $result['iso'] = (int) $iso;
            }
        }
        if (!empty($exif['FocalLength'])) {
            $fl = self::evalFraction((string) $exif['FocalLength']);
            if ($fl > 0) {
                $result['focal_length'] = round($fl) . 'mm';
            }
        }
        if (!empty($ifd0['Orientation']) && is_numeric($ifd0['Orientation'])) {
            $result['orientation'] = (int) $ifd0['Orientation'];
        }

        return $result;
    }

    /**
     * Process uploaded image: EXIF extraction (GPS stripped on re-encode),
     * auto-orientation, auto-resize, optional watermark, and safe storage.
     */
    public static function processAndStore(UploadedFile $file, array $options = []): array
    {
        $realMime = (string) $file->getMimeType();
        if (!isset(self::ALLOWED_MIMES[$realMime])) {
            throw new \InvalidArgumentException('許可されていないファイル形式です（JPEG / PNG / GIF / WebP のみ）。');
        }

        $tmpPath = $file->getRealPath();
        $imgInfo = @getimagesize($tmpPath);
        if ($imgInfo === false) {
            throw new \InvalidArgumentException('画像データの検証に失敗しました。');
        }

        $cfg = self::settings();
        $maxWidth = array_key_exists('max_width', $options) ? (int) $options['max_width'] : $cfg['max_width'];
        $quality = $cfg['quality'];
        $applyWatermark = array_key_exists('apply_watermark', $options)
            ? (bool) $options['apply_watermark']
            : $cfg['watermark_enabled'];
        $watermarkText = trim((string) ($options['watermark_text'] ?? $cfg['watermark_text']));
        $watermarkPos = (string) ($options['watermark_position'] ?? $cfg['watermark_position']);

        $exif = self::extractSafeExif($tmpPath, $realMime);
        $orientation = (int) ($exif['orientation'] ?? 1);
        unset($exif['orientation']);

        $ext = self::ALLOWED_MIMES[$realMime];
        $filename = Str::uuid()->toString() . '.' . $ext;
        $dir = 'uploads/' . now()->format('Y/m');
        $diskPath = $dir . '/' . $filename;

        // Keep GIF as-is to preserve potential animations
        if ($realMime === 'image/gif' || !function_exists('imagecreatetruecolor')) {
            $stored = $file->storeAs($dir, $filename, 'public');
            return [
                'filename' => $filename,
                'disk_path' => $stored,
                'mime_type' => $realMime,
                'size_bytes' => $file->getSize(),
                'width' => $imgInfo[0] ?? null,
                'height' => $imgInfo[1] ?? null,
                'exif_json' => empty($exif) ? null : $exif,
                'watermarked' => false,
                'resized' => false,
            ];
        }

        $src = self::loadGdImage($tmpPath, $realMime);
        if (!$src) {
            throw new \InvalidArgumentException('画像の読み込みに失敗しました。');
        }

        // Auto-orient JPEG based on EXIF Orientation
        $src = self::applyOrientation($src, $orientation);

        $origW = imagesx($src);
        $origH = imagesy($src);
        $resized = false;

        // Auto-resize if larger than maxWidth (longest edge)
        if ($maxWidth > 0 && ($origW > $maxWidth || $origH > $maxWidth)) {
            $scale = $maxWidth / max($origW, $origH);
            $newW = max(1, (int) round($origW * $scale));
            $newH = max(1, (int) round($origH * $scale));

            $dst = imagecreatetruecolor($newW, $newH);
            if (in_array($realMime, ['image/png', 'image/webp'], true)) {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
                imagefill($dst, 0, 0, $transparent);
            }
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
            imagedestroy($src);
            $src = $dst;
            $resized = true;
        }

        $finalW = imagesx($src);
        $finalH = imagesy($src);

        // Apply watermark if enabled and image is large enough
        $watermarked = false;
        if ($applyWatermark && $watermarkText !== '' && $finalW >= 240 && $finalH >= 140) {
            self::applyWatermark($src, $watermarkText, $watermarkPos);
            $watermarked = true;
        }

        // Re-encode to memory buffer (automatically strips all EXIF including GPS)
        ob_start();
        if ($realMime === 'image/jpeg') {
            imagejpeg($src, null, $quality);
        } elseif ($realMime === 'image/png') {
            imagealphablending($src, false);
            imagesavealpha($src, true);
            imagepng($src, null, 6);
        } elseif ($realMime === 'image/webp' && function_exists('imagewebp')) {
            imagealphablending($src, false);
            imagesavealpha($src, true);
            imagewebp($src, null, $quality);
        } else {
            imagejpeg($src, null, $quality);
            $realMime = 'image/jpeg';
        }
        $binary = (string) ob_get_clean();
        imagedestroy($src);

        Storage::disk('public')->put($diskPath, $binary);

        return [
            'filename' => $filename,
            'disk_path' => $diskPath,
            'mime_type' => $realMime,
            'size_bytes' => strlen($binary),
            'width' => $finalW,
            'height' => $finalH,
            'exif_json' => empty($exif) ? null : $exif,
            'watermarked' => $watermarked,
            'resized' => $resized,
        ];
    }

    private static function loadGdImage(string $path, string $mime)
    {
        return match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };
    }

    private static function applyOrientation($img, int $orientation)
    {
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        if ($angle !== 0 && function_exists('imagerotate')) {
            $rotated = @imagerotate($img, $angle, 0);
            if ($rotated) {
                imagedestroy($img);
                return $rotated;
            }
        }
        return $img;
    }

    private static function applyWatermark($img, string $text, string $position): void
    {
        imagealphablending($img, true);
        $w = imagesx($img);
        $h = imagesy($img);
        $margin = max(12, (int) round(min($w, $h) * 0.02));

        $ttfPath = resource_path('fonts/watermark.ttf');
        if (function_exists('imagettftext') && file_exists($ttfPath)) {
            $fontSize = max(12, min(28, (int) round($w * 0.018)));
            $bbox = imagettfbbox($fontSize, 0, $ttfPath, $text);
            $textW = abs($bbox[2] - $bbox[0]);
            $textH = abs($bbox[7] - $bbox[1]);
            $padX = 12;
            $padY = 7;
            $boxW = $textW + $padX * 2;
            $boxH = $textH + $padY * 2;

            [$bx, $by] = self::calcBoxPosition($w, $h, $boxW, $boxH, $margin, $position);

            $bg = imagecolorallocatealpha($img, 12, 26, 18, 62);
            $fg = imagecolorallocatealpha($img, 255, 255, 255, 18);
            imagefilledrectangle($img, $bx, $by, $bx + $boxW, $by + $boxH, $bg);
            imagettftext($img, $fontSize, 0, $bx + $padX, $by + $padY + $textH - 2, $fg, $ttfPath, $text);
            return;
        }

        // Built-in GD bitmap font fallback (ASCII-safe; converts © to (C))
        $asciiText = str_replace('©', '(C)', $text);
        $asciiText = preg_replace('/[^\x20-\x7E]/', '', $asciiText);
        $asciiText = trim($asciiText) !== '' ? trim($asciiText) : '(C) RetroPC Lab TAMO-3';

        $font = 4; // built-in crisp font
        $charW = imagefontwidth($font);
        $charH = imagefontheight($font);
        $textW = $charW * strlen($asciiText);
        $textH = $charH;

        // Render text on small canvas and scale up cleanly if image is large
        $scale = $w >= 1100 ? 2 : 1;
        $padX = 10 * $scale;
        $padY = 6 * $scale;
        $boxW = ($textW * $scale) + ($padX * 2);
        $boxH = ($textH * $scale) + ($padY * 2);

        [$bx, $by] = self::calcBoxPosition($w, $h, $boxW, $boxH, $margin, $position);

        $bg = imagecolorallocatealpha($img, 10, 28, 18, 58);
        $border = imagecolorallocatealpha($img, 74, 222, 128, 60);
        imagefilledrectangle($img, $bx, $by, $bx + $boxW, $by + $boxH, $bg);
        imagerectangle($img, $bx, $by, $bx + $boxW, $by + $boxH, $border);

        if ($scale === 1) {
            $fg = imagecolorallocatealpha($img, 255, 255, 255, 15);
            imagestring($img, $font, $bx + $padX, $by + $padY, $asciiText, $fg);
        } else {
            $tmp = imagecreatetruecolor($textW, $textH);
            imagealphablending($tmp, false);
            imagesavealpha($tmp, true);
            $trans = imagecolorallocatealpha($tmp, 0, 0, 0, 127);
            imagefill($tmp, 0, 0, $trans);
            $white = imagecolorallocatealpha($tmp, 255, 255, 255, 12);
            imagestring($tmp, $font, 0, 0, $asciiText, $white);
            imagecopyresampled($img, $tmp, $bx + $padX, $by + $padY, 0, 0, $textW * $scale, $textH * $scale, $textW, $textH);
            imagedestroy($tmp);
        }
    }

    private static function calcBoxPosition(int $w, int $h, int $boxW, int $boxH, int $margin, string $position): array
    {
        return match ($position) {
            'bottom-left' => [$margin, max($margin, $h - $boxH - $margin)],
            'top-right' => [max($margin, $w - $boxW - $margin), $margin],
            'top-left' => [$margin, $margin],
            default => [max($margin, $w - $boxW - $margin), max($margin, $h - $boxH - $margin)],
        };
    }

    private static function evalFraction(string $val): float
    {
        if (str_contains($val, '/')) {
            [$num, $den] = array_pad(explode('/', $val, 2), 2, 1);
            return ((float) $den) > 0 ? ((float) $num) / ((float) $den) : 0.0;
        }
        return (float) $val;
    }

    private static function formatExposure(string $val): string
    {
        if (str_contains($val, '/')) {
            [$num, $den] = array_pad(explode('/', $val, 2), 2, 1);
            $n = (float) $num;
            $d = (float) $den;
            if ($n > 0 && $d > 0) {
                if ($n < $d) {
                    return '1/' . round($d / $n) . 's';
                }
                return round($n / $d, 1) . 's';
            }
        }
        return $val . 's';
    }
}
