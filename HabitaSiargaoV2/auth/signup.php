<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';

$errors = [];

// Check if there is already at least one admin user
$adminExists = false;
try {
    $adminCheck = $pdo->query("SELECT COUNT(*) AS c FROM users WHERE role = 'admin'");
    $row = $adminCheck->fetch();
    $adminExists = ($row && (int)$row['c'] > 0);
} catch (Exception $e) {
    // If table not yet exists during first setup, just treat as no admin
    $adminExists = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $role  = $_POST['role'] ?? 'tourist';
    $isAdult = isset($_POST['is_adult']);

    if ($name === '' || $email === '' || $pass === '') {
        $errors[] = 'All fields are required.';
    }

    if (!$isAdult) {
        $errors[] = 'You must be at least 18 years old to create an account.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    }

    // Allowed roles depend on whether an admin already exists
    $allowedRoles = $adminExists ? ['owner','tourist'] : ['admin','owner','tourist'];

    if (!in_array($role, $allowedRoles, true)) {
        $role = 'tourist';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email already registered.';
        } else {
            $hashed = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$name, $email, $hashed, $role]);
            header('Location: login.php?registered=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up | HabitaSiargao</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="auth-page">
    <div class="auth-card">
        <h1>Create Account</h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e) echo '<p>'.htmlspecialchars($e).'</p>'; ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <label>Name
                <input type="text" name="name" required>
            </label>
            <label>Email
                <input type="email" name="email" required>
            </label>
            <label>Password
                <div style="display:flex; gap:0.5rem; align-items:center;">
                    <input type="password" name="password" id="signupPassword" required style="flex:1;">
                    <button type="button" class="btn-small" id="toggleSignupPassword">Show</button>
                </div>
            </label>
            <label>
                <input type="checkbox" name="is_adult" required>
                I confirm that I am at least 18 years old.
            </label>
            <label>Role
                <select name="role">
                    <?php if (!$adminExists): ?>
                        <option value="admin">Admin (first setup)</option>
                    <?php endif; ?>
                    <option value="tourist">Tourist</option>
                    <option value="owner">Owner</option>
                </select>
            </label>
            <button type="submit" class="btn-primary">Sign Up</button>
        </form>
        <p class="auth-link">
            Already have an account? <a href="login.php">Login</a>
        </p>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var pwd = document.getElementById('signupPassword');
        var toggle = document.getElementById('toggleSignupPassword');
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
