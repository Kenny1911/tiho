<?php

declare(strict_types=1);

/**
 * @var string $secret
 */

$title = 'Секрет — Тихо';
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <?php require __DIR__.'/partials/head.php' ?>
</head>

<body>
    <div class="shell">

        <?php require __DIR__ . '/partials/header.php' ?>

        <main>
            <section class="view active">
                <div class="eyebrow">PRIVATE SHARING / SECRET</div>
                <div class="resulthead">
                    <div class="successicon">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="5" y="10" width="14" height="11" rx="2"/>
                            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                            <path d="M12 14v3"/>
                        </svg>
                    </div>
                    <div>
                        <div class="label">Вам передали секрет</div>
                        <div class="hint">Скопируйте его, пока страница открыта</div>
                    </div>
                </div>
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
        </main>
    </div>

    <?php require __DIR__ . '/partials/foot.php'; ?>

</body>
