<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use App\Models\SecurityRule;
use App\Models\SiteSetting;
use App\Models\Tag;
use App\Models\ThemeConfig;
use App\Models\User;
use App\Services\SafeMarkdown;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = env('INITIAL_ADMIN_EMAIL', 'admin@example.com');
        $adminPass = env('INITIAL_ADMIN_PASSWORD', 'YAP-ChangeMe-2026!');

        $admin = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => config('app.locale', 'ja') === 'ja' ? 'YetAnotherPress 管理者' : 'YetAnotherPress Admin',
                'password' => Hash::make($adminPass),
                'role' => 'admin',
                'bio' => 'YetAnotherPress を利用して情報発信・サイト運営を行っています。',
                'is_active' => true,
            ]
        );

        // Site settings
        $defaults = [
            'site_title' => 'YetAnotherPress',
            'site_tagline' => 'AIと多言語対応を備えた次世代Webサイト基盤',
            'security_mode' => 'normal',
            'comments_enabled' => '1',
            'comments_auto_approve' => '0',
            'strict_csp' => '1',
        ];
        foreach ($defaults as $k => $v) {
            if (SiteSetting::getValue($k) === null) {
                SiteSetting::setValue($k, $v);
            }
        }

        // Default theme config
        if (ThemeConfig::count() === 0) {
            ThemeConfig::create([
                'name' => 'Emerald Dark (初期テーマ)',
                'is_active' => true,
                'config_json' => ThemeConfig::defaultConfig(),
                'created_by' => $admin->id,
            ]);
        }

        // Default WAF rules blocking common WordPress exploit probes
        if (SecurityRule::count() === 0) {
            SecurityRule::create([
                'rule_type' => 'path_block',
                'pattern' => 'wp-login.php',
                'reason' => 'WordPress 自動スキャン対策',
                'is_active' => true,
                'created_by' => $admin->id,
            ]);
            SecurityRule::create([
                'rule_type' => 'path_block',
                'pattern' => 'xmlrpc.php',
                'reason' => 'WordPress XML-RPC 攻撃対策',
                'is_active' => true,
                'created_by' => $admin->id,
            ]);
        }

        // Categories
        $catNews = Category::firstOrCreate(['slug' => 'news'], ['name' => 'お知らせ', 'description' => '最新のお知らせやリリース情報', 'sort_order' => 1]);
        $catGuide = Category::firstOrCreate(['slug' => 'guides'], ['name' => 'ガイド・活用法', 'description' => 'サイト運営やAI活用のノウハウ', 'sort_order' => 2]);
        $catDev = Category::firstOrCreate(['slug' => 'dev-notes'], ['name' => '開発・技術メモ', 'description' => 'システム構成やセキュリティ設計のメモ', 'sort_order' => 3]);

        // Tags
        $tagStart = Tag::firstOrCreate(['slug' => 'getting-started'], ['name' => 'はじめに']);
        $tagAi = Tag::firstOrCreate(['slug' => 'ai'], ['name' => 'AI活用']);
        $tagSec = Tag::firstOrCreate(['slug' => 'security'], ['name' => 'セキュリティ']);
        $tagDesign = Tag::firstOrCreate(['slug' => 'design'], ['name' => 'デザイン']);

        if (Post::count() === 0) {
            $md1 = <<<'MD'
## YetAnotherPress へようこそ — セキュリティ即応×ノーコードデザイン

新しいWebサイト基盤として、**セキュリティ即応性** と **ノーコードのデザイン自由度** を両立した専用 CMS（**YetAnotherPress**）が稼働しました。

### 主な特徴

1. **脆弱性・攻撃への即応機能（Security Center）**
   - ワンクリックで **読み取り専用モード** や **緊急ロックダウン** へ切替可能
   - IP / User-Agent / パス単位の動的 WAF ルールを管理画面から即座に適用
   - すべてのログイン・設定変更・ブロック履歴を監査ログに記録
   - 任意の PHP プラグインやアップロード領域でのスクリプト実行を構造的に遮断
2. **CSS / PHP 知識不要の Visual Theme Studio**
   - ライブプレビューを見ながら、配色プリセット・カラーピッカー・フォント・レイアウト・サイドバー構成を直感的に変更可能
   - テーマの変更履歴を保存し、ワンクリックで過去デザインへロールバック可能

> 攻撃はゼロにはできません。だからこそ「検知して数秒で防御・復旧できる」構造を最初から組み込んでいます。
MD;
            $p1 = Post::create([
                'user_id' => $admin->id,
                'category_id' => $catNews->id,
                'type' => 'post',
                'title' => 'YetAnotherPress を稼働しました — セキュリティ即応×ノーコードデザイン',
                'slug' => 'welcome-to-yetanotherpress',
                'excerpt' => 'プラグイン依存のリスクをなくし、AI執筆・多言語翻訳・高度なセキュリティを1コアに統合した次世代CMSです。',
                'content_md' => $md1,
                'content_html' => SafeMarkdown::toHtml($md1),
                'status' => 'published',
                'published_at' => now()->subHours(2),
                'is_pinned' => true,
                'allow_comments' => true,
            ]);
            $p1->tags()->sync([$tagStart->id, $tagSec->id, $tagDesign->id]);

            $md2 = <<<'MD'
## Visual Theme Studio でデザインをカスタマイズする

管理画面の **「Visual Theme Studio」** を開くと、CSS や PHP を一切書かずにサイトの雰囲気を自在に変更できます。

### まず試したい 3 つのステップ

- **配色プリセットの選択**：ダーク・ライト・ビジネス向けなど好みのベースを選択
- **レイアウト切り替え**：2カラム／3カラム／マガジン型／コーポレートLPモードをワンクリック切替
- **履歴ロールバック**：気に入らなければワンクリックで以前のデザインへ安全に戻せます
MD;
            $p2 = Post::create([
                'user_id' => $admin->id,
                'category_id' => $catGuide->id,
                'type' => 'post',
                'title' => 'ノーコードでサイトデザインを整える Visual Theme Studio 活用ガイド',
                'slug' => 'visual-theme-studio-guide',
                'excerpt' => '管理画面のライブプレビューを見ながら、配色・フォント・レイアウトを直感的に調整する手順をご紹介します。',
                'content_md' => $md2,
                'content_html' => SafeMarkdown::toHtml($md2),
                'status' => 'published',
                'published_at' => now()->subDay(),
                'allow_comments' => true,
            ]);
            $p2->tags()->sync([$tagDesign->id]);

            $md3 = <<<'MD'
## AI執筆支援と11か国語自動翻訳の使い方

管理画面で Gemini API キーを登録すると、記事の下書き生成・校正・アイキャッチ画像生成・最大11か国語への自動翻訳までブラウザだけで完結できます。

海外のお客様やインバウンド向けの情報発信にも、ぜひご活用ください。
MD;
            $p3 = Post::create([
                'user_id' => $admin->id,
                'category_id' => $catDev->id,
                'type' => 'post',
                'title' => 'AI執筆アシストと多言語自動翻訳でグローバル発信を始める',
                'slug' => 'ai-writing-and-multilingual-guide',
                'excerpt' => 'Gemini AIを活用した記事作成から、世界11か国語への自動翻訳・SEO対応までの流れを解説します。',
                'content_md' => $md3,
                'content_html' => SafeMarkdown::toHtml($md3),
                'status' => 'published',
                'published_at' => now()->subDays(2),
                'allow_comments' => true,
            ]);
            $p3->tags()->sync([$tagAi->id]);

            // Static Page: About
            $aboutMd = <<<'MD'
## このブログについて

**YetAnotherPress** — AI-Native Next-Generation CMS powered by Laravel 13 & Docker.

### 稼働システム

- **CMS エンジン**: YetAnotherPress（Laravel + MariaDB 製）
- **デザイン管理**: ノーコード Visual Theme Studio
- **セキュリティ対策**: 動的 WAF / 監査ログ / 緊急ロックダウン・読み取り専用切替
MD;
            Post::create([
                'user_id' => $admin->id,
                'type' => 'page',
                'title' => 'このサイトについて',
                'slug' => 'about',
                'excerpt' => config('app.locale', 'ja') === 'ja' ? 'YetAnotherPress サイトの概要' : 'About this YetAnotherPress site',
                'content_md' => $aboutMd,
                'content_html' => SafeMarkdown::toHtml($aboutMd),
                'status' => 'published',
                'published_at' => now()->subDays(3),
                'allow_comments' => false,
            ]);
        }
    }
}
