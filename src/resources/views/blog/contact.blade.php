@extends('layouts.blog')

@section('title', (($currentLang ?? 'ja') === 'ja' ? 'お問い合わせ' : 'Contact Us') . ' — ' . $siteTitle)

@section('content')
    <article class="prose-card">
        <h1 style="font-size:calc(1.65rem * var(--t-heading-scale));margin-bottom:10px;">
            {{ ($currentLang ?? 'ja') === 'ja' ? 'お問い合わせフォーム' : 'Contact Us' }}
        </h1>
        <p style="color:var(--t-muted);font-size:0.9rem;margin-bottom:20px;">
            {{ ($currentLang ?? 'ja') === 'ja'
                ? 'お仕事のご相談・お見積り・製品や記事に関するご質問など、下記フォームよりお気軽にお問い合わせください。内容は非公開で管理者に届きます。'
                : 'Please use the form below for inquiries, quotes, or questions. Your message will be sent privately to our team.' }}
        </p>

        @if($securityMode === 'normal')
            <form action="{{ route('blog.contact.store') }}" method="post" style="display:grid;gap:14px;">
                @csrf
                <input type="hidden" name="lang" value="{{ $currentLang ?? 'ja' }}">
                <div style="display:none;" aria-hidden="true">
                    <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ ($currentLang ?? 'ja') === 'ja' ? '会社名 / 団体名（任意）' : 'Company / Organization (Optional)' }}</label>
                        <input type="text" name="company" maxlength="120" value="{{ old('company') }}"
                               style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ ($currentLang ?? 'ja') === 'ja' ? 'お名前 *' : 'Your Name *' }}</label>
                        <input type="text" name="name" required maxlength="100" value="{{ old('name') }}"
                               style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ ($currentLang ?? 'ja') === 'ja' ? 'メールアドレス *' : 'Email Address *' }}</label>
                        <input type="email" name="email" required maxlength="160" value="{{ old('email') }}"
                               style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ ($currentLang ?? 'ja') === 'ja' ? '電話番号（任意）' : 'Phone (Optional)' }}</label>
                        <input type="text" name="phone" maxlength="40" value="{{ old('phone') }}"
                               style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ ($currentLang ?? 'ja') === 'ja' ? 'お問い合わせ種別 *' : 'Category *' }}</label>
                        <select name="category" required style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                            @foreach(\App\Models\Inquiry::CATEGORIES as $ck => $cl)
                                <option value="{{ $ck }}" @selected(old('category') === $ck)>{{ $cl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ ($currentLang ?? 'ja') === 'ja' ? '件名 *' : 'Subject *' }}</label>
                        <input type="text" name="subject" required maxlength="200" value="{{ old('subject') }}"
                               style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                </div>

                <div>
                    <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ ($currentLang ?? 'ja') === 'ja' ? 'お問い合わせ内容 *' : 'Message *' }}</label>
                    <textarea name="message" required rows="6" maxlength="4000"
                              style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);font-family:inherit;">{{ old('message') }}</textarea>
                </div>

                <label style="display:flex;align-items:center;gap:8px;font-size:0.86rem;cursor:pointer;">
                    <input type="checkbox" name="privacy_agreed" value="1" required>
                    <span>
                        <a href="{{ ($langPrefix ?? '') . '/page/privacy-policy' }}" target="_blank">{{ ($currentLang ?? 'ja') === 'ja' ? 'プライバシーポリシー' : 'Privacy Policy' }}</a>
                        {{ ($currentLang ?? 'ja') === 'ja' ? 'に同意の上、送信します。' : ' — I agree to the privacy policy.' }}
                    </span>
                </label>

                <div>
                    <button type="submit" class="btn-cta">{{ ($currentLang ?? 'ja') === 'ja' ? '送信する' : 'Send Message' }}</button>
                </div>
            </form>
        @else
            <p style="color:var(--t-muted);">現在メンテナンス・保護モードのためフォーム送信を一時停止しています。</p>
        @endif
    </article>
@endsection
