<?php
session_start();
require_once __DIR__ . '/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $error = "All fields are required!";
    } 
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    }
    elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters!";
    } elseif (find_user($email)) {
        $error = "Email or username already exists!";
    } else {
        $username = trim($email);
        record_insert('users', ['name'=>trim($name), 'username'=>$username, 'email'=>trim($email), 'password_hash'=>password_hash($password, PASSWORD_DEFAULT)]);
        $success = "Account created successfully!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Account</title>
    <link rel="icon" type="image/png" href="elista-logo.png">
    <link rel="stylesheet" href="login-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
</head>

<body>

    <div class="login-container">
        <a href="login.php" class="back-top-left">&larr; Back</a>
        <img src="signup-icon.png" alt="icon" class="icon">
        <h2>Create an Account</h2>
        <p>Please fill out the form below to sign up.</p>

        <!-- 🔥 message area (same as login + forgot pass) -->
        <div class="message-area">
            <?php 
                if ($error) echo '<div class="error">'. htmlspecialchars($error) .'</div>';
                if ($success) echo '<div class="success">'. htmlspecialchars($success) .'</div>';
            ?>
        </div>

        <form method="post">

            <div class="input-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" required>
            </div>

            <div class="input-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="input-group">
                <label for="password">Create Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <?php if (!$success): ?>
                <input type="submit" value="Sign Up">
            <?php else: ?>
                <a href="login.php">
                    <button type="button" class="back-btn">Back to Log In</button>
                </a>
            <?php endif; ?>

        </form>

    </div>

</body>
</html>
