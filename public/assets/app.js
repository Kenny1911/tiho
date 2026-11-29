const AES_256_GCM_ALGO = 'aes-256-gcm';
const DEFAULT_ALGO = AES_256_GCM_ALGO

/**
 * @type {{[string]: {name: string, length: number, ivLength: number, tagLength: number}}}
 */
const ALGOS = {
    [AES_256_GCM_ALGO]: {
        name: 'AES-GCM',
        length: 256,
        ivLength: 12,
        tagLength: 128,
    }
};

/**
 * Parse hash with algo and secret key
 *
 * Format: #aes-256-gcm:SECRET_KEY
 *
 * @param {string} hash
 *
 * @returns {{algo: string, key: string}|false}
 */
function parseKeyHash(hash) {
    const match = hash.match(/^#?([^:]+):([^:]+)$/);

    if (!match) {
        return false;
    }

    return {
        algo: match[1],
        key: match[2]
    };
}

/**
 * Crete hash with algo and secret key
 *
 * Format: #aes-256-gcm:SECRET_KEY
 *
 * @param {string} algo
 * @param {string} key
 *
 * @return {string}
 */
function createKeyHash(algo, key) {
    return `#${algo}:${key}`;
}


/**
 * 2. Check supported algo
 *
 * @returns {Promise<boolean>}
 */
async function isAlgoSupported(algo) {
    if (!window.crypto || !window.crypto.subtle) {
        return false;
    }

    const algoConfig = ALGOS[algo];

    if (!algoConfig) {
        return false;
    }

    try {
        const key = await crypto.subtle.generateKey(
            algoConfig,
            false,
            ['encrypt', 'decrypt']
        );

        const iv = crypto.getRandomValues(new Uint8Array(algoConfig.ivLength));

        const encrypted = await crypto.subtle.encrypt(
            { name: algoConfig.name, iv: iv },
            key,
            new Uint8Array([1])
        );

        return encrypted.byteLength > 0;
    } catch (error) {
        return false;
    }
}


/**
 * 3. Encrypt secret data
 *
 * @param {string} secret
 * @param {string} algo
 *
 * @returns {Promise<{ciphertext: string, key: string, iv: string}>}
 */
async function encrypt(secret, algo = DEFAULT_ALGO) {
    if (!await isAlgoSupported(algo)) {
        throw new Error('Unsupported encryption algorithm');
    }

    /**
     * @type {{name: string, length: number, ivLength: number}}
     */
    const algoConfig = ALGOS[algo];

    const cryptoKey = await crypto.subtle.generateKey(
        {
            name: algoConfig.name,
            length: algoConfig.length
        },
        true,
        ['encrypt', 'decrypt']
    );

    const iv = crypto.getRandomValues(new Uint8Array(12));

    const encrypted = await crypto.subtle.encrypt(
        {...algoConfig, iv},
        cryptoKey,
        new TextEncoder().encode(secret)
    );

    const rawKey = await crypto.subtle.exportKey('raw', cryptoKey);

    return {
        ciphertext: btoa(
            String.fromCharCode(...new Uint8Array(encrypted))
        ),
        key: btoa(
            String.fromCharCode(...new Uint8Array(rawKey))
        ),
        iv: btoa(
            String.fromCharCode(...iv)
        )
    };
}


/**
 * 4. Decrypt secret
 *
 * @param {string} ciphertext
 * @param {string} key
 * @param {string} iv
 * @param {string} algo
 *
 * @returns {Promise<string>}
 */
async function decrypt(ciphertext, algo, iv, key) {
    if (!await isAlgoSupported(algo)) {
        throw new Error('Unsupported encryption algorithm');
    }

    const algoConfig = ALGOS[algo];

    const cryptoKey = await crypto.subtle.importKey(
        'raw',
        Uint8Array.from(atob(key), c => c.charCodeAt(0)),
        { name: algoConfig.name },
        false,
        ['decrypt']
    );

    const decrypted = await crypto.subtle.decrypt(
        {
            name: algoConfig.name,
            iv: Uint8Array.from(atob(iv), c => c.charCodeAt(0)),
            tagLength: algoConfig.tagLength
        },
        cryptoKey,
        Uint8Array.from(atob(ciphertext), c => c.charCodeAt(0))
    );

    return new TextDecoder().decode(decrypted);
}

/**
 * @param {string} id
 */
function showView(id) {
    document.querySelectorAll('.view').forEach((view) => {
        view.classList.toggle('active', view.id === id);
    });
};


(() => {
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
})()
