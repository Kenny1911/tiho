<?php

declare(strict_types=1);

$title = 'Тихо — безопасная передача секретов';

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
            <section class="view active" id="create">
                <div class="eyebrow">PRIVATE SHARING / 001</div>
                <h1>Передайте секрет.<br>Не оставляйте следов.</h1>
                <p class="intro">Сообщение будет зашифровано в вашем браузере. Мы сохраним только зашифрованные данные — без доступа к содержимому.</p>

                <form class="panel" id="secret-form" novalidate>
                    <div class="fieldhead">
                        <span class="label">Ваш секрет</span>
                        <span class="hint">Текст или пароль</span>
                    </div>
                    <textarea id="secret" name="secret" maxlength="10000" placeholder="Вставьте пароль, токен или конфиденциальное сообщение…" required></textarea>
                    <div class="meta"><span>END-TO-END ENCRYPTED</span><span id="count">0 / 10 000</span></div>

                    <div class="sectionline"></div>
                    <div class="settings-title">Настройки ссылки</div>
                    <div class="settings">
                        <div class="control">
                            <label for="expiry">Срок действия</label>
                            <div class="selectwrap">
                                <select id="expiry" name="expiry">
                                    <option value="1 час">1 час</option>
                                    <option value="3 часа" selected>3 часа</option>
                                    <option value="1 день">1 день</option>
                                </select>
                            </div>
                        </div>
                        <div class="control">
                            <label>Доступ</label>
                            <div class="togglebox">
                                <div class="togglecopy">
                                    <strong>Одноразовая ссылка</strong>
                                    <span>Удалить после первого просмотра</span>
                                </div>
                                <input class="switch" type="checkbox" id="once" name="once" checked>
                            </div>
                        </div>
                    </div>

                    <div class="securitynote">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>
                        <span>Ключ шифрования будет передан отдельно от данных. Ссылка доступна только до истечения срока или первого просмотра — в зависимости от настроек.</span>
                    </div>

                    <p class="alert" id="error" role="alert" hidden></p>

                    <button class="primary" type="submit" id="createBtn">Зашифровать и создать ссылку <span>↗</span></button>
                </form>
            </section>

            <section class="view" id="result">
                <div class="eyebrow">PRIVATE SHARING / 002</div>
                <div class="resulthead">
                    <div class="successicon">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="m5 12 4 4L19 6"/>
                        </svg>
                    </div>
                    <div>
                        <div class="label">Секрет готов к отправке</div>
                        <div class="hint">Данные зашифрованы на этом устройстве</div>
                    </div>
                </div>
                <h1>Ссылка создана.<br>Теперь ваша очередь.</h1>
                <p class="intro">Отправьте ссылку получателю удобным способом. Не публикуйте её в открытых каналах.</p>

                <div class="panel">
                    <div class="label">Ваша секретная ссылка</div>
                    <div class="resultcard">
                        <div class="smallcap">LINK · PRIVATE</div>
                        <div class="linkrow">
                            <input id="shareLink" readonly value="">
                            <button class="copy" type="button" data-copy="#shareLink">Копировать</button>
                        </div>
                    </div>
                    <div class="pills">
                        <span class="pill">⌛ Живёт: <b id="resultExpiry">3 часа</b></span>
                        <span class="pill">◉ <b id="resultOnce">Одноразовый доступ</b></span>
                        <span class="pill">▣ AES-256-GCM</span>
                    </div>
                    <div class="notice">Важно: фрагмент после символа # содержит ключ расшифрования. Браузер не отправляет его в HTTP-запросе, но ссылка целиком даёт доступ к секрету. Передавайте её только адресату.</div>
                    <div class="result-actions">
                        <button class="primary" id="newBtn" type="button">Создать ещё один секрет</button>
                    </div>
                </div>

            </section>
        </main>

    </div>

    <?php require __DIR__ . '/partials/foot.php'; ?>
</body>
