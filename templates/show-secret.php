<?php

declare(strict_types=1);

use Kenny1911\PasswordExchange\Secret\Secret;

/**
 * @var Secret $secret
 */

$title = 'Секрет — Тихо';
?>

<?php ob_start() ?>

<section class="view active" id="secret">
    <h1>Секрет перед вами.<br>Только для вас.</h1>
    <p class="intro">Никому не пересылайте эту страницу и не оставляйте её открытой на чужих устройствах.</p>

    <div class="panel">
        <div class="label">Содержимое секрета</div>
        <div class="resultcard">
            <div class="smallcap">SECRET · PRIVATE</div>
            <pre class="secrettext" id="secretText"></pre>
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

<section class="view" id="error">
    <div class="panel">
        <div class="label">Ошибка</div>
        <p class="alert" id="error-alert"></p>
    </div>
</section>

<script type="application/javascript">
    document.addEventListener("DOMContentLoaded", async () => {
        const secretId = '<?= htmlspecialchars((string) $secret->id, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>';

        /**
         * @return {Promise<{
         *     cipherText: string,
         *     algo: string,
         *     iv: string,
         *     oneTime: bool
         * }>}
         */
        const getSecret = async () => {
            const response = await fetch(`/api/secret/${secretId}`, { method: 'GET' });

            if (!response.ok) {
                throw new Error('Ошибка получения секрета.');
            }

            return response.json();
        }

        /**
         * @return {Promise<void>}
         */
        const deleteSecret = async () => {
            const response = await fetch(`/api/secret/${secretId}/delete`, { method: 'POST' });

            if (!response.ok) {
                throw new Error('Ошибка удаления секрета.');
            }
        }


        const secretTextEl = document.getElementById('secretText');
        const errorAlertEl = document.getElementById('error-alert');

        if (!window.location.hash) {
            errorAlertEl.textContent = 'Не указан ключ';
            showView('error');
            return
        }

        const parsedHash = parseKeyHash(window.location.hash)

        if (!parsedHash) {
            errorAlertEl.textContent = 'Не указан ключ';
            showView('error');
            return
        }

        if (!await isAlgoSupported(parsedHash.algo)) {
            errorAlertEl.textContent = `Алгоритм шифрования ${parsedHash.algo} не поддерживается вашим браузером`;
            showView('error');
            return
        }

        let secret;

        try {
            secret = await getSecret();
        } catch (e) {
            console.error(e);
            errorAlertEl.textContent = 'Не удалось получить секрет';
            showView('error')
            return;
        }

        let decryptedSecret;

        try {
            decryptedSecret = await decrypt(secret.cipherText, parsedHash.algo, secret.iv, parsedHash.key);
        } catch (e) {
            console.error(e)
            errorAlertEl.textContent = 'Не удалось расшифровать секрет';
            showView('error')
            return;
        }

        secretTextEl.textContent = decryptedSecret;
    });

</script>

<?php
$content = ob_get_clean();
require __DIR__.'/partials/layout.php';
?>
