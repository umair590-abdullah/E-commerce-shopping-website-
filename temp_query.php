<?php
require 'D:\xampp\htdocs\umair\sigmabuys\config.php';
try {
    $stmt = $conn->query("SELECT UserID, FullName, Email, IsAdmin FROM Users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($users);
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
