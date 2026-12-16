<div align="center">

![YetAnotherPress — AIネイティブ次世代CMS](docs/images/yetanotherpress-banner.jpg)

# YetAnotherPress (YAP)

**WordPressのプラグイン地獄を終わらせる、AIネイティブ・オールインワン次世代CMS（Laravel 13 / Docker / MITライセンス）**

[![Version](https://img.shields.io/badge/release-v0.9.15--beta-0f766e?style=for-the-badge)](https://github.com/YAP-Tamo/YetAnotherPress/releases)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg?style=for-the-badge)](LICENSE)
[![11 Languages](https://img.shields.io/badge/Languages-11か国語標準対応-10b981?style=for-the-badge)](https://yetanotherpress.net/)

[**公式サイト（YAP自身で稼働中）**](https://yetanotherpress.net/) ·
[**OpenAPI 3.1 対話リファレンス**](https://yetanotherpress.net/api/docs) ·
[**公式書籍PDF 11か国語パック（計33冊・無料）**](https://yetanotherpress.net/downloads) ·
[**English README**](README.md)

</div>

---

## YetAnotherPress とは？

従来のCMSでは、SEO・多言語化・リッチエディタ・セキュリティ強化・EC機能・API自動化のために20〜30個ものプラグインを組み合わせる必要があり、更新のたびに脆弱性や競合に悩まされてきました。

**YetAnotherPress (YAP)** は、個人ブログから11か国語メディア、企業サイト、安全なECショップ、AIエージェントによる自律運営までを **外部プラグインゼロの単一 Laravel 13 コア** に凝縮した次世代オープンソースCMSです。

### 標準搭載の主な機能（すべて無料・プラグイン不要）
- **ハイブリッドリッチエディタ**：Markdownの軽快さ＋Excel貼付表（`/table`）・Canvasグラフ（`/chart`）・動画・3D（glTF）・地図・FAQ構造化データ
- **11か国語自動翻訳**：日本語・英語・中国語（簡体/繁体）・韓国語・スペイン語・フランス語・ドイツ語・ポルトガル語・イタリア語・ロシア語へワンクリック自動翻訳＆`hreflang`生成
- **Gemini AI & Nano Banana 連携**：記事推敲・加筆・画像生成・コスト予測（無料プラン向けプロンプトコピーモード搭載）
- **Web API v1 & 自律AI運用**：OpenAPI 3.1 自動仕様書・スコープ＆IP制限付きトークンで n8n / Dify / 自律エージェントと連携
- **Zero-Card-Touch 安全EC**：Stripe Checkout（PCI DSS SAQ-A）でカード情報を自社サーバーに一切触れさせず、物販・デジタル自動販売に対応
- **企業サイト＆マルチドメイン**：企業トップLPモード・承認ワークフロー（RBAC）・資料ダウンロードリード獲得・複数ドメイン統合運用
- **広告収益管理**：6スロット配置・AdSense＆ASP重み付けA/Bテスト・`/ads.txt`・動的CSP・PR表記自動対応
- **SOC 4層防御**：TOTP 2FA・管理URL変更・ワンクリック緊急ロックダウン・自動セキュリティ監査
- **WordPress / MovableType 移行**：WXR/MTインポート・SSRF安全な画像取得・301リダイレクト自動生成
- **内蔵アクセス解析（11か国語対応）**：Cookie不要・IP非保存の `/admin/analytics` ダッシュボード。言語別PVシェア・日別推移・人気記事×言語内訳・流入元・Bot除外・Discordサマリー送信（`yap:analytics-digest`）を標準装備

---

## Docker クイックスタート（3分で起動）

```bash
git clone https://github.com/YAP-Tamo/YetAnotherPress.git
cd YetAnotherPress

cp .env.example .env
cp src/.env.example src/.env
# .env と src/.env の DB 設定や APP_LOCALE（ja または en）を設定

docker compose up -d --build
docker exec yap-php composer install --no-dev --optimize-autoloader
docker exec yap-php php artisan key:generate --force
docker exec yap-php php artisan migrate --seed --force
docker exec yap-php php artisan storage:link
docker exec yap-php chown -R 33:33 storage bootstrap/cache
docker exec yap-php php artisan optimize
```

ブラウザで `http://localhost:8080` にアクセスして完了です！

---

## 無料 公式書籍PDF（全3巻 × 11か国語 ＝ 計33冊）＆ 紹介パンフレット

- **第1巻 完全操作説明書**（29P / SVG図版15点 × 11言語）
- **第2巻 初心者向けDocker構築ガイド**（21P / SVG図版10点 × 11言語）
- **第3巻 本格構築・商用運用ガイド**（15P / SVG図版11点 × 11言語）
  👉 https://yetanotherpress.net/downloads から全巻無料ダウンロード可能
- **3ページ紹介パンフレットPDF**：[日本語版](docs/YetAnotherPress_Brochure_JA.pdf) / [英語版](docs/YetAnotherPress_Brochure_EN.pdf)

## ライセンス
[MIT License](LICENSE)（個人・商用・企業サイト・受託制作すべて無料で利用可能）
