@extends('layouts.blog')

@section('title', (($currentLang ?? 'ja') === 'ja' ? '読者ファイル投稿' : 'Submit a File') . ' — ' . $siteTitle)

@php
    $isJa = ($currentLang ?? 'ja') === 'ja';
    $subTs = (string) time();
    $subSig = hash_hmac('sha256', "submit:{$subTs}:" . session()->getId(), (string) config('app.key'));
@endphp

@section('content')
    <article class="prose-card">
        <h1 style="font-size:calc(1.6rem * var(--t-heading-scale));margin-bottom:8px;">
            📤 {{ $isJa ? '読者ファイル投稿フォーム' : 'Community File Submission' }}
        </h1>
        <p style="color:var(--t-muted);font-size:0.9rem;margin-bottom:18px;line-height:1.7;">
            {{ $isJa
                ? '自作ソフトウェア・作品・画像・資料などのファイルを投稿できます。アップロードされたファイルは非公開領域へ隔離され、自動セキュリティ検査と管理者の承認を経て配布一覧（/downloads）へ公開されます。'
                : 'Submit your software, creations, images, or documents. All uploads are quarantined in private storage, automatically security-scanned, and reviewed by an administrator before publication.' }}
        </p>

        @if($securityMode !== 'normal' || empty($subConfig['enabled']))
            <div style="padding:16px;border-radius:10px;background:var(--t-bg);border:1px solid var(--t-border);color:var(--t-muted);">
                {{ $isJa ? '現在、読者からのファイル投稿受付は停止しています。' : 'Community file submissions are currently closed.' }}
            </div>
        @else
            <div style="padding:12px 14px;border-radius:10px;background:var(--t-bg);border:1px solid var(--t-border);font-size:0.82rem;color:var(--t-muted);margin-bottom:18px;line-height:1.65;">
                🛡️ <strong>{{ $isJa ? '自動セキュリティ検査・投稿ルール' : 'Automated Security Scan & Rules' }}</strong><br>
                ・{{ $isJa ? '許可されている形式:' : 'Allowed formats:' }} <code>{{ implode(', ', $subConfig['allowed_exts']) }}</code><br>
                ・{{ $isJa ? '最大ファイルサイズ:' : 'Max file size:' }} <strong>{{ $subConfig['max_mb'] }} MB</strong>（{{ $isJa ? '1時間あたり5件まで' : 'up to 5/hour' }}）<br>
                ・{{ $isJa ? '実行ファイル（.exe / .php / .bat / .sh / .js / .svg / .html 等）や危険なZIP中身は自動検査で拒否・承認不可となります。' : 'Executable files, scripts, SVG/HTML, and unsafe archive contents are automatically blocked.' }}
            </div>

            <form action="{{ route('blog.submit.store') }}" method="post" enctype="multipart/form-data" style="display:grid;gap:14px;">
                @csrf
                <input type="hidden" name="_sub_ts" value="{{ $subTs }}">
                <input type="hidden" name="_sub_sig" value="{{ $subSig }}">
                <div style="position:absolute;left:-9999px;top:-9999px;opacity:0;height:0;overflow:hidden;" aria-hidden="true">
                    <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ $isJa ? '投稿者名（公開表記）*' : 'Author / Handle *' }}</label>
                        <input type="text" name="submitter_name" required maxlength="100" value="{{ old('submitter_name') }}"
                               style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ $isJa ? '連絡用メールアドレス（任意・非公開）' : 'Contact Email (optional, private)' }}</label>
                        <input type="email" name="submitter_email" maxlength="160" value="{{ old('submitter_email') }}"
                               style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ $isJa ? '作品・ファイルタイトル *' : 'Title *' }}</label>
                        <input type="text" name="title" required maxlength="180" value="{{ old('title') }}"
                               style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ $isJa ? 'バージョン（任意）' : 'Version (optional)' }}</label>
                        <input type="text" name="version" maxlength="40" value="{{ old('version', '1.0') }}" placeholder="1.0"
                               style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                </div>

                <div>
                    <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ $isJa ? '種別 *' : 'Category *' }}</label>
                    <select name="category" required style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                        @foreach($categories as $ck => $clabel)
                            <option value="{{ $ck }}" @selected(old('category') === $ck)>{{ $clabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ $isJa ? '説明・遊び方・動作環境など' : 'Description / Notes' }}</label>
                    <textarea name="description" rows="5" maxlength="3000"
                              style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);font-family:inherit;">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ $isJa ? 'アップロードするファイル *' : 'File to Upload *' }}</label>
                    <input type="file" name="file" required
                           style="width:100%;padding:10px;border-radius:8px;border:1px dashed var(--t-border);background:var(--t-bg);color:var(--t-text);">
                </div>

                <label style="display:flex;align-items:center;gap:8px;font-size:0.86rem;cursor:pointer;">
                    <input type="checkbox" name="terms_agreed" value="1" required>
                    <span>{{ $isJa ? '自作・権利保有ファイルであり、マルウェアや違法コンテンツを含まないことに同意します。' : 'I confirm I hold the rights to this file and it contains no malware or unlawful content.' }}</span>
                </label>

                <div>
                    <button type="submit" class="btn-cta">📤 {{ $isJa ? '自動セキュリティ検査を実行して投稿する' : 'Scan & Submit File' }}</button>
                </div>
            </form>
        @endif
    </article>
@endsection
