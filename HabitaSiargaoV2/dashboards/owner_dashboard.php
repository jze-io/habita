<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php';

if ($_SESSION['role'] !== 'owner') {
    header('Location: tourist_dashboard.php');
    exit;
}

$ownerId = $_SESSION['user_id'];

$profileStmt = $pdo->prepare('SELECT is_verified FROM owner_profiles WHERE user_id = ?');
$profileStmt->execute([$ownerId]);
$profileRow = $profileStmt->fetch();
$isVerifiedOwner = $profileRow && (int)$profileRow['is_verified'] === 1;

$earnStmt = $pdo->prepare("
    SELECT COALESCE(SUM(b.total_price),0) AS earnings
    FROM bookings b
    JOIN properties p ON b.property_id = p.id
    WHERE p.owner_id = ? AND b.status='confirmed'
");
$earnStmt->execute([$ownerId]);
$earnings = $earnStmt->fetch()['earnings'] ?? 0;

$bookingsStmt = $pdo->prepare("
    SELECT b.id, b.check_in, b.check_out, b.time_in, b.time_out, b.status, b.total_price,
           p.name AS property_name, u.name AS guest_name
    FROM bookings b
    JOIN properties p ON b.property_id = p.id
    JOIN users u ON b.user_id = u.id
    WHERE p.owner_id = ?
    ORDER BY b.created_at DESC
");
$bookingsStmt->execute([$ownerId]);
$bookings = $bookingsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Owner Dashboard | HabitaSiargao</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="dashboard owner-dashboard">
<header class="topbar">
    <h1>HabitaSiargao Host</h1>
    <nav>
        <a href="../owner_edit_profile.php">Edit Profile</a>
        <span><?= htmlspecialchars($_SESSION['name']) ?></span>
        <a href="../logout.php">Logout</a>
    </nav>
</header>

<main class="dashboard-content">
    <?php if (!empty($_GET['verify_required'])): ?>
        <section class="panel">
            <div class="alert alert-error">
                <p>You must have a <strong>verified owner profile</strong> before you can add a property. Please complete your details on the Edit Profile page and wait for admin approval.</p>
            </div>
        </section>
    <?php endif; ?>
    <section class="cards">
        <div class="card">
            <h2>Total Earnings</h2>
            <p>₱<?= number_format($earnings, 2) ?></p>
        </div>
    </section>

    <section class="panel">
        <h2>Add Property</h2>
        <?php if (!$isVerifiedOwner): ?>
            <p>You need a <strong>verified owner profile</strong> before you can add rooms or listings.<br>
            Please <a href="../owner_edit_profile.php">complete your owner profile</a> and wait for admin approval.</p>
        <?php else: ?>
        <form method="post" action="../owner_add_property.php" enctype="multipart/form-data" class="grid-2">
            <label>Name
                <input type="text" name="name" required>
            </label>
            <label>Location
                <select name="location" required>
                    <option value="General Luna">General Luna</option>
                    <option value="Cloud 9">Cloud 9</option>
                    <option value="Pacifico">Pacifico</option>
                    <option value="Pilar">Pilar</option>
                    <option value="Dapa">Dapa</option>
                    <option value="Other">Other</option>
                </select>
            </label>
            <label>Price per Night (₱)
                <input type="number" step="0.01" name="price_per_night" required>
            </label>
            <label>Amenities
                <textarea name="amenities" rows="3"></textarea>
            </label>
            <label>Description
                <textarea name="description" rows="4"></textarea>
            </label>
            <label>Latitude (optional)
                <input type="number" step="0.0000001" name="latitude" placeholder="e.g. 9.7895000">
            </label>
            <label>Longitude (optional)
                <input type="number" step="0.0000001" name="longitude" placeholder="e.g. 126.1651000">
            </label>
            <label>Image
                <input type="file" name="image">
            </label>
            <button type="submit" class="btn-primary span-2">Submit for Approval</button>
        </form>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Manage Bookings</h2>
        <table>
            <thead>
                <tr>
                    <th>Property</th><th>Guest</th><th>Check-in</th>
                    <th>Check-out</th><th>Time-in/out</th><th>Status</th><th>Total</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($bookings as $b): ?>
                <tr>
                    <td><?= htmlspecialchars($b['property_name']) ?></td>
                    <td><?= htmlspecialchars($b['guest_name']) ?></td>
                    <td><?= htmlspecialchars($b['check_in']) ?></td>
                    <td><?= htmlspecialchars($b['check_out']) ?></td>
                    <td><?= htmlspecialchars(trim(($b['time_in'] ?? '') . ' - ' . ($b['time_out'] ?? ''))) ?></td>
                    <td><?= htmlspecialchars($b['status']) ?></td>
                    <td>₱<?= number_format($b['total_price'], 2) ?></td>
                    <td>
                        <?php if ($b['status'] === 'pending'): ?>
                            <form method="post" action="../owner_update_booking.php" class="inline-form">
                                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                                <button type="submit" name="action" value="accept" class="btn-small">Accept</button>
                                <button type="submit" name="action" value="reject" class="btn-danger btn-small">Reject</button>
                            </form>
                        <?php else: ?>
                            <span class="badge"><?= htmlspecialchars($b['status']) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</main>
</body>
</html>
