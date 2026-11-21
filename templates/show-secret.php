<?php

declare(strict_types=1);

/**
 * @var string $secret
 */

$title = 'Секрет — Тихо';
?>

<?php ob_start() ?>

<section class="view active">
    <h1>Секрет перед вами.<br>Только для вас.</h1>
    <p class="intro">Никому не пересылайте эту страницу и не оставляйте её открытой на чужих устройствах.</p>

    <div class="panel">
        <div class="label">Содержимое секрета</div>
        <div class="resultcard">
            <div class="smallcap">SECRET · PRIVATE</div>
            <pre class="secrettext" id="secretText"><?= htmlspecialchars($secret, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></pre>
            <div class="secret-actions">
                <button class="copy" type="button" data-copy="#secretText">Копировать</button>
            </div>
        </div>
        <div class="pills">
            <span class="pill">▣ Только по ссылке</span>
            <span class="pill">◈ Не публикуйте</span>
        </div>
        <div class="notice">Важно: ссылка открывает секрет тому, у кого она есть. Передавайте её только адресату и удалите сообщение после прочтения.</div>
        <div class="result-actions">
            <a class="primary" href="/">Создать свой секрет</a>
        </div>
    </div>
</section>

<?php $content = ob_get_clean(); require __DIR__.'/partials/layout.php' ?>
