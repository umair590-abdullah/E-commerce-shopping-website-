
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';
require_once __DIR__ . '/../messaging_schema.php';

require_admin();
ensure_messaging_schema($conn);

$threads = $conn->query("
    SELECT
        t.ThreadID,
        t.UserID,
        t.Status,
        t.UpdatedAt,
        u.FullName,
        u.Email,
        (
            SELECT MessageText
            FROM DirectMessages m
            WHERE m.ThreadID=t.ThreadID
            ORDER BY m.MessageID DESC
            LIMIT 1
        ) LastMessage
    FROM MessageThreads t
    JOIN Users u ON u.UserID=t.UserID
    ORDER BY t.UpdatedAt DESC
")->fetchAll(PDO::FETCH_ASSOC);

$selected = (int)($_GET['customer'] ?? ($threads[0]['UserID'] ?? 0));
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Customer Messages | SigmaBuys Admin</title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body{background:#f3f6f3}
.layout{display:grid;grid-template-columns:290px 1fr;gap:20px;max-width:1200px;margin:35px auto;padding:0 18px}
.threads,.chat{background:#fff;border:1px solid #e0e7e1;border-radius:15px;overflow:hidden}
.threads h2,.chat h2{padding:18px;margin:0;background:#173d2c;color:white;font-size:18px}
.thread{display:block;padding:15px;border-bottom:1px solid #edf0ed;text-decoration:none;color:#23382b}
.thread.active{background:#eaf5ed}
.thread small{display:block;color:#758078}
.chat-list{height:430px;overflow:auto;padding:20px;background:#f7f9f7;display:flex;flex-direction:column;gap:12px}
.bubble{max-width:78%;padding:12px 15px;border-radius:14px;background:#fff;align-self:flex-start;white-space:pre-wrap;overflow-wrap:anywhere}
.bubble.admin{align-self:flex-end;background:#dff3e5}
.bubble small{display:block;color:#66766c;font-size:11px;margin-top:5px}
.compose{display:flex;gap:10px;padding:16px}
.compose textarea{flex:1;min-height:55px;border:1px solid #d5ded7;border-radius:10px;padding:12px;font:inherit}
.compose button{background:#173d2c;color:#fff;border:0;border-radius:10px;padding:0 20px}
.empty{padding:40px;text-align:center;color:#718076}
@media(max-width:760px){
    .layout{grid-template-columns:1fr}
    .threads{max-height:270px;overflow:auto}
}
</style>
</head>
<body>
<main class="layout">
    <div style="grid-column:1/-1">
        <a href="orders.php">← Return to admin panel</a>
    </div>

    <aside class="threads">
        <h2>Customer inbox</h2>

        <?php foreach ($threads as $t): ?>
            <a class="thread <?= $selected === (int)$t['UserID'] ? 'active' : '' ?>"
               href="?customer=<?= (int)$t['UserID'] ?>">
                <strong><?= htmlspecialchars($t['FullName']) ?></strong>
                <small><?= htmlspecialchars($t['Email']) ?></small>
                <small><?= htmlspecialchars(substr((string)$t['LastMessage'], 0, 70)) ?></small>
            </a>
        <?php endforeach; ?>

        <?php if (!$threads): ?>
            <p class="empty">No customer conversations yet.</p>
        <?php endif; ?>
    </aside>

    <section class="chat">
        <h2>Conversation</h2>

        <?php if ($selected): ?>
            <div id="messages" class="chat-list" aria-live="polite"></div>

            <form id="compose" class="compose">
                <textarea name="message" maxlength="2000" required
                    placeholder="Reply to this customer"></textarea>
                <button type="submit">Send reply</button>
            </form>
        <?php else: ?>
            <p class="empty">Select a customer conversation to reply.</p>
        <?php endif; ?>
    </section>
</main>

<?php if ($selected): ?>
<script>
const csrf = <?= json_encode(csrf_token()) ?>;
const customer = <?= $selected ?>;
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
                customer_id: customer,
                csrf_token: csrf
            })
        });

        const d = await r.json();

        if (d.success) {
            const near = box.scrollTop + box.clientHeight >= box.scrollHeight - 30;

            box.innerHTML = d.messages.map(m =>
                `<div class="bubble ${m.SenderRole}">
                    ${esc(m.MessageText)}
                    <small>${m.SenderRole === 'admin' ? 'You' : 'Customer'} · ${esc(m.SentAt)}</small>
                </div>`
            ).join('');

            if (near) {
                box.scrollTop = box.scrollHeight;
            }
        }
    } catch (e) {}
}

form.addEventListener('submit', async e => {
    e.preventDefault();

    const b = form.querySelector('button');
    b.disabled = true;

    try {
        const r = await fetch('message_action.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams({
                action: 'send',
                customer_id: customer,
                message: form.message.value.trim(),
                csrf_token: csrf
            })
        });

        const d = await r.json();

        if (!d.success) {
            alert(d.error || 'Reply failed');
        } else {
            form.reset();
            await load();
        }
    } catch (e) {
        alert('Network error');
    } finally {
        b.disabled = false;
    }
});

load();
setInterval(load, 12000);
</script>
<?php endif; ?>
</body>
</html>
