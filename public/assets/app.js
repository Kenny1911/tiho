(() => {
    const showView = (id) => {
        document.querySelectorAll('.view').forEach((view) => {
            view.classList.toggle('active', view.id === id);
        });
    };

    const secretInput = document.getElementById('secret');
    const counter = document.getElementById('count');

    if (secretInput && counter) {
        const updateCounter = () => {
            counter.textContent = `${secretInput.value.length.toLocaleString('ru-RU')} / 10 000`;
        };

        secretInput.addEventListener('input', updateCounter);
        updateCounter();
    }

    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const target = document.querySelector(button.dataset.copy);

            if (!target) {
                return;
            }

            const text = 'value' in target ? target.value : target.textContent;
            const originalLabel = button.textContent;

            try {
                await navigator.clipboard.writeText(text);
                button.textContent = 'Скопировано ✓';
            } catch {
                if (typeof target.select === 'function') {
                    target.select();
                } else {
                    const range = document.createRange();
                    range.selectNodeContents(target);
                    const selection = window.getSelection();
                    selection.removeAllRanges();
                    selection.addRange(range);
                }

                button.textContent = 'Выделите и скопируйте';
            }

            setTimeout(() => {
                button.textContent = originalLabel;
            }, 1800);
        });
    });

    const form = document.getElementById('secret-form');

    if (!form) {
        return;
    }

    const errorBox = document.getElementById('error');
    const submitButton = document.getElementById('createBtn');
    const shareLink = document.getElementById('shareLink');
    const resultExpiry = document.getElementById('resultExpiry');
    const resultOnce = document.getElementById('resultOnce');
    const expiry = document.getElementById('expiry');
    const once = document.getElementById('once');

    const showError = (message) => {
        errorBox.textContent = message;
        errorBox.hidden = false;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        errorBox.hidden = true;
        secretInput.classList.remove('invalid');

        if (!secretInput.value.trim()) {
            secretInput.classList.add('invalid');
            secretInput.focus();

            return;
        }

        submitButton.disabled = true;

        try {
            const response = await fetch('/api/secrets', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({secret: secretInput.value}),
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                showError(data.error ?? 'Не удалось создать секрет. Попробуйте ещё раз.');

                return;
            }

            shareLink.value = `${window.location.origin}/secret/${data.secretId}`;
            resultExpiry.textContent = expiry.value;
            resultOnce.textContent = once.checked ? 'Одноразовый доступ' : 'Многоразовый доступ';

            showView('result');
        } catch {
            showError('Не удалось связаться с сервером. Проверьте подключение и попробуйте снова.');
        } finally {
            submitButton.disabled = false;
        }
    });

    document.getElementById('newBtn')?.addEventListener('click', () => {
        secretInput.value = '';
        secretInput.dispatchEvent(new Event('input'));
        secretInput.classList.remove('invalid');
        errorBox.hidden = true;
        showView('create');
        secretInput.focus();
    });
})();
