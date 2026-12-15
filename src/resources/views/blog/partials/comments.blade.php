@php
$cmAll = [
    'ja' => ['heading' => 'コメント・メッセージ', 'intro' => 'ご感想・ご質問・フィードバックなどお気軽にどうぞ！（管理者の確認後に公開されます）', 'empty' => 'まだコメント・メッセージはありません。', 'name' => 'お名前 *', 'email' => 'メールアドレス（任意・非公開）', 'body' => 'コメントやメッセージを入力...', 'submit' => 'メッセージを送信'],
    'en' => ['heading' => 'Comments & Messages', 'intro' => 'Feel free to share your thoughts, questions, or feedback! (Published after moderator review)', 'empty' => 'No comments yet. Be the first to leave a message!', 'name' => 'Your Name *', 'email' => 'Email (Optional, kept private)', 'body' => 'Write your comment or message...', 'submit' => 'Post Comment'],
    'zh-tw' => ['heading' => '留言與評論', 'intro' => '歡迎隨時分享您的感想、問題或建議！（管理員審核後公開）', 'empty' => '目前尚無留言，歡迎搶先留言！', 'name' => '您的姓名 *', 'email' => '電子郵件（選填，不公開）', 'body' => '請輸入留言或評論...', 'submit' => '送出留言'],
    'zh' => ['heading' => '评论与留言', 'intro' => '欢迎随时分享您的感想、问题或建议！（管理员审核后公开）', 'empty' => '暂无评论，欢迎抢先留言！', 'name' => '您的姓名 *', 'email' => '电子邮箱（选填，不公开）', 'body' => '请输入评论或留言...', 'submit' => '发送留言'],
    'ko' => ['heading' => '댓글 및 메시지', 'intro' => '소감, 질문, 피드백을 편하게 남겨 주세요! (관리자 확인 후 공개됩니다)', 'empty' => '아직 댓글이 없습니다. 첫 댓글을 남겨 보세요!', 'name' => '이름 *', 'email' => '이메일 (선택·비공개)', 'body' => '댓글이나 메시지를 입력하세요...', 'submit' => '메시지 보내기'],
    'es' => ['heading' => 'Comentarios y Mensajes', 'intro' => '¡Comparte tus comentarios, preguntas o sugerencias! (Se publicará tras revisión)', 'empty' => 'Aún no hay comentarios.', 'name' => 'Tu nombre *', 'email' => 'Correo electrónico (Opcional, privado)', 'body' => 'Escribe tu comentario o mensaje...', 'submit' => 'Enviar comentario'],
    'fr' => ['heading' => 'Commentaires & Messages', 'intro' => 'N\'hésitez pas à partager vos avis, questions ou retours ! (Publié après modération)', 'empty' => 'Aucun commentaire pour le moment.', 'name' => 'Votre nom *', 'email' => 'E-mail (Optionnel, privé)', 'body' => 'Écrivez votre commentaire ou message...', 'submit' => 'Envoyer'],
    'de' => ['heading' => 'Kommentare & Nachrichten', 'intro' => 'Teilen Sie gern Feedback, Fragen oder Ideen! (Wird nach Prüfung veröffentlicht)', 'empty' => 'Noch keine Kommentare vorhanden.', 'name' => 'Ihr Name *', 'email' => 'E-Mail (Optional, privat)', 'body' => 'Kommentar oder Nachricht eingeben...', 'submit' => 'Nachricht senden'],
    'pt' => ['heading' => 'Comentários e Mensagens', 'intro' => 'Fique à vontade para compartilhar dúvidas ou sugestões! (Publicado após moderação)', 'empty' => 'Ainda não há comentários.', 'name' => 'Seu nome *', 'email' => 'E-mail (Opcional, privado)', 'body' => 'Escreva seu comentário ou mensagem...', 'submit' => 'Enviar mensagem'],
    'it' => ['heading' => 'Commenti e Messaggi', 'intro' => 'Condividi liberamente impressioni, domande o suggerimenti! (Pubblicato dopo verifica)', 'empty' => 'Nessun commento al momento.', 'name' => 'Il tuo nome *', 'email' => 'Email (Opzionale, privata)', 'body' => 'Scrivi il tuo commento o messaggio...', 'submit' => 'Invia messaggio'],
    'ru' => ['heading' => 'Комментарии и сообщения', 'intro' => 'Делитесь вопросами, отзывами и идеями! (Публикуется после проверки)', 'empty' => 'Комментариев пока нет.', 'name' => 'Ваше имя *', 'email' => 'Email (необязательно, скрыт)', 'body' => 'Введите комментарий или сообщение...', 'submit' => 'Отправить'],
];
$cm = $cmAll[$currentLang ?? 'ja'] ?? $cmAll['en'];
@endphp

<section class="prose-card" style="margin-top:28px;" id="comments">
    <h3 style="margin-bottom:8px;">{{ $cm['heading'] }} ({{ $target->approvedComments->count() }})</h3>
    <p style="color:var(--t-muted);font-size:0.86rem;margin-bottom:16px;">{{ $cm['intro'] }}</p>

    @forelse($target->approvedComments as $c)
        <div style="border-bottom:1px solid var(--t-border);padding:14px 0;">
            <div style="font-size:0.84rem;color:var(--t-muted);margin-bottom:6px;">
                <strong style="color:var(--t-text);">{{ $c->author_name }}</strong>
                ・ {{ $c->created_at->format('Y-m-d H:i') }}
            </div>
            <p style="white-space:pre-wrap;">{{ $c->body }}</p>
        </div>
    @empty
        <p style="color:var(--t-muted);font-size:0.9rem;margin-bottom:18px;">{{ $cm['empty'] }}</p>
    @endforelse

    @if($securityMode === 'normal')
        <form action="{{ $actionUrl }}" method="post" style="margin-top:20px;display:grid;gap:12px;">
            @csrf
            <div style="display:none;" aria-hidden="true">
                <input type="text" name="website_url" tabindex="-1" autocomplete="off">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <input type="text" name="author_name" required maxlength="80" placeholder="{{ $cm['name'] }}" value="{{ old('author_name') }}"
                       style="padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                <input type="email" name="author_email" maxlength="160" placeholder="{{ $cm['email'] }}" value="{{ old('author_email') }}"
                       style="padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
            </div>
            <textarea name="body" required rows="4" maxlength="2000" placeholder="{{ $cm['body'] }}"
                      style="padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);font-family:inherit;">{{ old('body') }}</textarea>
            <div>
                <button type="submit" class="btn-cta" style="border:none;cursor:pointer;">{{ $cm['submit'] }}</button>
            </div>
        </form>
    @endif
</section>
