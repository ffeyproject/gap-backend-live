<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->registerCss(file_get_contents(__DIR__ . '/chat.css'));
$this->registerJs(file_get_contents(__DIR__ . '/js/chat.js'));
?>
<aside id="user-chat" data-me="<?= (int)$user->id ?>"
       data-sync="<?= Html::encode(Url::to(['/chat/sync'])) ?>"
       data-send="<?= Html::encode(Url::to(['/chat/send'])) ?>">
    <button class="chat-launch" type="button" aria-label="Buka chat" aria-expanded="false">
        <i class="fa fa-comments"></i> Chat <b hidden></b>
    </button>
    <section hidden aria-label="Chat pribadi">
        <header>
            <button type="button" class="chat-back" aria-label="Kembali" hidden><i class="fa fa-arrow-left"></i></button>
            <div><strong>Chat</strong><small></small></div>
            <button type="button" class="chat-close" aria-label="Tutup"><i class="fa fa-times"></i></button>
        </header>
        <div class="chat-list">
            <input type="search" placeholder="Cari nama" aria-label="Cari nama">
            <div class="chat-people"></div>
        </div>
        <div class="chat-thread" hidden>
            <div class="chat-scroll">
                <button type="button" class="chat-older" hidden>Muat pesan sebelumnya</button>
                <div class="chat-log" role="log"></div>
            </div>
            <form>
                <textarea rows="2" maxlength="2000" placeholder="Tulis pesan…" aria-label="Pesan"></textarea>
                <button type="submit" aria-label="Kirim"><i class="fa fa-paper-plane"></i></button>
            </form>
        </div>
        <div class="chat-error" role="status" hidden></div>
    </section>
</aside>
