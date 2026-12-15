<?php

namespace App\Services;

class AdminLocale
{
    /**
     * All 11 languages supported by the Admin Console.
     */
    public static function supported(): array
    {
        return TranslationService::LANGUAGES;
    }

    public static function current(): string
    {
        $allowed = array_keys(TranslationService::LANGUAGES);

        $sessionLang = session('admin_locale');
        if (is_string($sessionLang) && in_array($sessionLang, $allowed, true)) {
            return $sessionLang;
        }

        $cookieLang = request()->cookie('yap_admin_locale');
        if (is_string($cookieLang) && in_array($cookieLang, $allowed, true)) {
            return $cookieLang;
        }

        $default = TranslationService::defaultLang();
        return in_array($default, $allowed, true) ? $default : 'en';
    }

    public static function isEnglish(): bool
    {
        return self::current() === 'en';
    }

    public static function isJapanese(): bool
    {
        return self::current() === 'ja';
    }

    /**
     * Legacy key-based lookup, now backed by Laravel's 11-language JSON translations.
     */
    public static function t(string $key): string
    {
        static $jaMap = [
            'login_title' => 'ログイン — YetAnotherPress CMS',
            'login_subtitle' => '管理コンソール',
            'email' => 'メールアドレス',
            'password' => 'パスワード',
            'remember' => 'ログイン状態を保持する',
            'login_btn' => 'ログイン',
            'back_site' => '← 公開サイトへ戻る',
            'sec_content' => 'コンテンツ管理',
            'sec_design' => 'デザイン（ノーコード）',
            'sec_ops' => 'セキュリティ・運用',
            'sec_account' => 'アカウント保護',
            'nav_dashboard' => 'ダッシュボード',
            'nav_analytics' => 'アクセス解析',
            'nav_posts' => '記事管理',
            'nav_pages' => '固定ページ',
            'nav_taxonomy' => 'カテゴリー・タグ',
            'nav_media' => 'メディアライブラリ',
            'nav_downloads' => '配布ファイル',
            'nav_comments' => 'コメント管理',
            'nav_studio' => 'Visual Theme Studio',
            'nav_ai' => 'AI 設定 (Gemini)',
            'nav_api' => 'API キー管理',
            'nav_ads' => '広告管理 (Ads)',
            'nav_import' => 'ブログ移行 (WP/MT)',
            'nav_corporate' => '企業サイト・解析',
            'nav_inquiries' => 'お問い合わせ・リード',
            'nav_shop' => 'ショップ・EC管理',
            'nav_security' => 'セキュリティセンター',
            'nav_users' => 'ユーザー・権限',
            'nav_2fa' => '2段階認証 (2FA)',
            'view_site' => '公開サイトを見る ↗',
            'logout' => 'ログアウト',
            'lang_label' => '管理画面言語',
        ];

        $jaText = $jaMap[$key] ?? $key;
        return __($jaText);
    }
}
