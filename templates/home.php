<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Password Exchange</title>
</head>
<body>
<h1>Create a secret</h1>

<form id="secret-form">
    <label for="secret">Secret</label>
    <textarea id="secret" name="secret" required></textarea>
    <button type="submit">Create</button>
</form>

<p id="success"></p>
<p id="error" role="alert"></p>

<script>
    document.querySelector('#secret-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        document.querySelector('#success').textContent = '';
        document.querySelector('#error').textContent = '';

        const response = await fetch('/api/secrets', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({secret: document.querySelector('#secret').value}),
        });
        const data = await response.json();

        if (!response.ok) {
            document.querySelector('#error').textContent = data.error ?? 'Request failed.';

            return;
        }

        document.querySelector('#success').textContent = `${window.location.origin}/secret/${data.secretId}`;
    });
</script>
</body>
</html>