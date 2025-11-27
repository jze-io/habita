<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db_connect.php';

if ($_SESSION['role'] !== 'tourist') {
    header('Location: dashboards/tourist_dashboard.php');
    exit;
}

$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboards/tourist_dashboard.php');
    exit;
}

$bookingId = (int)($_POST['booking_id'] ?? 0);

if ($bookingId <= 0) {
    header('Location: dashboards/tourist_dashboard.php?error=' . urlencode('Invalid booking.'));
    exit;
}

// Fetch booking and ensure it belongs to this user
$stmt = $pdo->prepare("\n    SELECT * FROM bookings\n    WHERE id = :id AND user_id = :uid\n");
$stmt->execute([':id' => $bookingId, ':uid' => $userId]);
$booking = $stmt->fetch();

if (!$booking) {
    header('Location: dashboards/tourist_dashboard.php?error=' . urlencode('Booking not found.'));
    exit;
}

$today = new DateTime('today');
$checkIn = new DateTime($booking['check_in']);

// Allow cancel only if stay has not started yet and status is pending/confirmed
if (!in_array($booking['status'], ['pending','confirmed'], true) || $checkIn <= $today) {
    header('Location: dashboards/tourist_dashboard.php?error=' . urlencode('This booking can no longer be cancelled.'));
    exit;
}

// Cancel the booking
$pdo->beginTransaction();
try {
    $cancelStmt = $pdo->prepare("\n        UPDATE bookings\n        SET status = 'cancelled'\n        WHERE id = :id\n    ");
    $cancelStmt->execute([':id' => $bookingId]);

    // Create voucher valid for 5 days from now (30% discount)
    $voucherStmt = $pdo->prepare("\n        INSERT INTO vouchers (user_id, booking_id, discount_percent, expires_at)\n        VALUES (:uid, :bid, 30, DATE_ADD(NOW(), INTERVAL 5 DAY))\n    ");
    $voucherStmt->execute([
        ':uid' => $userId,
        ':bid' => $bookingId,
    ]);

    $pdo->commit();
    header('Location: dashboards/tourist_dashboard.php?voucher=1');
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    header('Location: dashboards/tourist_dashboard.php?error=' . urlencode('Failed to cancel booking.'));
    exit;
}
