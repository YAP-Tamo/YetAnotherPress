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
        $adminEmail = env('INITIAL_ADMIN_EMAIL', 'admin@retropc.nl-tech-works.net');
        $adminPass = env('INITIAL_ADMIN_PASSWORD', 'YAP-ChangeMe-2026!');

        $admin = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => config('app.locale', 'ja') === 'ja' ? 'YetAnotherPress 管理者' : 'YetAnotherPress Admin',
                'password' => Hash::make($adminPass),
                'role' => 'admin',
                'bio' => 'PC-98 / X68000 / FM TOWNS などの実機保守と、安全な個人ブログ基盤の開発を行っています。',
                'is_active' => true,
            ]
        );

        // Site settings
        $defaults = [
            'site_title' => 'YetAnotherPress',
            'site_tagline' => 'レトロPC実機修復・低レイヤー技術アーカイブ',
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
                'name' => 'Retro CRT (初期テーマ)',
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
        $catRetro = Category::firstOrCreate(['slug' => 'retro-pc'], ['name' => 'レトロPC', 'description' => '1980〜90年代の国産・海外レトロPC実機と記録', 'sort_order' => 1]);
        $catRepair = Category::firstOrCreate(['slug' => 'hardware-repair'], ['name' => 'ハードウェア修復', 'description' => 'コンデンサ交換・電源保守・FDD整備', 'sort_order' => 2]);
        $catDev = Category::firstOrCreate(['slug' => 'dev-notes'], ['name' => '開発・技術メモ', 'description' => 'ブログ基盤やセキュリティ設計のメモ', 'sort_order' => 3]);

        // Tags
        $tag98 = Tag::firstOrCreate(['slug' => 'pc-98'], ['name' => 'PC-98']);
        $tagX68 = Tag::firstOrCreate(['slug' => 'x68000'], ['name' => 'X68000']);
        $tagSec = Tag::firstOrCreate(['slug' => 'security'], ['name' => 'セキュリティ']);
        $tagDesign = Tag::firstOrCreate(['slug' => 'design'], ['name' => 'デザイン']);

        if (Post::count() === 0) {
            $md1 = <<<'MD'
## WordPress からの脱却と YetAnotherPress の設計思想

`retropc.nl-tech-works.net` の新しいブログ基盤として、**セキュリティ即応性** と **ノーコードのデザイン自由度** を両立した専用 CMS（**YetAnotherPress**）を構築しました。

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
                'category_id' => $catDev->id,
                'type' => 'post',
                'title' => '新ブログ基盤「YetAnotherPress」を稼働しました — セキュリティ即応×ノーコードデザイン',
                'slug' => 'welcome-to-YetAnotherPress',
                'excerpt' => 'WordPress の弱点である脆弱性対応スピードとテーマ構築の難しさを解消する、Laravel + MariaDB 製の新しいブログエンジンを構築しました。',
                'content_md' => $md1,
                'content_html' => SafeMarkdown::toHtml($md1),
                'status' => 'published',
                'published_at' => now()->subHours(2),
                'is_pinned' => true,
                'allow_comments' => true,
            ]);
            $p1->tags()->sync([$tagSec->id, $tagDesign->id]);

            $md2 = <<<'MD'
## PC-9821 シリーズの電源ユニット・電解コンデンサ交換メモ

長期間保管されていた PC-9821 を通電する前に、まずは電源ユニットとマザーボード上の四級塩コンデンサの状態を目視確認することが鉄則です。

### 事前チェック項目

- 基板上の液漏れ・パターン腐食の有無
- 一次側・二次側電解コンデンサの膨らみ
- 二次電池（Ni-Cd / VARTA）の取り外しと代替化

```text
+5V  : 5.02V (OK)
+12V : 12.08V (OK)
-12V : -11.95V (OK)
```

電圧が安定したことを確認してから、FDD・HDD・サウンドボードの順に組み戻していきます。
MD;
            $p2 = Post::create([
                'user_id' => $admin->id,
                'category_id' => $catRepair->id,
                'type' => 'post',
                'title' => 'PC-9821 実機復活に向けた電源チェックとコンデンサ保守のチェックリスト',
                'slug' => 'pc9821-power-and-capacitor-checklist',
                'excerpt' => '実機通電前に必ず確認しておきたい電源電圧測定、液漏れチェック、二次電池の取り外し手順をまとめました。',
                'content_md' => $md2,
                'content_html' => SafeMarkdown::toHtml($md2),
                'status' => 'published',
                'published_at' => now()->subDay(),
                'allow_comments' => true,
            ]);
            $p2->tags()->sync([$tag98->id]);

            $md3 = <<<'MD'
## X68000 のマンハッタンシェイプと FM 音源の魅力

1987 年に登場した SHARP X68000 は、MC68000 CPU と強力なスプライト機能、YM2151 (OPM) + ADPCM 音源を備えた唯一無二のパーソナルワークステーションでした。

今後このブログでは、実機のメンテナンス記録やソフト・周辺機器の検証記事を少しずつアーカイブしていく予定です。
MD;
            $p3 = Post::create([
                'user_id' => $admin->id,
                'category_id' => $catRetro->id,
                'type' => 'post',
                'title' => 'X68000 と国産 16bit レトロPCの記憶をアーカイブする',
                'slug' => 'x68000-archive-start',
                'excerpt' => 'X68000 や PC-98 など往年の名機たちの記録を、長く安全に残していくためのアーカイブ計画。',
                'content_md' => $md3,
                'content_html' => SafeMarkdown::toHtml($md3),
                'status' => 'published',
                'published_at' => now()->subDays(2),
                'allow_comments' => true,
            ]);
            $p3->tags()->sync([$tagX68->id]);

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
