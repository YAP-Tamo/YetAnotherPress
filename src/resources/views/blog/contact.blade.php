@extends('layouts.blog')

@php
$ctAll = [
    'ja' => [
        'title' => 'お問い合わせ', 'h1' => 'お問い合わせフォーム',
        'desc' => 'お仕事のご相談・お見積り・製品や記事に関するご質問など、下記フォームよりお気軽にお問い合わせください。内容は非公開で管理者に届きます。',
        'company' => '会社名 / 団体名（任意）', 'name' => 'お名前 *', 'email' => 'メールアドレス *',
        'phone' => '電話番号（任意）', 'category' => 'お問い合わせ種別 *', 'subject' => '件名 *',
        'message' => 'お問い合わせ内容 *', 'privacy' => 'プライバシーポリシー', 'agree' => 'に同意の上、送信します。',
        'submit' => '送信する', 'closed' => '現在メンテナンス・保護モードのためフォーム送信を一時停止しています。',
        'cats' => ['general' => '一般的なお問い合わせ', 'product' => '製品・サービスについて', 'quote' => 'お見積り・ご依頼', 'media' => '取材・メディア掲載', 'recruit' => '採用について'],
    ],
    'en' => [
        'title' => 'Contact Us', 'h1' => 'Contact Us',
        'desc' => 'Please use the form below for inquiries, quotes, or questions. Your message will be sent privately to our team.',
        'company' => 'Company / Organization (Optional)', 'name' => 'Your Name *', 'email' => 'Email Address *',
        'phone' => 'Phone (Optional)', 'category' => 'Category *', 'subject' => 'Subject *',
        'message' => 'Message *', 'privacy' => 'Privacy Policy', 'agree' => ' — I agree to the privacy policy.',
        'submit' => 'Send Message', 'closed' => 'Form submissions are temporarily paused during maintenance mode.',
        'cats' => ['general' => 'General Inquiry', 'product' => 'Products & Services', 'quote' => 'Quote / Request', 'media' => 'Press & Media', 'recruit' => 'Careers / Collaboration'],
    ],
        'zh-tw' => [
        'title' => '聯絡我們', 'h1' => '聯絡表單',
        'desc' => '如有諮詢、報價或產品相關問題，請填寫以下表單。內容將私密傳送給管理團隊。',
        'company' => '公司 / 機構名稱（選填）', 'name' => '姓名 *', 'email' => '電子郵件 *',
        'phone' => '聯絡電話（選填）', 'category' => '諮詢類別 *', 'subject' => '主旨 *',
        'message' => '諮詢內容 *', 'privacy' => '隱私權政策', 'agree' => ' — 我同意隱私權政策並送出。',
        'submit' => '送出訊息', 'closed' => '系統維護期間暫時停止表單送出。',
        'cats' => ['general' => '一般諮詢', 'product' => '關於產品與服務', 'quote' => '報價與委託', 'media' => '媒體採訪與報導', 'recruit' => '合作與招募'],
    ],
    'zh' => [
        'title' => '联系我们', 'h1' => '联系表单',
        'desc' => '如有咨询、报价或产品相关问题，请填写以下表单。内容将私密发送给管理团队。',
        'company' => '公司 / 机构名称（选填）', 'name' => '姓名 *', 'email' => '电子邮箱 *',
        'phone' => '联系电话（选填）', 'category' => '咨询类别 *', 'subject' => '主题 *',
        'message' => '咨询内容 *', 'privacy' => '隐私政策', 'agree' => ' — 我同意隐私政策并提交。',
        'submit' => '发送消息', 'closed' => '系统维护期间暂时停止表单提交。',
        'cats' => ['general' => '一般咨询', 'product' => '关于产品与服务', 'quote' => '报价与委托', 'media' => '媒体采访与报道', 'recruit' => '合作与招聘'],
    ],
    'ko' => [
        'title' => '문의하기', 'h1' => '문의 양식',
        'desc' => '도입 상담, 견적, 제품 및 기사에 관한 질문은 아래 양식을 통해 편하게 문의해 주세요. 내용은 비공개로 관리자에게 전달됩니다.',
        'company' => '회사명 / 단체명 (선택)', 'name' => '이름 *', 'email' => '이메일 주소 *',
        'phone' => '전화번호 (선택)', 'category' => '문의 유형 *', 'subject' => '제목 *',
        'message' => '문의 내용 *', 'privacy' => '개인정보 처리방침', 'agree' => '에 동의하고 전송합니다.',
        'submit' => '문의 보내기', 'closed' => '현재 유지보수 모드로 인해 양식 제출이 일시 중단되었습니다.',
        'cats' => ['general' => '일반 문의', 'product' => '제품·서비스 문의', 'quote' => '견적·의뢰', 'media' => '취재·미디어 게재', 'recruit' => '채용·협업 문의'],
    ],
    'es' => [
        'title' => 'Contacto', 'h1' => 'Formulario de Contacto',
        'desc' => 'Utiliza el siguiente formulario para consultas, presupuestos o preguntas. Tu mensaje se enviará de forma privada.',
        'company' => 'Empresa / Organización (Opcional)', 'name' => 'Nombre *', 'email' => 'Correo electrónico *',
        'phone' => 'Teléfono (Opcional)', 'category' => 'Categoría *', 'subject' => 'Asunto *',
        'message' => 'Mensaje *', 'privacy' => 'Política de Privacidad', 'agree' => ' — Acepto la política de privacidad.',
        'submit' => 'Enviar mensaje', 'closed' => 'El envío de formularios está pausado temporalmente.',
        'cats' => ['general' => 'Consulta general', 'product' => 'Productos y servicios', 'quote' => 'Presupuesto / Solicitud', 'media' => 'Prensa y medios', 'recruit' => 'Colaboración / Empleo'],
    ],
    'fr' => [
        'title' => 'Contact', 'h1' => 'Formulaire de Contact',
        'desc' => 'Utilisez le formulaire ci-dessous pour toute demande, devis ou question. Votre message est transmis en privé.',
        'company' => 'Entreprise / Organisation (Optionnel)', 'name' => 'Nom *', 'email' => 'Adresse e-mail *',
        'phone' => 'Téléphone (Optionnel)', 'category' => 'Catégorie *', 'subject' => 'Objet *',
        'message' => 'Message *', 'privacy' => 'Politique de confidentialité', 'agree' => ' — J\'accepte la politique de confidentialité.',
        'submit' => 'Envoyer', 'closed' => 'Les soumissions sont temporairement suspendues.',
        'cats' => ['general' => 'Demande générale', 'product' => 'Produits & Services', 'quote' => 'Devis / Mission', 'media' => 'Presse & Médias', 'recruit' => 'Recrutement / Partenariat'],
    ],
    'de' => [
        'title' => 'Kontakt', 'h1' => 'Kontaktformular',
        'desc' => 'Nutzen Sie das Formular für Anfragen, Angebote oder Fragen. Ihre Nachricht wird vertraulich übermittelt.',
        'company' => 'Unternehmen / Organisation (Optional)', 'name' => 'Ihr Name *', 'email' => 'E-Mail-Adresse *',
        'phone' => 'Telefon (Optional)', 'category' => 'Kategorie *', 'subject' => 'Betreff *',
        'message' => 'Nachricht *', 'privacy' => 'Datenschutzerklärung', 'agree' => ' — Ich stimme der Datenschutzerklärung zu.',
        'submit' => 'Nachricht senden', 'closed' => 'Formularübermittlungen sind vorübergehend pausiert.',
        'cats' => ['general' => 'Allgemeine Anfrage', 'product' => 'Produkte & Services', 'quote' => 'Angebot / Auftrag', 'media' => 'Presse & Medien', 'recruit' => 'Karriere / Kooperation'],
    ],
    'pt' => [
        'title' => 'Contato', 'h1' => 'Formulário de Contato',
        'desc' => 'Use o formulário abaixo para consultas, orçamentos ou dúvidas. Sua mensagem será enviada em sigilo.',
        'company' => 'Empresa / Organização (Opcional)', 'name' => 'Seu Nome *', 'email' => 'E-mail *',
        'phone' => 'Telefone (Opcional)', 'category' => 'Categoria *', 'subject' => 'Assunto *',
        'message' => 'Mensagem *', 'privacy' => 'Política de Privacidade', 'agree' => ' — Concordo com a política de privacidade.',
        'submit' => 'Enviar mensagem', 'closed' => 'Envios pausados temporariamente durante manutenção.',
        'cats' => ['general' => 'Consulta geral', 'product' => 'Produtos e Serviços', 'quote' => 'Orçamento / Pedido', 'media' => 'Imprensa e Mídia', 'recruit' => 'Carreiras / Parcerias'],
    ],
    'it' => [
        'title' => 'Contatti', 'h1' => 'Modulo di Contatto',
        'desc' => 'Usa il modulo qui sotto per richieste, preventivi o domande. Il messaggio verrà inviato in privato.',
        'company' => 'Azienda / Organizzazione (Opzionale)', 'name' => 'Nome *', 'email' => 'Indirizzo email *',
        'phone' => 'Telefono (Opzionale)', 'category' => 'Categoria *', 'subject' => 'Oggetto *',
        'message' => 'Messaggio *', 'privacy' => 'Privacy Policy', 'agree' => ' — Accetto la privacy policy.',
        'submit' => 'Invia messaggio', 'closed' => 'Invio temporaneamente sospeso per manutenzione.',
        'cats' => ['general' => 'Richiesta generale', 'product' => 'Prodotti e Servizi', 'quote' => 'Preventivo / Richiesta', 'media' => 'Stampa e Media', 'recruit' => 'Collaborazioni / Carriere'],
    ],
    'ru' => [
        'title' => 'Контакты', 'h1' => 'Форма обратной связи',
        'desc' => 'Используйте форму ниже для вопросов, запросов и предложений. Сообщение будет отправлено конфиденциально.',
        'company' => 'Компания / Организация (необязательно)', 'name' => 'Ваше имя *', 'email' => 'Электронная почта *',
        'phone' => 'Телефон (необязательно)', 'category' => 'Категория *', 'subject' => 'Тема *',
        'message' => 'Сообщение *', 'privacy' => 'Политика конфиденциальности', 'agree' => ' — Я согласен с политикой конфиденциальности.',
        'submit' => 'Отправить сообщение', 'closed' => 'Отправка форм временно приостановлена.',
        'cats' => ['general' => 'Общий вопрос', 'product' => 'Продукты и сервисы', 'quote' => 'Запрос / Оценка', 'media' => 'Пресса и СМИ', 'recruit' => 'Сотрудничество'],
    ],
];
$ct = $ctAll[$currentLang ?? 'ja'] ?? $ctAll['en'];
@endphp

