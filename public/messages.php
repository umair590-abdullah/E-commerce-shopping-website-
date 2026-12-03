
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';
require_once __DIR__ . '/../messaging_schema.php';

require_customer();
ensure_messaging_schema($conn);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Messages | SigmaBuys</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<style>
.msg-wrap{max-width:900px;margin:40px auto;padding:0 18px}
.msg-card{background:#fff;border:1px solid #e1e8e2;border-radius:18px;overflow:hidden;box-shadow:0 12px 32px #14251a10}
.msg-head{padding:22px 25px;background:#173d2c;color:white}
.msg-head p{opacity:.8;margin:5px 0}
.msg-list{height:430px;overflow:auto;padding:22px;background:#f6f8f6;display:flex;flex-direction:column;gap:12px}
.bubble{max-width:78%;padding:12px 15px;border-radius:14px;background:#fff;align-self:flex-start;box-shadow:0 2px 8px #00000008;white-space:pre-wrap;overflow-wrap:anywhere}
.bubble.customer{align-self:flex-end;background:#dff3e5}
.bubble small{display:block;color:#66766c;font-size:11px;margin-top:5px}
.msg-compose{display:flex;gap:10px;padding:16px}
.msg-compose textarea{flex:1;resize:vertical;min-height:52px;border:1px solid #d5ded7;border-radius:10px;padding:12px;font:inherit}
.msg-compose button{background:#173d2c;color:#fff;border:0;border-radius:10px;padding:0 20px;font-weight:600}
.msg-note{font-size:12px;color:#64736a;margin:0 18px 16px}
</style>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/hci-enhancements.css">
</head>
<body>
<main class="msg-wrap">
    <p><a href="shop.php">← Back to store</a></p>

    <section class="msg-card">
        <header class="msg-head">
            <h1><i class="fa-regular fa-comments"></i> Message SigmaBuys Support</h1>
            <p>Send a private message to the admin team. Replies appear in this conversation.</p>
        </header>

        <div id="messages" class="msg-list" aria-live="polite"></div>

        <form id="compose" class="msg-compose">
            <textarea name="message" maxlength="2000" required
                placeholder="Write your message (up to 2,000 characters)"
                aria-label="Your message"></textarea>
            <button type="submit">Send</button>
        </form>

        <p class="msg-note">
            This is secure in-app messaging, not carrier SMS.
            Do not share card details or passwords.
        </p>
    </section>
</main>

<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const box = document.getElementById('messages');
const form = document.getElementById('compose');

function esc(s) {
    return String(s).replace(/[&<>"']/g, c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[c]));
}

async function load() {
    try {
        const r = await fetch('message_action.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams({
                action: 'list',
                csrf_token: csrf
            })
        });

        const d = await r.json();

        if (d.success) {
            const old = box.scrollTop + box.clientHeight >= box.scrollHeight - 30;

            box.innerHTML = d.messages.map(m =>
                `<div class="bubble ${m.SenderRole}">
                    ${esc(m.MessageText)}
                    <small>${m.SenderRole === 'admin' ? 'SigmaBuys Support' : 'You'} · ${esc(m.SentAt)}</small>
                </div>`
            ).join('') || '<p>No messages yet. Send us a message to start.</p>';

            if (old) {
                box.scrollTop = box.scrollHeight;
            }
        }
    } catch (e) {}
}

form.addEventListener('submit', async e => {
    e.preventDefault();

    const btn = form.querySelector('button');
    const msg = form.message.value.trim();

    if (!msg) return;

    btn.disabled = true;

    try {
        const r = await fetch('message_action.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams({
                action: 'send',
                message: msg,
                csrf_token: csrf
            })
        });

        const d = await r.json();

        if (!d.success) {
            alert(d.error || 'Message failed');
        } else {
            form.reset();
            await load();
        }
    } catch (e) {
        alert('Network error. Please try again.');
    } finally {
        btn.disabled = false;
    }
});

load();
setInterval(load, 12000);
</script>
</body>
</html>
