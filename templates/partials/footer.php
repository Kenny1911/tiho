<?php

declare(strict_types=1);

/**
 * @var list<string> $footItems
 */
?>

<div class="foot">
    <?php foreach ($footItems as $footItem): ?>
        <span><?= htmlspecialchars($footItem, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
    <?php endforeach; ?>
</div>
