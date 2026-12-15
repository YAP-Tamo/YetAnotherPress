<?php

namespace App\Services;

class AdminLocale
{
    public static function current(): string
    {
        $sessionLang = session('admin_locale');
        if (is_string($sessionLang) && in_array($sessionLang, ['ja', 'en'], true)) {
            return $sessionLang;
        }
        $cookieLang = request()->cookie('yap_admin_locale');
        if (is_string($cookieLang) && in_array($cookieLang, ['ja', 'en'], true)) {
            return $cookieLang;
        }
        return TranslationService::defaultLang() === 'ja' ? 'ja' : 'en';
    }

    public static function isEnglish(): bool
    {
        return self::current() === 'en';
    }

    public static function t(string $key): string
    {
        $lang = self::current();
        $dict = [
            'ja' => [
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
            ],
            'en' => [
                'login_title' => 'Sign In — YetAnotherPress CMS',
                'login_subtitle' => 'Admin Console',
                'email' => 'Email Address',
                'password' => 'Password',
                'remember' => 'Keep me signed in',
                'login_btn' => 'Sign In',
                'back_site' => '← Back to Public Site',
                'sec_content' => 'CONTENT',
                'sec_design' => 'DESIGN (NO-CODE)',
                'sec_ops' => 'SECURITY & OPERATIONS',
                'sec_account' => 'ACCOUNT SECURITY',
                'nav_dashboard' => 'Dashboard',
                'nav_posts' => 'Posts',
                'nav_pages' => 'Pages',
                'nav_taxonomy' => 'Categories & Tags',
                'nav_media' => 'Media Library',
                'nav_downloads' => 'Downloads',
                'nav_comments' => 'Comments',
                'nav_studio' => 'Visual Theme Studio',
                'nav_ai' => 'AI Settings (Gemini)',
                'nav_api' => 'Web API Keys',
                'nav_ads' => 'Ad Manager',
                'nav_import' => 'Migration (WP / MT)',
                'nav_corporate' => 'Corporate & Analytics',
                'nav_inquiries' => 'Inquiries & Leads',
                'nav_shop' => 'Shop & Secure EC',
                'nav_security' => 'Security Center (SOC)',
                'nav_users' => 'Users & Roles',
                'nav_2fa' => 'Two-Factor Auth (2FA)',
                'view_site' => 'View Public Site ↗',
                'logout' => 'Sign Out',
                'lang_label' => 'Admin Language',
            ],
        ];

        return $dict[$lang][$key] ?? $dict['en'][$key] ?? $key;
    }

    /**
     * Common phrase map for English mode across all 18 admin sub-views.
     */
    public static function enPhraseMap(): array
    {
        return [
            'ダッシュボード' => 'Dashboard',
            '記事管理' => 'Posts Management',
            '固定ページ' => 'Pages',
            '新規記事を作成' => 'New Post',
            '新規作成' => 'Create New',
            'カテゴリー・タグ' => 'Categories & Tags',
            'メディアライブラリ' => 'Media Library',
            '配布ファイル' => 'Downloads',
            'コメント管理' => 'Comments Moderation',
            'セキュリティセンター' => 'Security Operations Center',
            'ユーザー・権限' => 'Users & Roles',
            '2段階認証 (2FA)' => 'Two-Factor Authentication (2FA)',
            'ショップ・EC管理' => 'Shop & Secure EC Management',
            '広告管理 (Ads)' => 'Ad Manager',
            'AI 設定 (Gemini)' => 'AI Settings (Gemini)',
            'API キー管理' => 'API Token Management',
            'ブログ移行 (WP/MT)' => 'Blog Migration (WP / MT)',
            '企業サイト・解析' => 'Corporate Site & Analytics',
            'お問い合わせ・リード' => 'Inquiries & Leads',
            '設定を保存' => 'Save Settings',
            '保存する' => 'Save',
            '保存' => 'Save',
            '更新' => 'Update',
            '編集' => 'Edit',
            '削除' => 'Delete',
            'キャンセル' => 'Cancel',
            '公開' => 'Published',
            '公開中' => 'Published',
            '非公開' => 'Private',
            '下書き' => 'Draft',
            '承認待ち' => 'Pending Review',
            'テスト送信' => 'Send Test',
            '接続テスト' => 'Test Connection',
            'タイトル' => 'Title',
            'スラッグ' => 'Slug',
            'ステータス' => 'Status',
            'カテゴリー' => 'Category',
            'タグ' => 'Tags',
            '本文' => 'Content',
            '抜粋' => 'Excerpt',
            '操作' => 'Actions',
            '作成日時' => 'Created At',
            '更新日時' => 'Updated At',
            'メールアドレス' => 'Email',
            'パスワード' => 'Password',
            'ロール' => 'Role',
            '名前' => 'Name',
            '商品名' => 'Product Name',
            '価格' => 'Price',
            '在庫' => 'Stock',
            '注文一覧' => 'Orders',
            '商品一覧' => 'Products',
            '商品を登録' => 'Add Product',
            '公開サイトを見る ↗' => 'View Public Site ↗',
            'ログアウト' => 'Sign Out',
        ];
    }
}
