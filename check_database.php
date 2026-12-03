<?php
require_once __DIR__ . '/config.php';
header('Content-Type: text/plain; charset=utf-8');
echo "Connected database: " . ($conn->query('SELECT DATABASE()')->fetchColumn() ?: 'NONE') . PHP_EOL;
foreach (['Users', 'Orders', 'OrderItems', 'PaymentMethods', 'ShippingMethods'] as $table) {
    echo PHP_EOL . "== {$table} ==" . PHP_EOL;
    try {
        foreach ($conn->query("SHOW COLUMNS FROM `$table`") as $column) {
            echo $column['Field'] . " (" . $column['Type'] . ")" . PHP_EOL;
        }
    } catch (PDOException $e) {
        echo "ERROR: " . $e->getMessage() . PHP_EOL;
    }
}
