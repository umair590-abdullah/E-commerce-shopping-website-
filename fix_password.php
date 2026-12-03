<?php
require_once __DIR__ . '/config.php';
$email = 'admin@sigmabuys.com';
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);
try {
    $stmt = $conn->prepare("UPDATE Users SET PasswordHash = :hash, IsAdmin = 1 WHERE Email = :email");
    $stmt->execute([
        ':hash' => $hash,
        ':email' => $email
    ]);
    
    if ($stmt->rowCount() > 0) {
        echo "<h1>Success!</h1><p>The password for <b>$email</b> has been properly hashed and updated to <b>$password</b>.</p><p><a href='/umair/sigmabuys/auth/login.php'>Click here to login</a></p>";
    } else {
        echo "<h1>Error</h1><p>Could not find the user <b>$email</b> in the database. Did you run the SQL script?</p>";
    }
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
}
