<?php

declare(strict_types=1);

/**
 * @var string $secret
 */
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Secret</title>
</head>
<body>
    <h1>Secret</h1>

    <pre><?= htmlspecialchars($secret, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></pre>

    <p><a href="/">Create another secret</a></p>
</body>
</html>