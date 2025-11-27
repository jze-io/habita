<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db_connect.php';

if ($_SESSION['role'] !== 'tourist') {
    header('Location: dashboards/tourist_dashboard.php');
    exit;
}

$userId = $_SESSION['user_id'];
$bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if ($bookingId <= 0) {
    header('Location: dashboards/tourist_dashboard.php?error=' . urlencode('Invalid booking.'));
    exit;
}

$stmt = $pdo->prepare("\n    SELECT * FROM bookings\n    WHERE id = :id AND user_id = :uid\n");
$stmt->execute([':id' => $bookingId, ':uid' => $userId]);
$booking = $stmt->fetch();

if (!$booking) {
    header('Location: dashboards/tourist_dashboard.php?error=' . urlencode('Booking not found.'));
    exit;
}

if ($booking['status'] !== 'pending') {
    header('Location: dashboards/tourist_dashboard.php?error=' . urlencode('Only pending bookings can be paid.'));
    exit;
}

$down = $booking['downpayment_amount'] !== null ? (float)$booking['downpayment_amount'] : ($booking['total_price'] * 0.5);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = trim($_POST['payment_method'] ?? '');
    $ref    = trim($_POST['payment_ref'] ?? '');

    if ($method === '' || $ref === '') {
        $errors[] = 'Payment method and reference are required.';
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $update = $pdo->prepare("\n                UPDATE bookings\n                SET payment_status = 'partially_paid',\n                    payment_method = :method,\n                    payment_ref = :ref\n                WHERE id = :id AND user_id = :uid\n            ");
            $update->execute([
                ':method' => $method,
                ':ref'    => $ref,
                ':id'     => $bookingId,
                ':uid'    => $userId,
            ]);

            $insertTx = $pdo->prepare("\n                INSERT INTO payment_transactions (booking_id, user_id, amount, method, reference)\n                VALUES (:bid, :uid, :amount, :method, :ref)\n            ");
            $insertTx->execute([
                ':bid'    => $bookingId,
                ':uid'    => $userId,
                ':amount' => $down,
                ':method' => $method,
                ':ref'    => $ref,
            ]);

            $pdo->commit();
            header('Location: dashboards/tourist_dashboard.php?paid=1');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Failed to record payment.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pay Downpayment | HabitaSiargao</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
    <div class="auth-card">
        <h1>Pay 50% Downpayment</h1>
        <p><strong>Booking ID:</strong> <?= (int)$booking['id'] ?></p>
        <p><strong>Total price:</strong> ₱<?= number_format($booking['total_price'], 2) ?></p>
        <p><strong>Downpayment (50%):</strong> ₱<?= number_format($down, 2) ?></p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e) echo '<p>'.htmlspecialchars($e).'</p>'; ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <label>Payment method
                <select name="payment_method" required>
                    <option value="">Select...</option>
                    <option value="GCash">GCash</option>
                    <option value="PayPal">PayPal</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                </select>
            </label>
            <label>Payment reference
                <input type="text" name="payment_ref" placeholder="e.g. GCash Ref No." required>
            </label>
            <button type="submit" class="btn-primary">Mark as Paid</button>
        </form>
        <p class="auth-link"><a href="dashboards/tourist_dashboard.php">Back to dashboard</a></p>
    </div>
</body>
</html>
