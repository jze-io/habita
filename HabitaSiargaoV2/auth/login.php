<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') {
        $errors[] = 'Email and password are required.';
    } else {
        $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($pass, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['name']    = $user['name'];

            if ($user['role'] === 'admin') {
                header('Location: ../dashboards/admin_dashboard.php');
            } elseif ($user['role'] === 'owner') {
                header('Location: ../dashboards/owner_dashboard.php');
            } else {
                header('Location: ../dashboards/tourist_dashboard.php');
            }
            exit;
        } else {
            $errors[] = 'Invalid credentials.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login | HabitaSiargao</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="auth-page">
    <div class="auth-card">
        <h1>Welcome Back</h1>

        <?php if (isset($_GET['registered'])): ?>
            <div class="alert alert-success">Registration successful. Please login.</div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e) echo '<p>'.htmlspecialchars($e).'</p>'; ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <label>Email
                <input type="email" name="email" required>
            </label>
            <label>Password
                <div style="display:flex; gap:0.5rem; align-items:center;">
                    <input type="password" name="password" id="loginPassword" required style="flex:1;">
                    <button type="button" class="btn-small" id="toggleLoginPassword">Show</button>
                </div>
            </label>
            <button type="submit" class="btn-primary">Login</button>
        </form>
        <p class="auth-link">
            New here? <a href="signup.php">Create an account</a>
        </p>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var pwd = document.getElementById('loginPassword');
        var toggle = document.getElementById('toggleLoginPassword');
        if (pwd && toggle) {
            toggle.addEventListener('click', function () {
                if (pwd.type === 'password') {
                    pwd.type = 'text';
                    toggle.textContent = 'Hide';
                } else {
                    pwd.type = 'password';
                    toggle.textContent = 'Show';
                }
            });
        }
    });
    </script>
</body>
</html>
