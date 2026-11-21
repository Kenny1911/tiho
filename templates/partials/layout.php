<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/assets/fonts.css">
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
        <div class="topnote"><i class="live"></i> Шифрование происходит в вашем браузере</div>
    </header>

    <main>
        <?= $content ?? '' ?>
    </main>
</div>

<script src="/assets/app.js" defer></script>

</body>

