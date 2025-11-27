<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php';

if ($_SESSION['role'] !== 'tourist') {
    if ($_SESSION['role'] === 'owner') {
        header('Location: owner_dashboard.php');
    } else {
        header('Location: admin_dashboard.php');
    }
    exit;
}

$location = $_GET['location'] ?? '';
$maxPrice = $_GET['max_price'] ?? '';
$prefillCheckIn = $_GET['check_in'] ?? '';
$prefillCheckOut = $_GET['check_out'] ?? '';
$prefillTimeIn = $_GET['time_in'] ?? '';
$prefillTimeOut = $_GET['time_out'] ?? '';

$query = "
    SELECT p.*, u.name AS owner_name,
           SUM(CASE WHEN b.status = 'confirmed' THEN 1 ELSE 0 END) AS active_bookings
    FROM properties p
    JOIN users u ON p.owner_id = u.id
    LEFT JOIN bookings b ON b.property_id = p.id
    WHERE p.status='approved'
";
$params = [];

if ($location !== '') {
    $query .= ' AND p.location = ?';
    $params[] = $location;
}
if ($maxPrice !== '') {
    $query .= ' AND p.price_per_night <= ?';
    $params[] = $maxPrice;
}

$stmt = $pdo->prepare($query . ' GROUP BY p.id ORDER BY p.created_at DESC');
$stmt->execute($params);
$properties = $stmt->fetchAll();

