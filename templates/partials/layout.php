<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/assets/style.css">
</head>

<body>
<div class="shell">

    <header class="top">
        <a class="brand" href="/">
        <span class="mark">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="5" y="10" width="14" height="11" rx="2"/>
                <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                <path d="M12 14v3"/>
            </svg>
        </span>
            <span class="brand-name">тихо<span class="brand-dot">.</span></span>
        </a>
        <div class="top-actions">
            <div class="topnote"><i class="live"></i> Шифрование происходит в вашем браузере</div>
            <a class="github-link" href="https://github.com/Kenny1911/tiho" target="_blank" rel="noopener noreferrer" aria-label="Исходный код на GitHub" title="Исходный код на GitHub">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 .3a12 12 0 0 0-3.8 23.4c.6.1.8-.3.8-.6v-2.3c-3.3.7-4-1.6-4-1.6-.6-1.4-1.4-1.8-1.4-1.8-1-.7.1-.7.1-.7 1.2.1 1.8 1.2 1.8 1.2 1 1.8 2.8 1.3 3.5 1 .1-.8.4-1.3.7-1.6-2.7-.3-5.5-1.3-5.5-5.9 0-1.3.5-2.4 1.2-3.2-.1-.3-.5-1.5.1-3.2 0 0 1-.3 3.3 1.2a11.5 11.5 0 0 1 6 0C17.4 4.7 18.4 5 18.4 5c.6 1.7.2 2.9.1 3.2.8.8 1.2 1.9 1.2 3.2 0 4.6-2.8 5.6-5.5 5.9.4.4.8 1.1.8 2.2v3.3c0 .3.2.7.8.6A12 12 0 0 0 12 .3z"/>
                </svg>
            </a>
        </div>
    </header>

    <main>
        <?= $content ?? '' ?>
    </main>

    <footer class="foot">
        <span>Шифрование в браузере</span>
        <span><a href="https://github.com/Kenny1911/tiho" target="_blank" rel="noopener noreferrer">Исходный код на GitHub ↗</a></span>
    </footer>
</div>

<script src="/assets/app.js" defer></script>

</body>

