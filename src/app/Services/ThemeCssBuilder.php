<?php

namespace App\Services;

use App\Models\ThemeConfig;

class ThemeCssBuilder
{
    public static function fontMap(): array
    {
        return [
            'system-sans' => '"Segoe UI", "Hiragino Sans", "Yu Gothic UI", "Meiryo", system-ui, sans-serif',
            'editorial-serif' => '"Yu Mincho", "Hiragino Mincho ProN", Georgia, "Times New Roman", serif',
            'retro-mono' => 'ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace',
            'rounded-sans' => '"Hiragino Maru Gothic ProN", "Rounded Mplus 1c", "Yu Gothic UI", sans-serif',
        ];
    }

    public static function sanitizeHex(string $value, string $fallback): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : $fallback;
    }

    public static function toCssVariables(array $config): string
    {
        $def = ThemeConfig::defaultConfig();
        $colors = array_merge($def['colors'], $config['colors'] ?? []);
        $typo = array_merge($def['typography'], $config['typography'] ?? []);
        $layout = array_merge($def['layout'], $config['layout'] ?? []);
        $fonts = self::fontMap();

        $headingFont = $fonts[$typo['heading_font'] ?? 'system-sans'] ?? $fonts['system-sans'];
        $bodyFont = $fonts[$typo['body_font'] ?? 'system-sans'] ?? $fonts['system-sans'];
        $baseSize = max(13, min(20, (int) ($typo['base_size'] ?? 16)));
        $lineHeight = max(1.3, min(2.2, (float) ($typo['line_height'] ?? 1.8)));
        $headingScale = max(0.9, min(1.5, (float) ($typo['heading_scale'] ?? 1.15)));
        $maxWidth = max(860, min(2400, (int) ($layout['max_width'] ?? 1120)));
        $widthMode = in_array($layout['width_mode'] ?? 'fixed', ['fixed', 'fluid'], true) ? $layout['width_mode'] : 'fixed';
        $cssMaxWidth = $widthMode === 'fluid'
            ? ('min(94vw, ' . max(1400, $maxWidth) . 'px)')
            : ($maxWidth . 'px');
        $thumbFit = in_array($layout['thumb_fit'] ?? 'cover', ['cover', 'contain'], true) ? $layout['thumb_fit'] : 'cover';
        $cardRadius = max(0, min(28, (int) ($layout['card_radius'] ?? 14)));
        $contentPadding = max(14, min(42, (int) ($layout['content_padding'] ?? 26)));

        $shadowStyle = match ($layout['card_shadow'] ?? 'soft') {
            'none' => 'none',
            'elevated' => '0 16px 36px rgba(0, 0, 0, 0.28)',
            default => '0 8px 24px rgba(0, 0, 0, 0.14)',
        };

        $vars = [
            '--t-bg' => self::sanitizeHex($colors['bg'], $def['colors']['bg']),
            '--t-surface' => self::sanitizeHex($colors['surface'], $def['colors']['surface']),
            '--t-surface-alt' => self::sanitizeHex($colors['surface_alt'], $def['colors']['surface_alt']),
            '--t-border' => self::sanitizeHex($colors['border'], $def['colors']['border']),
            '--t-text' => self::sanitizeHex($colors['text'], $def['colors']['text']),
            '--t-muted' => self::sanitizeHex($colors['muted'], $def['colors']['muted']),
            '--t-primary' => self::sanitizeHex($colors['primary'], $def['colors']['primary']),
            '--t-secondary' => self::sanitizeHex($colors['secondary'], $def['colors']['secondary']),
            '--t-header-bg' => self::sanitizeHex($colors['header_bg'], $def['colors']['header_bg']),
            '--t-footer-bg' => self::sanitizeHex($colors['footer_bg'], $def['colors']['footer_bg']),
            '--t-font-heading' => $headingFont,
            '--t-font-body' => $bodyFont,
            '--t-font-size' => $baseSize . 'px',
            '--t-line-height' => (string) $lineHeight,
            '--t-heading-scale' => (string) $headingScale,
            '--t-max-width' => $cssMaxWidth,
            '--t-thumb-fit' => $thumbFit,
            '--t-radius' => $cardRadius . 'px',
            '--t-shadow' => $shadowStyle,
            '--t-pad' => $contentPadding . 'px',
        ];

        $lines = [':root {'];
        foreach ($vars as $k => $v) {
            $lines[] = "    {$k}: {$v};";
        }
        $lines[] = '}';

        return implode("\n", $lines);
    }
}
