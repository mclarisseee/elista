<?php
session_start();
require_once __DIR__ . '/db.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $newpass = $_POST['new_password'] ?? '';
    $confirmpass = $_POST['confirm_password'] ?? '';

    $user = find_user(trim($email));
    if (!$user) {
        $error = "Email not found!";
    } elseif ($newpass !== $confirmpass) {
        $error = "Passwords do not match!";
    } elseif (strlen($newpass) < 8) {
        $error = "Password must be at least 8 characters!";
    } else {
        $success = record_update('users', (int)$user['id'], ['password_hash'=>password_hash($newpass, PASSWORD_DEFAULT)]) ? "Password Changed!" : "Unable to save password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>E-LisTa Forgot Password</title>
    <link rel="icon" type="image/png" href="elista-logo.png">
    <link rel="stylesheet" href="login-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
</head>

<body>

    <div class="login-container">
        <a href="login.php" class="back-top-left">&larr; Back</a>
        <img src="forgot-pass-icon.png" alt="icon" class="icon">
        <h2>Reset Password</h2>
        <p>Please enter your email and a new password.</p>

        <div class="message-area">
            <?php 
                if ($error) echo '<div class="error">'. htmlspecialchars($error) .'</div>';
                if ($success) echo '<div class="success">'. htmlspecialchars($success) .'</div>';
            ?>
        </div>

        <form method="post">

            <div class="input-group">
                <label for="username">Email Address</label>
                <input type="text" id="username" name="email" required>
            </div>

            <div class="input-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" required>
            </div>

            <div class="input-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>

            <?php if (!$success): ?>
                <input type="submit" value="Reset Password">
            <?php else: ?>
                <a href="login.php">
                    <button type="button" class="back-btn">Back to Log In</button>
                </a>
            <?php endif; ?>

        </form>

    </div>

</body>
</html>
