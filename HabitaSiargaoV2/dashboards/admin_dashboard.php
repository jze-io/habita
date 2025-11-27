<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: tourist_dashboard.php');
    exit;
}

$totalUsersStmt = $pdo->query('SELECT COUNT(*) AS c FROM users');
$totalUsers = $totalUsersStmt->fetch()['c'] ?? 0;

$activeListingsStmt = $pdo->query("SELECT COUNT(*) AS c FROM properties WHERE status='approved'");
$activeListings = $activeListingsStmt->fetch()['c'] ?? 0;

$pendingStmt = $pdo->query("
    SELECT p.id, p.name, u.name AS owner_name
    FROM properties p
    JOIN users u ON p.owner_id = u.id
    WHERE p.status='pending'
");
$pendingProperties = $pendingStmt->fetchAll();

$usersStmt = $pdo->query('SELECT id, name, email, role FROM users ORDER BY created_at DESC');
$users = $usersStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | HabitaSiargao</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="dashboard admin-dashboard">
<header class="topbar">
    <h1>HabitaSiargao Admin</h1>
    <nav>
        <a href="../admin_owner_verification.php">Owner Verification</a>
        <span><?= htmlspecialchars($_SESSION['name']) ?></span>
        <a href="../logout.php">Logout</a>
    </nav>
</header>

<main class="dashboard-content">
    <section class="cards">
        <div class="card">
            <h2>Total Users</h2>
            <p><?= (int)$totalUsers ?></p>
        </div>
        <div class="card">
            <h2>Active Listings</h2>
            <p><?= (int)$activeListings ?></p>
        </div>
    </section>

    <section class="panel">
        <h2>Pending Property Approvals</h2>
        <table>
            <thead>
                <tr>
                    <th>Property</th>
                    <th>Owner</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($pendingProperties as $prop): ?>
                <tr>
                    <td><?= htmlspecialchars($prop['name']) ?></td>
                    <td><?= htmlspecialchars($prop['owner_name']) ?></td>
                    <td>
                        <form method="post" action="../admin_approve_property.php">
                            <input type="hidden" name="property_id" value="<?= (int)$prop['id'] ?>">
                            <button type="submit" class="btn-small">Approve</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="panel">
        <h2>User Management</h2>
        <table>
            <thead>
                <tr>
                    <th>Name</th><th>Email</th><th>Role</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= htmlspecialchars($u['name']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= htmlspecialchars($u['role']) ?></td>
                    <td>
                        <form method="post" action="../admin_delete_user.php" onsubmit="return confirm('Delete this user? This cannot be undone.');">
                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn-danger btn-small">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</main>
</body>
</html>