@section('title', $ct['title'] . ' — ' . $siteTitle)

@section('content')
    <article class="prose-card">
        <h1 style="font-size:calc(1.65rem * var(--t-heading-scale));margin-bottom:10px;">
            {{ $ct['h1'] }}
        </h1>
        <p style="color:var(--t-muted);font-size:0.9rem;margin-bottom:20px;">
            {{ $ct['desc'] }}
        </p>

        @if($securityMode === 'normal')
            <form action="{{ route('blog.contact.store') }}" method="post" style="display:grid;gap:14px;">
                @csrf
                @php
                    $formTs = (string) time();
                    $formSig = hash_hmac('sha256', 'contact:' . $formTs, (string) config('app.key'));
                @endphp
                <input type="hidden" name="lang" value="{{ $currentLang ?? 'ja' }}">
                <input type="hidden" name="_form_ts" value="{{ $formTs }}">
                <input type="hidden" name="_form_sig" value="{{ $formSig }}">
                <div style="position:absolute;left:-9999px;top:-9999px;opacity:0;height:0;overflow:hidden;" aria-hidden="true">
                    <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ $ct['company'] }}</label>
                        <input type="text" name="company" maxlength="120" value="{{ old('company') }}"
                               style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ $ct['name'] }}</label>
                        <input type="text" name="name" required maxlength="100" value="{{ old('name') }}"
                               style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ $ct['email'] }}</label>
                        <input type="email" name="email" required maxlength="160" value="{{ old('email') }}"
                               style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ $ct['phone'] }}</label>
                        <input type="text" name="phone" maxlength="40" value="{{ old('phone') }}"
                               style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ $ct['category'] }}</label>
                        <select name="category" required style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                            @foreach(\App\Models\Inquiry::CATEGORIES as $ck => $clLabel)
                                <option value="{{ $ck }}" @selected(old('category') === $ck)>{{ $ct['cats'][$ck] ?? $clLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ $ct['subject'] }}</label>
                        <input type="text" name="subject" required maxlength="200" value="{{ old('subject') }}"
                               style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                </div>

                <div>
                    <label style="display:block;font-size:0.84rem;font-weight:700;margin-bottom:4px;">{{ $ct['message'] }}</label>
                    <textarea name="message" required rows="6" maxlength="4000"
                              style="width:100%;padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);font-family:inherit;">{{ old('message') }}</textarea>
                </div>

                <label style="display:flex;align-items:center;gap:8px;font-size:0.86rem;cursor:pointer;">
                    <input type="checkbox" name="privacy_agreed" value="1" required>
                    <span>
                        <a href="{{ ($langPrefix ?? '') . '/page/privacy-policy' }}" target="_blank">{{ $ct['privacy'] }}</a>
                        {{ $ct['agree'] }}
                    </span>
                </label>

                <div>
                    <button type="submit" class="btn-cta">{{ $ct['submit'] }}</button>
                </div>
            </form>
        @else
            <p style="color:var(--t-muted);">{{ $ct['closed'] }}</p>
        @endif
    </article>
@endsection
