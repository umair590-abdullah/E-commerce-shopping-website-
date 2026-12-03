
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

require_admin();

$statusFilter = $_GET['status'] ?? 'All';
$allowedStatuses = ['open', 'answered', 'closed'];

$sql = 'SELECT * FROM SupportTickets WHERE 1=1';
$params = [];

if (in_array($statusFilter, $allowedStatuses, true)) {
    $sql .= ' AND Status = :status';
    $params[':status'] = $statusFilter;
}

$sql .= ' ORDER BY CreatedAt DESC';

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

$countsStmt = $conn->query(
    'SELECT Status, COUNT(*) AS Cnt FROM SupportTickets GROUP BY Status'
);

$statusCounts = array_fill_keys($allowedStatuses, 0);

foreach ($countsStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (isset($statusCounts[$row['Status']])) {
        $statusCounts[$row['Status']] = (int)$row['Cnt'];
    }
}

$totalTickets = array_sum($statusCounts);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Support Tickets | SigmaBuys Admin</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
      rel="stylesheet">

<link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">

<style>
* {
    box-sizing: border-box;
}

body {
    background: #f4f6f4;
}

.admin-shell {
    display: flex;
    min-height: 100vh;
}

.admin-sidebar {
    width: 230px;
    flex-shrink: 0;
    background: var(--ink);
    color: #fff;
    padding: 26px 20px;
}

.admin-logo {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 19px;
    font-weight: 700;
    margin-bottom: 6px;
}

.admin-logo i {
    color: #6FE0A6;
}

.admin-badge {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: rgba(255,255,255,0.5);
    margin-bottom: 30px;
}

.admin-nav {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.admin-nav a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 11px 14px;
    border-radius: 8px;
    color: rgba(255,255,255,0.75);
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
}

.admin-nav a.active,
.admin-nav a:hover {
    background: rgba(255,255,255,0.08);
    color: #fff;
}

.admin-sidebar-foot {
    margin-top: 40px;
    padding-top: 20px;
    border-top: 1px solid rgba(255,255,255,0.1);
}

