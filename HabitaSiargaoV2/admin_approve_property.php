<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db_connect.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: dashboards/tourist_dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $propertyId = (int)($_POST['property_id'] ?? 0);

    if ($propertyId > 0) {
        $stmt = $pdo->prepare("\n            UPDATE properties\n            SET status = 'approved'\n            WHERE id = :id AND status = 'pending'\n        ");
        $stmt->execute([':id' => $propertyId]);
    }
}

header('Location: dashboards/admin_dashboard.php?approved=1');
exit;
