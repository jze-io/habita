<?php
session_start();
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db_connect.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: dashboards/tourist_dashboard.php');
    exit;
}

$errors = [];
$success = false;

$showAll = isset($_GET['show']) && $_GET['show'] === 'all';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ownerId = (int)($_POST['owner_id'] ?? 0);
    $action  = $_POST['action'] ?? '';

    if ($ownerId > 0 && in_array($action, ['verify','pending'], true)) {
        $flag = ($action === 'verify') ? 1 : 0;
        $stmt = $pdo->prepare('UPDATE owner_profiles SET is_verified = :flag WHERE user_id = :uid');
        $stmt->execute([':flag' => $flag, ':uid' => $ownerId]);
        $success = true;
    }
}

// Fetch owners with their profiles; default to pending/without verification unless show=all
if ($showAll) {
    $stmt = $pdo->query('
        SELECT u.id, u.name, u.email, u.created_at,
               op.full_name, op.display_name, op.profile_picture,
               op.mobile_number, op.mobile_notes, op.languages_spoken,
               op.short_bio, op.business_name, op.business_address,
               op.tin, op.dot_accreditation_no, op.business_permit_no,
               op.mayors_permit_path, op.dot_certificate_path, op.government_id_path,
               op.payout_method, op.bank_name, op.bank_account_name, op.bank_account_number,
               op.ewallet_number, op.is_verified
        FROM users u
        LEFT JOIN owner_profiles op ON op.user_id = u.id
        WHERE u.role = "owner"
        ORDER BY COALESCE(op.is_verified, 0) ASC, u.created_at DESC
    ');
} else {
    $stmt = $pdo->query('
        SELECT u.id, u.name, u.email, u.created_at,
               op.full_name, op.display_name, op.profile_picture,
               op.mobile_number, op.mobile_notes, op.languages_spoken,
               op.short_bio, op.business_name, op.business_address,
               op.tin, op.dot_accreditation_no, op.business_permit_no,
               op.mayors_permit_path, op.dot_certificate_path, op.government_id_path,
               op.payout_method, op.bank_name, op.bank_account_name, op.bank_account_number,
               op.ewallet_number, op.is_verified
        FROM users u
        LEFT JOIN owner_profiles op ON op.user_id = u.id
        WHERE u.role = "owner" AND COALESCE(op.is_verified, 0) <> 1
        ORDER BY u.created_at DESC
    ');
}
$owners = $stmt->fetchAll();

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Owner Verification | HabitaSiargao Admin</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="dashboard admin-dashboard">
<header class="topbar">
    <h1>Owner Verification</h1>
    <nav>
        <a href="dashboards/admin_dashboard.php">Back to Admin Dashboard</a>
        <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>
        <a href="logout.php">Logout</a>
    </nav>
</header>
<main class="dashboard-content">
    <section class="panel">
        <h2>Review Owner Profiles</h2>
        <p style="margin-bottom:0.75rem; font-size:0.9rem;">
            Viewing:
            <?php if ($showAll): ?>
                <strong>All owners</strong> |
                <a href="admin_owner_verification.php">Show pending only</a>
            <?php else: ?>
                <strong>Pending / not yet verified</strong> |
                <a href="admin_owner_verification.php?show=all">Show all owners</a>
            <?php endif; ?>
        </p>
        <?php if ($success): ?>
            <div class="alert alert-success"><p>Status updated.</p></div>
        <?php endif; ?>
        <table>
            <thead>
                <tr>
                    <th>Owner</th>
                    <th>Profile Info</th>
                    <th>Business & Docs</th>
                    <th>Payout</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($owners as $o): ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($o['name']); ?></strong><br>
                        <small><?php echo htmlspecialchars($o['email']); ?></small><br>
                        <small>Since: <?php echo htmlspecialchars(substr($o['created_at'], 0, 10)); ?></small>
                    </td>
                    <td style="max-width:260px;">
                        <?php if (!empty($o['profile_picture'])): ?>
                            <img src="<?php echo htmlspecialchars($o['profile_picture']); ?>" alt="Profile" style="width:64px; height:64px; object-fit:cover; border-radius:50%;"><br>
                        <?php endif; ?>
                        <strong>Full name:</strong> <?php echo htmlspecialchars($o['full_name'] ?? ''); ?><br>
                        <strong>Display name:</strong> <?php echo htmlspecialchars($o['display_name'] ?? ''); ?><br>
                        <?php if (!empty($o['mobile_number'])): ?>
                            <strong>Mobile:</strong> <?php echo htmlspecialchars($o['mobile_number']); ?><br>
                        <?php endif; ?>
                        <?php if (!empty($o['mobile_notes'])): ?>
                            <small><?php echo htmlspecialchars($o['mobile_notes']); ?></small><br>
                        <?php endif; ?>
                        <?php if (!empty($o['languages_spoken'])): ?>
                            <strong>Languages:</strong> <?php echo htmlspecialchars($o['languages_spoken']); ?><br>
                        <?php endif; ?>
                        <?php if (!empty($o['short_bio'])): ?>
                            <small><?php echo nl2br(htmlspecialchars($o['short_bio'])); ?></small>
                        <?php endif; ?>
                    </td>
                    <td style="max-width:260px;">
                        <?php if (!empty($o['business_name'])): ?>
                            <strong>Business:</strong> <?php echo htmlspecialchars($o['business_name']); ?><br>
                        <?php endif; ?>
                        <?php if (!empty($o['business_address'])): ?>
                            <strong>Address:</strong> <?php echo htmlspecialchars($o['business_address']); ?><br>
                        <?php endif; ?>
                        <?php if (!empty($o['tin'])): ?>
                            <strong>TIN:</strong> <?php echo htmlspecialchars($o['tin']); ?><br>
                        <?php endif; ?>
                        <?php if (!empty($o['dot_accreditation_no'])): ?>
                            <strong>DOT #:</strong> <?php echo htmlspecialchars($o['dot_accreditation_no']); ?><br>
                        <?php endif; ?>
                        <?php if (!empty($o['business_permit_no'])): ?>
                            <strong>Permit #:</strong> <?php echo htmlspecialchars($o['business_permit_no']); ?><br>
                        <?php endif; ?>
                        <?php if (!empty($o['mayors_permit_path'])): ?>
                            <a href="<?php echo htmlspecialchars($o['mayors_permit_path']); ?>" target="_blank">Mayor's Permit</a><br>
                        <?php endif; ?>
                        <?php if (!empty($o['dot_certificate_path'])): ?>
                            <a href="<?php echo htmlspecialchars($o['dot_certificate_path']); ?>" target="_blank">DOT Certificate</a><br>
                        <?php endif; ?>
                        <?php if (!empty($o['government_id_path'])): ?>
                            <a href="<?php echo htmlspecialchars($o['government_id_path']); ?>" target="_blank">Government ID</a><br>
                        <?php endif; ?>
                    </td>
                    <td style="max-width:220px;">
                        <?php if (!empty($o['payout_method'])): ?>
                            <strong>Method:</strong> <?php echo htmlspecialchars(strtoupper($o['payout_method'])); ?><br>
                        <?php endif; ?>
                        <?php if (!empty($o['bank_name'])): ?>
                            <strong>Bank:</strong> <?php echo htmlspecialchars($o['bank_name']); ?><br>
                        <?php endif; ?>
                        <?php if (!empty($o['bank_account_name'])): ?>
                            <strong>Acct Name:</strong> <?php echo htmlspecialchars($o['bank_account_name']); ?><br>
                        <?php endif; ?>
                        <?php if (!empty($o['bank_account_number'])): ?>
                            <strong>Acct #:</strong> <?php echo htmlspecialchars($o['bank_account_number']); ?><br>
                        <?php endif; ?>
                        <?php if (!empty($o['ewallet_number'])): ?>
                            <strong>GCash/Maya #:</strong> <?php echo htmlspecialchars($o['ewallet_number']); ?><br>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($o['is_verified']) && (int)$o['is_verified'] === 1): ?>
                            <span class="badge" style="background-color:#198754; color:#fff;">Verified</span>
                        <?php else: ?>
                            <span class="badge" style="background-color:#6c757d; color:#fff;">Pending</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" class="inline-form">
                            <input type="hidden" name="owner_id" value="<?php echo (int)$o['id']; ?>">
                            <button type="submit" name="action" value="verify" class="btn-small">Mark Verified</button>
                            <button type="submit" name="action" value="pending" class="btn-danger btn-small">Set Pending</button>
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
