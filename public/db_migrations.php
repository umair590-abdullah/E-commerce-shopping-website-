<?php
/**
 * db_migrations.php
 * ------------------------------------------------------------------
 * Run this file ONCE via the browser to create the SupportTickets table.
 * Delete or protect this file afterwards!
 *
 * URL: http://localhost/umair/sigmabuys/public/db_migrations.php
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../authhelper.php';

// Hard-block: this script may ONLY run when APP_ENV is explicitly 'development'.
// Being an admin is intentionally NOT a bypass here — if this file is ever left
// on a live/staging server, admin credentials being compromised or reused must
// not be enough to re-trigger schema migrations.
if (APP_ENV !== 'development') {
    http_response_code(403);
    die('Forbidden: migrations can only be run when APP_ENV is "development". Delete this file from any non-development server.');
}

// Hard lock: once these migrations have run successfully, block further execution
// even if this file is accidentally left on the server. Delete the lock file
// yourself if you intentionally need to re-run a migration.
$lockFile = __DIR__ . '/db_migrations.lock';
if (file_exists($lockFile)) {
    http_response_code(403);
    die(
        'Migrations have already been run (lock file present: ' . htmlspecialchars(basename($lockFile)) . '). '
        . 'Delete this script (recommended) or remove the lock file if you intentionally need to re-run it.'
    );
}

$results = [];

// ── SupportTickets table ────────────────────────────────────────────
$sql = "
CREATE TABLE IF NOT EXISTS SupportTickets (
    TicketID    INT AUTO_INCREMENT PRIMARY KEY,
    UserID      INT NULL,
    Name        VARCHAR(120) NOT NULL,
    Email       VARCHAR(200) NOT NULL,
    Subject     VARCHAR(300) NOT NULL,
    Category    VARCHAR(80)  NOT NULL DEFAULT 'General',
    Message     TEXT NOT NULL,
    Status      VARCHAR(20)  NOT NULL DEFAULT 'open',
    AdminReply  TEXT NULL,
    CreatedAt   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) CHARACTER SET utf8mb4
";
try {
    $conn->exec($sql);
    $results[] = ['table' => 'SupportTickets', 'status' => 'OK — created (or already existed)'];
} catch (PDOException $e) {
    $results[] = ['table' => 'SupportTickets', 'status' => 'ERROR: ' . $e->getMessage()];
}

// ── Add stripe_payment_id column to Orders if it doesn't exist ──────
$sqlStripe = "ALTER TABLE Orders ADD COLUMN IF NOT EXISTS StripePaymentID VARCHAR(200) NULL"; // MariaDB 10.0+ (XAMPP)
try {
    $conn->exec($sqlStripe);
    $results[] = ['table' => 'Orders.StripePaymentID', 'status' => 'OK — column added (or already existed)'];
} catch (PDOException $e) {
    $results[] = ['table' => 'Orders.StripePaymentID', 'status' => 'ERROR: ' . $e->getMessage()];
}

// Write the lock file so this script refuses to run again without manual intervention.
@file_put_contents($lockFile, 'Migrations completed at ' . date('Y-m-d H:i:s') . "\n");
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>DB Migrations | SigmaBuys</title>
<style>
body { font-family: sans-serif; max-width: 700px; margin: 60px auto; padding: 0 20px; }
h1   { color: #1f6f4a; }
table { width: 100%; border-collapse: collapse; margin-top: 20px; }
th,td { padding: 12px 16px; text-align: left; border-bottom: 1px solid #eee; }
th { background: #f7f4ee; font-weight: 600; }
.ok  { color: #1f6f4a; }
.err { color: #c0392b; }
.warn { background: #fff3cd; border: 1px solid #ffc107; padding: 14px 18px; border-radius: 8px; margin-top: 30px; }
</style>
</head>
<body>
<h1>SigmaBuys — DB Migration Results</h1>
<table>
<tr><th>Migration</th><th>Result</th></tr>
<?php foreach ($results as $r): ?>
<tr>
    <td><?= htmlspecialchars($r['table']) ?></td>
    <td class="<?= str_starts_with($r['status'], 'OK') ? 'ok' : 'err' ?>"><?= htmlspecialchars($r['status']) ?></td>
</tr>
<?php endforeach; ?>
</table>
<div class="warn">
    ⚠️ <strong>Important:</strong> Delete or rename this file after running it once! A lock file
    (<code>db_migrations.lock</code>) has now been created to block accidental re-runs, but deleting
    this script entirely is still the safest option.
</div>
</body>
</html>