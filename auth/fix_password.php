
<?php
require_once __DIR__ . '/../config.php';

$email = 'umairabdullah590@gmail.com';

// Your new password
$newPassword = 'UmairNew12345';

$hash = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    'UPDATE Users SET PasswordHash = :hash WHERE Email = :email'
);

$stmt->execute([
    ':hash' => $hash,
    ':email' => $email
]);

if ($stmt->rowCount() > 0) {
    echo "Password updated successfully!";
} else {
    echo "No account updated. Check the email or existing password.";
}
?>