.admin-sidebar-foot a {
    color: rgba(255,255,255,0.6);
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.admin-main {
    flex: 1;
    padding: 30px 40px;
    max-width: 1000px;
}

.admin-topbar h1 {
    font-size: 24px;
    color: var(--ink);
    font-weight: 700;
}

.status-chips {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin: 20px 0;
}

.status-chip {
    background: #fff;
    border: 1.5px solid #e2e6e3;
    border-radius: 12px;
    padding: 12px 18px;
    min-width: 100px;
    text-decoration: none;
}

.status-chip.active {
    border-color: var(--forest);
    background: #f4faf6;
}

.status-chip .chip-count {
    font-size: 20px;
    font-weight: 700;
    color: var(--ink);
    display: block;
}

.status-chip .chip-label {
    font-size: 12px;
    color: var(--ink-soft);
    text-transform: uppercase;
}

.ticket-card {
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 6px 16px rgba(0,0,0,0.05);
    padding: 22px;
    margin-bottom: 16px;
}

.ticket-top {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    border-bottom: 1px solid #eee;
    padding-bottom: 12px;
    margin-bottom: 12px;
}

.ticket-subject {
    font-weight: 700;
    color: var(--ink);
}

.ticket-meta {
    font-size: 12.5px;
    color: var(--ink-soft);
    margin-top: 3px;
}

.ticket-message {
    font-size: 14px;
    color: var(--ink);
    background: #f7f9f7;
    border-radius: 10px;
    padding: 14px 16px;
    margin-bottom: 14px;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.ticket-reply-existing {
    font-size: 13.5px;
    color: var(--forest-deep);
    background: #eaf7ee;
    border-radius: 10px;
    padding: 12px 14px;
    margin-bottom: 14px;
    white-space: pre-wrap;
}

.status-badge {
    display: inline-block;
    padding: 5px 13px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}

.status-open {
    background: #fff4e0;
    color: #b06a00;
}

.status-answered {
    background: #eaf7ee;
    color: #1e7a37;
}

.status-closed {
    background: #eef2ee;
    color: #455249;
}

.reply-form textarea {
    width: 100%;
    min-height: 80px;
    padding: 10px 12px;
    border: 1.5px solid #e2e6e3;
    border-radius: 8px;
    font-family: inherit;
    font-size: 13.5px;
    margin-bottom: 8px;
}

.reply-form-row {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}

.reply-form select {
    padding: 9px 12px;
    border-radius: 8px;
    border: 1.5px solid #e2e6e3;
    font-family: inherit;
}

.reply-form button {
    padding: 9px 16px;
    border-radius: 8px;
    border: none;
    background: var(--ink);
    color: #fff;
    font-weight: 600;
    cursor: pointer;
}

.reply-form button:disabled {
    opacity: .6;
    cursor: not-allowed;
}

.admin-empty {
    text-align: center;
    padding: 60px 20px;
    background: #fff;
    border-radius: 14px;
    color: var(--ink-soft);
}

@media(max-width: 800px) {
    .admin-shell {
        flex-direction: column;
    }

    .admin-sidebar {
        width: 100%;
    }

    .admin-nav {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .admin-main {
        padding: 25px 18px;
    }
}
</style>
</head>

<body>

<div class="admin-shell">

    <aside class="admin-sidebar">

        <div class="admin-logo">
            <i class="fa-solid fa-screwdriver-wrench"></i>
            SigmaBuys
        </div>

        <div class="admin-badge">Admin Panel</div>

        <ul class="admin-nav">

            <li>
                <a href="orders.php">
                    <i class="fa-solid fa-receipt"></i>
                    <span>Orders</span>
                </a>
            </li>

            <li>
                <a href="shipping.php">
                    <i class="fa-solid fa-truck"></i>
                    <span>Shipping</span>
                </a>
            </li>

            <li>
                <a href="payments.php">
                    <i class="fa-solid fa-credit-card"></i>
                    <span>Payments</span>
                </a>
            </li>

            <li>
                <a href="messages.php">
                    <i class="fa-regular fa-comments"></i>
                    <span>Customer Messages</span>
                </a>
            </li>

            <li>
                <a href="tickets.php" class="active">
                    <i class="fa-solid fa-headset"></i>
                    <span>Support Tickets</span>
                </a>
            </li>

            <li>
                <a href="<?= BASE_URL ?>/public/shop.php">
                    <i class="fa-solid fa-store"></i>
                    <span>View Store</span>
                </a>
            </li>

        </ul>

        <div class="admin-sidebar-foot">
            <a href="<?= BASE_URL ?>/auth/logout.php?csrf=<?= urlencode(csrf_token()) ?>">
                <i class="fa-solid fa-right-from-bracket"></i>
                Logout
            </a>
        </div>

    </aside>

    <main class="admin-main">

        <div class="admin-topbar">
            <h1>Support Tickets</h1>

            <p style="color:var(--ink-soft);font-size:13.5px;">
                Reply to customer questions submitted through the support form.
            </p>
        </div>

        <div class="status-chips">

            <a href="tickets.php"
               class="status-chip <?= $statusFilter === 'All' ? 'active' : '' ?>">

                <span class="chip-count">
                    <?= $totalTickets ?>
                </span>

                <span class="chip-label">All</span>

            </a>

            <?php foreach ($allowedStatuses as $s): ?>

                <a href="tickets.php?status=<?= urlencode($s) ?>"
                   class="status-chip <?= $statusFilter === $s ? 'active' : '' ?>">

                    <span class="chip-count">
                        <?= $statusCounts[$s] ?>
                    </span>

                    <span class="chip-label">
                        <?= htmlspecialchars(ucfirst($s)) ?>
                    </span>

                </a>

            <?php endforeach; ?>

        </div>

        <?php if (empty($tickets)): ?>

            <div class="admin-empty">

                <i class="fa-solid fa-headset"
                   style="font-size:32px;margin-bottom:12px;display:block;">
                </i>

                <p>No tickets match this view.</p>

            </div>

        <?php else: ?>

            <?php foreach ($tickets as $t): ?>

                <div class="ticket-card"
                     data-ticket-id="<?= (int)$t['TicketID'] ?>">

                    <div class="ticket-top">

                        <div>

                            <div class="ticket-subject">
                                <?= htmlspecialchars($t['Subject']) ?>
                            </div>

                            <div class="ticket-meta">

                                <?= htmlspecialchars($t['Name']) ?>
                                —
                                <?= htmlspecialchars($t['Email']) ?>

                                ·

                                <?= htmlspecialchars($t['Category']) ?>

                                ·

                                <?= htmlspecialchars(
                                    (new DateTime($t['CreatedAt']))->format('M j, Y g:ia')
                                ) ?>

                            </div>

                        </div>

                        <span
                            class="status-badge status-<?= htmlspecialchars($t['Status']) ?>"
                            data-role="status-badge">

                            <?= htmlspecialchars(ucfirst($t['Status'])) ?>

                        </span>

                    </div>

                    <div class="ticket-message">
                        <?= htmlspecialchars($t['Message']) ?>
                    </div>

                    <?php if (!empty($t['AdminReply'])): ?>

                        <div class="ticket-reply-existing"
                             data-role="existing-reply">

                            <strong>Your reply:</strong>

                            <?= htmlspecialchars($t['AdminReply']) ?>

                        </div>

                    <?php endif; ?>

                    <div class="reply-form">

                        <textarea
                            placeholder="Write a reply…"
                            data-role="reply-text"
                            maxlength="5000"
                        ><?= htmlspecialchars($t['AdminReply'] ?? '') ?></textarea>

                        <div class="reply-form-row">

                            <select data-role="status-select">

                                <?php foreach ($allowedStatuses as $s): ?>

                                    <option
                                        value="<?= $s ?>"
                                        <?= $t['Status'] === $s ? 'selected' : '' ?>>

                                        <?= ucfirst($s) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <button type="button" data-role="save-btn">
                                <i class="fa-solid fa-paper-plane"></i>
                                Save
                            </button>

                            <span
                                data-role="save-note"
                                style="font-size:12.5px;color:var(--forest);display:none;">

                                <i class="fa-solid fa-circle-check"></i>
                                Saved

                            </span>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </main>

</div>

<script>
const csrfToken = <?= json_encode(csrf_token()) ?>;

document.querySelectorAll('.ticket-card').forEach(card => {

    const ticketId = card.dataset.ticketId;

    const btn = card.querySelector('[data-role="save-btn"]');

    const note = card.querySelector('[data-role="save-note"]');

    const badge = card.querySelector('[data-role="status-badge"]');

    btn.addEventListener('click', async () => {

        const reply =
            card.querySelector('[data-role="reply-text"]').value.trim();

        const status =
            card.querySelector('[data-role="status-select"]').value;

        btn.disabled = true;

        try {

            const response = await fetch(
                '<?= BASE_URL ?>/public/ticketreply.php',
                {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-Token': csrfToken
                    },

                    body: new URLSearchParams({
                        ticket_id: ticketId,
                        reply: reply,
                        status: status
                    })
                }
            );

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.error || 'Could not save ticket.');
            }

            badge.textContent = data.status_label;

            badge.className =
                'status-badge status-' + data.status;

            note.style.display = 'inline';

            setTimeout(() => {
                note.style.display = 'none';
            }, 2000);

        } catch (error) {

            alert(error.message || 'Network error. Please try again.');

        } finally {

            btn.disabled = false;

        }

    });

});
</script>

</body>
</html>
