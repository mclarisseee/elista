<?php
session_start();
require_once __DIR__ . '/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $user = find_user(trim($email));
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['loggedin'] = true;
        $_SESSION['email'] = $user['email'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['name'] = $user['name'];
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid email or password';
    }
}

echo '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>E-LisTa Login</title>
    <link rel="icon" type="image/png" href="elista-logo.png">
    <link rel="stylesheet" href="login-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
</head>
<body>

    <div class="login-container">
        <img src="elista-logo.png" alt="Logo" class="logo">
        <h2>Welcome to Admin Panel</h2>
        <p>Please enter your details to start your session.</p>

        <div class="message-area">';
            if (!empty($error)) {
                echo '<div class="error">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</div>';
            }
echo '
        </div>

        <form method="POST">
            <div class="input-group">
                <label for="email">Email Address</label>
                <input type="text" id="email" name="email" required>
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <input type="submit" value="Login">
        </form>

        <div class="extra-links">
            <a href="forgotpass.php" class="forgot">Forgot password?</a>
            <p class="signup-text">
                Don\'t have an account yet?
                <a href="signup.php" class="signup">Sign up here.</a>
            </p>
        </div>
    </div>

</body>
</html>';
?>
