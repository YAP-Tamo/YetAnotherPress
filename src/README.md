# YetAnotherPress

> **"Not WordPress. Just a safer, calmer, design-first blog engine."**
> **「WordPress ではなく、もっと安全で、CSS 知識なしに美しくデザインできる別のブログ基盤を。」**

YetAnotherPress is a **security-first, no-code visual blog CMS** built on **Laravel + MariaDB + Nginx**, packaged as an all-in-one Docker image with automatic HTTPS via Caddy.

## Key Features
- **Visual Theme Studio (No CSS / No PHP)**: Live side-by-side preview (Desktop / Tablet / Mobile), 5 curated presets, 10 color pickers, typography sliders, layout/grid/sidebar builder, menu manager, and **one-click design rollback**.
- **Security Operations Center (SOC)**: One-click **Read-Only** & **Emergency Lockdown** modes, dynamic WAF rules (IP / Path / User-Agent), active session kill-switch, immutable audit logs, and built-in **`composer audit`** vulnerability scanner.
- **Hardened by Design**: Zero third-party PHP plugin execution, XSS-proof `SafeMarkdown`, MIME + binary validated media uploads, customizable `ADMIN_PATH`, and built-in **RFC 6238 TOTP 2FA** (Google Authenticator / 1Password compatible).
- **Complete Blog Essentials**: Posts & Pages, Markdown toolbar + live preview, Revisions, Categories & Tags, Media Library, Comment moderation with one-click spam+IP ban, RSS 2.0, XML Sitemap, and Search.

## 3-Minute Quick Install (Linux VPS)

```bash
curl -fsSL https://raw.githubusercontent.com/<YOUR_ORG>/yetanotherpress/main/install.sh | sudo bash
```

Answer just **2 questions** (your domain & admin email). The installer automatically configures Swap (if needed), Docker, strong random passwords, a secret `ADMIN_PATH`, and **automatic Let's Encrypt HTTPS via Caddy**.

## Documentation (PDF)
- **Japanese (Easy / Designer Edition)**: `docs/YetAnotherPress_かんたん導入ガイド_JP.pdf`
- **Japanese (Full Engineering Guide)**: `docs/YetAnotherPress_構築ガイド.pdf`
- **English (Easy / Designer Quickstart)**: `docs/YetAnotherPress_Quickstart_Guide_EN.pdf`
- **English (Full Engineering Guide)**: `docs/YetAnotherPress_Installation_Guide_EN.pdf`

## Publishing Your Own Docker Image
Push this repository to GitHub (`main` branch or tag `v1.0.0`). The included `.github/workflows/docker-publish.yml` automatically builds and publishes multi-arch (`linux/amd64` + `linux/arm64`) images to `ghcr.io/<YOUR_ORG>/yetanotherpress:latest`.

## License & Disclaimer / ライセンス・免責事項
- **Copyright (c) 2026 NL Tech Works (`nl-tech-works.net`). All Rights Reserved.**
- Free to install and use as-is for your own blog/website. **Unauthorized modification, redistribution, or commercialization is prohibited.**
- Provided **"AS IS"** without warranty of any kind; the copyright holder assumes no liability for any damages or security incidents arising from its use.
- **個人・法人問わずご自身のサイト運営のために無償で利用可能ですが、無断での改変・再配布・商品化（有償提供等）は禁止です。** 本ソフトウェアは現状有姿で提供され、利用により生じたいかなる損害についても著作権者は責任を負いません。
- Full bilingual terms: see [`LICENSE`](./LICENSE).
