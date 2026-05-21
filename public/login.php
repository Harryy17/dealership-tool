<?php
session_start();
require_once '../src/config.php';
require_once '../src/db.php';
require_once '../src/auth.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    if (login($u, $p)) {
        header('Location: index.php');
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login – Dealership Creative Studio</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
<div class="login-page">
    <div class="login-box">
        <div class="login-logo">◈ Creative Studio</div>
        <p class="login-sub">Dealership Creative Automation</p>

        <?php if ($error): ?>
        <div class="login-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="login-field">
                <input class="login-input" type="text" name="username" placeholder="Username" required autofocus>
            </div>
            <div class="login-field">
                <input class="login-input" type="password" name="password" placeholder="Password" required>
            </div>
            <button class="login-btn" type="submit">Sign In →</button>
        </form>
    </div>
</div>
</body>
</html>
