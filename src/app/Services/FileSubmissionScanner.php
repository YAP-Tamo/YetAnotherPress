<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class FileSubmissionScanner
{
    public const FORBIDDEN_EXTS = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8',
        'exe', 'dll', 'com', 'bat', 'cmd', 'ps1', 'vbs', 'vbe', 'js', 'mjs', 'cjs', 'jse',
        'msi', 'msp', 'scr', 'hta', 'cpl', 'jar', 'war', 'sh', 'bash', 'zsh',
        'py', 'pl', 'rb', 'cgi', 'asp', 'aspx', 'jsp', 'svg', 'svgz',
        'html', 'htm', 'xhtml', 'shtml', 'htaccess', 'pif', 'reg', 'lnk',
        'docm', 'xlsm', 'pptm', 'dotm',
    ];

    public const DEFAULT_ALLOWED_EXTS = ['zip', 'png', 'jpg', 'jpeg', 'webp', 'pdf', 'txt', 'md', 'csv', 'json'];

    public static function settings(): array
    {
        $enabled = SiteSetting::getValue('submissions_enabled', '0') === '1';
        $maxMb = max(1, min(50, (int) SiteSetting::getValue('submissions_max_mb', '10')));
        $quotaMb = max(50, min(5000, (int) SiteSetting::getValue('submissions_quota_mb', '500')));
        $rawExts = trim((string) SiteSetting::getValue('submissions_allowed_exts', implode(',', self::DEFAULT_ALLOWED_EXTS)));
        $exts = array_values(array_unique(array_filter(
            array_map(fn ($e) => ltrim(strtolower(trim($e)), '.'), preg_split('/[\s,]+/', $rawExts) ?: []),
            fn ($e) => $e !== '' && preg_match('/^[a-z0-9]{1,10}$/', $e) && !in_array($e, self::FORBIDDEN_EXTS, true)
        )));
        if (empty($exts)) {
            $exts = self::DEFAULT_ALLOWED_EXTS;
        }
        return [
            'enabled' => $enabled,
            'max_mb' => $maxMb,
            'quota_mb' => $quotaMb,
            'allowed_exts' => $exts,
            'used_bytes' => self::totalStorageBytes(),
        ];
    }

    public static function totalStorageBytes(): int
    {
        $dir = Storage::disk('local')->path('submissions');
        if (!is_dir($dir)) {
            return 0;
        }
        $sum = 0;
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
            if (is_file($f)) {
                $sum += (int) @filesize($f);
            }
        }
        return $sum;
    }

    /**
     * Inspect uploaded file, sanitize images via GD re-encode, store in private quarantine, and return detailed report.
     *
     * @return array{
     *     ok_to_store: bool,
     *     error?: string,
     *     stored_path?: string,
     *     mime_type?: string,
     *     size_bytes?: int,
     *     sha256?: string,
     *     scan_status?: 'ok'|'warning'|'ng',
     *     scan_score?: int,
     *     report?: array
     * }
     */
    public static function inspectAndQuarantine(UploadedFile $file): array
    {
        $cfg = self::settings();
        $origName = (string) $file->getClientOriginalName();
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $size = (int) $file->getSize();

        if ($size <= 0) {
            return ['ok_to_store' => false, 'error' => '空のファイルは投稿できません。'];
        }
        if ($size > $cfg['max_mb'] * 1024 * 1024) {
            return ['ok_to_store' => false, 'error' => "ファイルサイズが上限（{$cfg['max_mb']} MB）を超えています。"];
        }
        if (($cfg['used_bytes'] + $size) > $cfg['quota_mb'] * 1024 * 1024) {
            return ['ok_to_store' => false, 'error' => '現在サーバーの受付容量上限に達しているため、一時的に受付を停止しています。'];
        }
        if ($ext === '' || in_array($ext, self::FORBIDDEN_EXTS, true)) {
            return ['ok_to_store' => false, 'error' => 'セキュリティ上、実行可能ファイル・スクリプト・HTML/SVG 形式は投稿できません。'];
        }
        if (!in_array($ext, $cfg['allowed_exts'], true)) {
            return ['ok_to_store' => false, 'error' => '許可されていないファイル形式（.' . $ext . '）です。許可形式: ' . implode(', ', $cfg['allowed_exts'])];
        }

        $tmpPath = $file->getRealPath();
        if (!$tmpPath || !is_file($tmpPath)) {
            return ['ok_to_store' => false, 'error' => '一時ファイルの読み取りに失敗しました。'];
        }

        $checks = [];
        $hasNg = false;
        $hasWarn = false;
        $zipEntries = [];

        $addCheck = function (string $name, string $status, string $detail) use (&$checks, &$hasNg, &$hasWarn) {
            $checks[] = ['name' => $name, 'status' => $status, 'detail' => $detail];
            if ($status === 'ng') {
                $hasNg = true;
            } elseif ($status === 'warning') {
                $hasWarn = true;
            }
        };

        $addCheck('拡張子ホワイトリスト', 'ok', ".{$ext}（許可形式・危険拡張子なし）");

        // 1. Read header & tail bytes + finfo MIME
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) ($finfo->file($tmpPath) ?: 'application/octet-stream');
        $head = (string) @file_get_contents($tmpPath, false, null, 0, 4096);
        $tail = $size > 4096 ? (string) @file_get_contents($tmpPath, false, null, max(0, $size - 4096), 4096) : '';

        // Global binary executable & script signature scan
        $sigIssue = self::detectDangerousSignature($head, $ext);
        if (!$sigIssue && $tail !== '' && !in_array($ext, ['zip', 'png', 'jpg', 'jpeg', 'webp'], true)) {
            $sigIssue = self::detectScriptSignature($tail);
        }
        if ($sigIssue !== null) {
            $addCheck('マジックバイト / 危険シグネチャ検査', 'ng', $sigIssue);
        } else {
            $addCheck('マジックバイト / 危険シグネチャ検査', 'ok', "検出MIME: {$detectedMime}（実行ファイル・スクリプト痕跡なし）");
        }

        // Prepare quarantine destination
        Storage::disk('local')->makeDirectory('submissions');
        $storedRel = 'submissions/' . Str::uuid()->toString() . '.' . $ext;
        $storedAbs = Storage::disk('local')->path($storedRel);

        // 2. Type-specific deep inspection / sanitization
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $reencoded = self::reencodeImageSafely($tmpPath, $storedAbs, $ext);
            if ($reencoded) {
                $addCheck('画像デコード＆強制再エンコード無害化', 'ok', 'GDで再エンコード完了（EXIF/GPS・埋め込みコード完全除去済み）');
            } else {
                copy($tmpPath, $storedAbs);
                $addCheck('画像デコード＆強制再エンコード無害化', 'ng', '正常な画像としてデコードできませんでした（偽装または破損ファイルの疑い）');
            }
        } else {
            copy($tmpPath, $storedAbs);

            if ($ext === 'zip') {
                self::inspectZipArchive($storedAbs, $addCheck, $zipEntries);
            } elseif ($ext === 'pdf') {
                self::inspectPdf($storedAbs, $addCheck);
            } elseif (in_array($ext, ['txt', 'md', 'csv', 'json'], true)) {
                $full = (string) @file_get_contents($storedAbs, false, null, 0, 524288);
                if (preg_match('/<\?php|<\?=|<\s*script\b/i', $full)) {
                    $addCheck('テキスト内スクリプト検査', 'ng', 'PHPタグまたは <script> タグが検出されました');
                } else {
                    $addCheck('テキスト内スクリプト検査', 'ok', '危険なスクリプトタグは検出されませんでした');
                }
            }
        }

        // 3. Optional ClamAV scan if installed on server
        $clam = trim((string) @shell_exec('command -v clamscan 2>/dev/null'));
        if ($clam !== '' && is_executable($clam)) {
            $out = [];
            $rc = 0;
            @exec(escapeshellarg($clam) . ' --no-summary ' . escapeshellarg($storedAbs) . ' 2>&1', $out, $rc);
            if ($rc === 0) {
                $addCheck('ClamAV ウイルススキャン', 'ok', 'マルウェア未検出');
            } elseif ($rc === 1) {
                $addCheck('ClamAV ウイルススキャン', 'ng', 'ウイルス検知: ' . mb_substr(implode(' ', $out), 0, 180));
            } else {
                $addCheck('ClamAV ウイルススキャン', 'warning', 'スキャン実行エラー（手動確認推奨）');
            }
        }

        $finalSize = (int) @filesize($storedAbs);
        $sha256 = (string) @hash_file('sha256', $storedAbs);

        $scanStatus = $hasNg ? 'ng' : ($hasWarn ? 'warning' : 'ok');
        $score = $hasNg ? 10 : ($hasWarn ? 70 : 100);

        return [
            'ok_to_store' => true,
            'stored_path' => $storedRel,
            'mime_type' => $detectedMime,
            'size_bytes' => $finalSize,
            'sha256' => $sha256,
            'scan_status' => $scanStatus,
            'scan_score' => $score,
            'report' => [
                'verdict' => $scanStatus,
                'score' => $score,
                'scanned_at' => now()->toIso8601String(),
                'detected_mime' => $detectedMime,
                'checks' => $checks,
                'zip_entries' => array_slice($zipEntries, 0, 100),
                'zip_total_entries' => count($zipEntries),
            ],
        ];
    }

    private static function detectDangerousSignature(string $bytes, string $ext): ?string
    {
        if (str_starts_with($bytes, "MZ")) {
            return 'Windows 実行ファイル（PE/MZ ヘッダ）が検出されました';
        }
        if (str_starts_with($bytes, "\x7FELF")) {
            return 'Linux 実行バイナリ（ELF ヘッダ）が検出されました';
        }
        if (str_starts_with($bytes, "\xCA\xFE\xBA\xBE") || str_starts_with($bytes, "\xCF\xFA\xED\xFE") || str_starts_with($bytes, "\xCE\xFA\xED\xFE")) {
            return 'macOS 実行バイナリ（Mach-O ヘッダ）が検出されました';
        }
        if (str_starts_with($bytes, "#!/")) {
            return 'シェルスクリプト（Shebang #!）が検出されました';
        }
        if (!in_array($ext, ['zip'], true)) {
            return self::detectScriptSignature($bytes);
        }
        return null;
    }

    private static function detectScriptSignature(string $bytes): ?string
    {
        if (preg_match('/<\?php|<\?=/i', $bytes)) {
            return 'PHP スクリプトタグ（<?php）が検出されました';
        }
        if (preg_match('/<\s*(script|iframe|svg)\b/i', $bytes)) {
            return 'HTML/SVG スクリプトタグが検出されました';
        }
        return null;
    }

    private static function reencodeImageSafely(string $src, string $dst, string $ext): bool
    {
        if (!function_exists('imagecreatefromstring')) {
            return false;
        }
        $raw = @file_get_contents($src);
        if ($raw === false) {
            return false;
        }
        $im = @imagecreatefromstring($raw);
        if (!$im) {
            return false;
        }
        $w = imagesx($im);
        $h = imagesy($im);
        if ($w <= 0 || $h <= 0 || $w > 10000 || $h > 10000) {
            imagedestroy($im);
            return false;
        }

        $ok = match ($ext) {
            'jpg', 'jpeg' => @imagejpeg($im, $dst, 90),
            'png' => @imagepng($im, $dst, 6),
            'webp' => function_exists('imagewebp') ? @imagewebp($im, $dst, 88) : @imagepng($im, $dst, 6),
            default => false,
        };
        imagedestroy($im);
        return (bool) $ok && is_file($dst) && filesize($dst) > 0;
    }

    private static function inspectZipArchive(string $zipPath, callable $addCheck, array &$entries): void
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            $addCheck('ZIP 構造検証', 'ng', 'ZIP アーカイブとして正常に開けません（破損または偽装ファイル）');
            return;
        }

        $num = $zip->numFiles;
        if ($num <= 0) {
            $zip->close();
            $addCheck('ZIP 構造検証', 'warning', 'ZIP の中身が空です');
            return;
        }
        if ($num > 500) {
            $zip->close();
            $addCheck('ZIP エントリ数検査', 'ng', "ZIP 内ファイル数が上限（500件）を超えています（{$num}件）");
            return;
        }

        $totalUncompressed = 0;
        $totalCompressed = 0;
        $badNames = [];
        $badExts = [];
        $badSigs = [];
        $nestedZips = 0;

        for ($i = 0; $i < $num; $i++) {
            $stat = $zip->statIndex($i);
            if (!is_array($stat)) {
                continue;
            }
            $name = (string) ($stat['name'] ?? '');
            $uSize = (int) ($stat['size'] ?? 0);
            $cSize = (int) ($stat['comp_size'] ?? 0);
            $totalUncompressed += $uSize;
            $totalCompressed += $cSize;

            $entries[] = ['name' => $name, 'size' => $uSize];

            // Path traversal check
            if (str_contains($name, '..') || str_starts_with($name, '/') || str_starts_with($name, '\\') || str_contains($name, "\0")) {
                $badNames[] = $name;
                continue;
            }
            if (str_ends_with($name, '/')) {
                continue; // directory entry
            }

            $eExt = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (in_array($eExt, self::FORBIDDEN_EXTS, true)) {
                $badExts[] = $name;
            }
            if ($eExt === 'zip' || $eExt === 'rar' || $eExt === '7z') {
                $nestedZips++;
            }

            // Inspect first 512 bytes of each member inside ZIP without extracting
            $stream = $zip->getStream($name);
            if (is_resource($stream)) {
                $chunk = (string) fread($stream, 512);
                fclose($stream);
                $sigErr = self::detectDangerousSignature($chunk, $eExt);
                if ($sigErr !== null) {
                    $badSigs[] = "{$name} ({$sigErr})";
                }
            }
        }
        $zip->close();

        // Zip Bomb checks
        $ratio = $totalCompressed > 0 ? ($totalUncompressed / $totalCompressed) : 1.0;
        if ($totalUncompressed > 100 * 1024 * 1024 || $ratio > 100.0) {
            $addCheck('Zip Bomb（異常展開サイズ・圧縮率）検査', 'ng', sprintf('展開後 %.1f MB / 圧縮率 %.1f倍（上限超過）', $totalUncompressed / 1048576, $ratio));
        } else {
            $addCheck('Zip Bomb 検査', 'ok', sprintf('%d ファイル / 展開後合計 %.2f MB（正常）', $num, $totalUncompressed / 1048576));
        }

        if (!empty($badNames)) {
            $addCheck('パストラバーサル検査', 'ng', '危険なパス表記を検出: ' . implode(', ', array_slice($badNames, 0, 5)));
        } else {
            $addCheck('パストラバーサル検査', 'ok', '不正パスなし');
        }

        if (!empty($badExts)) {
            $addCheck('ZIP 内危険拡張子検査', 'ng', '実行可能・スクリプトファイルを検出: ' . implode(', ', array_slice($badExts, 0, 5)));
        } else {
            $addCheck('ZIP 内危険拡張子検査', 'ok', '実行ファイル・Webシェル拡張子なし');
        }

        if (!empty($badSigs)) {
            $addCheck('ZIP 内バイナリ／スクリプト実体検査', 'ng', implode(' / ', array_slice($badSigs, 0, 3)));
        } else {
            $addCheck('ZIP 内バイナリ／スクリプト実体検査', 'ok', '全エントリの先頭バイト正常');
        }

        if ($nestedZips > 0) {
            $addCheck('入れ子アーカイブ検査', 'warning', "ZIP 内にさらに {$nestedZips} 件の圧縮ファイルが含まれています（承認前に中身を確認してください）");
        }
    }

    private static function inspectPdf(string $pdfPath, callable $addCheck): void
    {
        $raw = (string) @file_get_contents($pdfPath, false, null, 0, 2 * 1024 * 1024);
        if (!str_starts_with($raw, '%PDF-')) {
            $addCheck('PDF ヘッダ検査', 'ng', '正規の %PDF- ヘッダがありません（偽装ファイルの疑い）');
            return;
        }
        if (preg_match('/\/JavaScript\b|\/JS\b|\/Launch\b/i', $raw)) {
            $addCheck('PDF 埋め込みスクリプト検査', 'ng', 'PDF 内に JavaScript または外部コマンド起動（/Launch）が含まれています');
        } elseif (preg_match('/\/OpenAction\b|\/EmbeddedFile\b/i', $raw)) {
            $addCheck('PDF 自動実行／添付ファイル検査', 'warning', '自動アクションまたは添付ファイルが含まれています（内容確認を推奨）');
        } else {
            $addCheck('PDF 安全性検査', 'ok', '危険なスクリプトや自動起動要素なし');
        }
    }
}
