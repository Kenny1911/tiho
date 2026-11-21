<?php

declare(strict_types=1);

$title = 'Секрет не найден — Тихо';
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
                <div class="panel errorwrap">
                    <div class="errorart">
                        <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M12 9v4m0 4h.01"/>
                            <path d="M10.3 3.9 2.4 17.5A2 2 0 0 0 4.1 20h15.8a2 2 0 0 0 1.7-2.5L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
                        </svg>
                    </div>
                    <div class="errorcode">ERROR / 404</div>
                    <h1>Секрет не найден</h1>
                    <p>Возможно, ссылка устарела, секрет уже был просмотрен или адрес указан с ошибкой.</p>
                    <div class="errdetails">CODE: SECRET_NOT_FOUND<br>STATUS: 404</div>
                    <a class="primary error-home" href="/">Вернуться на главную</a>
                </div>
            </section>
        </main>
    </div>

    <?php require __DIR__ . '/partials/foot.php'; ?>

</body>