$bookingsStmt = $pdo->prepare("
    SELECT b.*, p.name AS property_name,
           r.rating AS review_rating,
           r.comment AS review_comment
    FROM bookings b
    JOIN properties p ON b.property_id = p.id
    LEFT JOIN reviews r
        ON r.property_id = b.property_id AND r.user_id = b.user_id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");
$bookingsStmt->execute([$_SESSION['user_id']]);
$bookings = $bookingsStmt->fetchAll();

// Fetch active voucher (unused, not expired)
$voucherStmt = $pdo->prepare("
    SELECT * FROM vouchers
    WHERE user_id = ? AND used_at IS NULL AND expires_at > NOW()
    ORDER BY created_at DESC
    LIMIT 1
");
$voucherStmt->execute([$_SESSION['user_id']]);
$activeVoucher = $voucherStmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Find Your Stay | HabitaSiargao</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="dashboard tourist-dashboard">
<header class="topbar">
    <h1>HabitaSiargao</h1>
    <nav>
        <span><?= htmlspecialchars($_SESSION['name']) ?></span>
        <a href="../logout.php">Logout</a>
    </nav>
</header>

<main class="dashboard-content">
    <section class="panel">
        <h2>Search Stays</h2>
        <form method="get" class="grid-3">
            <label>Location
                <select name="location">
                    <option value="">Any</option>
                    <option value="General Luna">General Luna</option>
                    <option value="Cloud 9">Cloud 9</option>
                    <option value="Pacifico">Pacifico</option>
                    <option value="Pilar">Pilar</option>
                    <option value="Dapa">Dapa</option>
                    <option value="Other">Other</option>
                </select>
            </label>
            <label>Max Price per Night (₱)
                <input type="number" step="0.01" name="max_price" value="<?= htmlspecialchars($maxPrice) ?>">
            </label>
            <button type="submit" class="btn-primary align-end">Search</button>
        </form>
    </section>

    <section class="panel">
        <h2>Available Accommodations</h2>
        <div class="property-grid">
            <?php foreach ($properties as $p): ?>
                <article class="property-card">
                    <div class="property-image" style="background-image:url('<?= htmlspecialchars($p['image_url'] ?: '../assets/placeholder.jpg') ?>')"></div>
                    <div class="property-body">
                        <h3><?= htmlspecialchars($p['name']) ?></h3>
                        <p class="property-location"><?= htmlspecialchars($p['location']) ?></p>
                        <p class="property-price">₱<?= number_format($p['price_per_night'], 2) ?> / night</p>
                        <p class="property-status <?= (!empty($p['active_bookings']) && $p['active_bookings'] > 0) ? 'booked' : 'available' ?>">
                            <?= (!empty($p['active_bookings']) && $p['active_bookings'] > 0) ? 'Booked' : 'Available' ?>
                        </p>
                        <p class="property-amenities">
                            <?= nl2br(htmlspecialchars($p['amenities'])) ?>
                        </p>
                        <?php $isBooked = !empty($p['active_bookings']) && $p['active_bookings'] > 0; ?>
                        <?php if ($isBooked): ?>
                            <p style="font-size:0.85rem; color:#c62828; margin-top:0.3rem;">
                                This stay has already been booked and is no longer available.
                            </p>
                        <?php else: ?>
                            <form method="post" action="../tourist_book.php" class="booking-form">
                                <input type="hidden" name="property_id" value="<?= $p['id'] ?>">
                                <label>Check-in
                                    <input type="date" name="check_in" value="<?= htmlspecialchars($prefillCheckIn) ?>" required>
                                </label>
                                <label>Check-out
                                    <input type="date" name="check_out" value="<?= htmlspecialchars($prefillCheckOut) ?>" required>
                                </label>
                                <label>Time-in
                                    <input type="time" name="time_in" value="<?= htmlspecialchars($prefillTimeIn) ?>">
                                </label>
                                <label>Time-out
                                    <input type="time" name="time_out" value="<?= htmlspecialchars($prefillTimeOut) ?>">
                                </label>
                                <button type="submit" class="btn-primary">Book Now</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="panel">
        <h2>My Bookings</h2>
        <?php if ($activeVoucher): ?>
            <p style="font-size:0.9rem; color:#2e7d32; margin-bottom:0.75rem;">
                You have a voucher: <strong><?= (int)$activeVoucher['discount_percent'] ?>% off</strong>
                valid until <strong><?= htmlspecialchars($activeVoucher['expires_at']) ?></strong>.
                It will be applied automatically to your next booking.
            </p>
        <?php endif; ?>
        <table>
            <thead>
                <tr>
                    <th>Property</th><th>Check-in</th><th>Check-out</th><th>Time-in/out</th>
                    <th>Status</th><th>Total / Payment</th><th>Action</th><th>Review</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($bookings as $b): ?>
                <tr>
                    <td><?= htmlspecialchars($b['property_name']) ?></td>
                    <td><?= htmlspecialchars($b['check_in']) ?></td>
                    <td><?= htmlspecialchars($b['check_out']) ?></td>
                    <td><?= htmlspecialchars(trim(($b['time_in'] ?? '') . ' - ' . ($b['time_out'] ?? ''))) ?></td>
                    <td><?= htmlspecialchars($b['status']) ?></td>
                    <td>
                        <?php
                        $storedDown = $b['downpayment_amount'];
                        $hasDown = ($storedDown !== null) && ((float)$storedDown > 0);
                        $down = $hasDown ? (float)$storedDown : 0.0;
                        $remaining = max(0, (float)$b['total_price'] - $down);
                        ?>
                        <div>₱<?= number_format($b['total_price'], 2) ?> total</div>
                        <?php if ($hasDown): ?>
                            <div style="font-size:0.8rem;">Downpayment (50%): ₱<?= number_format($down, 2) ?></div>
                            <div style="font-size:0.8rem;">Remaining: ₱<?= number_format($remaining, 2) ?></div>
                        <?php else: ?>
                            <div style="font-size:0.8rem;">No downpayment required (voucher applied or pay in full on site).</div>
                        <?php endif; ?>
                        <div style="font-size:0.8rem;">Payment status: <?= htmlspecialchars($b['payment_status'] ?? 'unpaid') ?></div>
                    </td>
                    <td>
                        <?php
                        $today = new DateTime('today');
                        $ci = new DateTime($b['check_in']);
                        $canCancel = in_array($b['status'], ['pending','confirmed'], true) && $ci > $today;
                        ?>
                        <?php if ($canCancel): ?>
                            <form method="post" action="../tourist_cancel_booking.php" class="inline-form">
                                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                                <button type="submit" class="btn-small btn-danger">Cancel &amp; get voucher</button>
                            </form>
                        <?php elseif (($b['payment_status'] ?? 'unpaid') === 'unpaid' && $b['status'] === 'pending' && $hasDown): ?>
                            <a href="../tourist_pay.php?booking_id=<?= (int)$b['id'] ?>" class="btn-small" style="background:#1eb2a6; color:#fff; display:inline-block; text-align:center;">Pay 50% online</a>
                        <?php else: ?>
                            <span>-</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php
                        $today = new DateTime('today');
                        $co = new DateTime($b['check_out']);
                        $canReview = ($b['status'] === 'confirmed' && $co <= $today);
                        ?>
                        <?php if (!empty($b['review_rating'])): ?>
                            <div class="property-rating">
                                <span class="rating-stars"><?= str_repeat('★', (int)$b['review_rating']) ?></span>
                                <span class="rating-number"><?= number_format($b['review_rating'], 1) ?></span>
                            </div>
                        <?php elseif ($canReview): ?>
                            <form method="post" action="../tourist_add_review.php" class="review-form">
                                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                                <select name="rating" required>
                                    <option value="">Rate</option>
                                    <option value="5">★★★★★ (5)</option>
                                    <option value="4">★★★★ (4)</option>
                                    <option value="3">★★★ (3)</option>
                                    <option value="2">★★ (2)</option>
                                    <option value="1">★ (1)</option>
                                </select>
                                <input type="text" name="comment" placeholder="Short comment" />
                                <button type="submit" class="btn-small">Send</button>
                            </form>
                        <?php else: ?>
                            <span>-</span>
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
