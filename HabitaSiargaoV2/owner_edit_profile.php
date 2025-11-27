<?php
session_start();
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db_connect.php';

if ($_SESSION['role'] !== 'owner') {
    header('Location: dashboards/tourist_dashboard.php');
    exit;
}

$ownerId = $_SESSION['user_id'];
$errors = [];
$success = false;

// Ensure upload directory exists
$uploadDir = __DIR__ . '/uploads/owners';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Fetch existing profile if any
$profileStmt = $pdo->prepare('SELECT * FROM owner_profiles WHERE user_id = ?');
$profileStmt->execute([$ownerId]);
$profile = $profileStmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName   = trim($_POST['full_name'] ?? '');
    $displayName = trim($_POST['display_name'] ?? '');
    $mobile     = trim($_POST['mobile_number'] ?? '');
    $mobileNotes = trim($_POST['mobile_notes'] ?? '');
    $languages  = trim($_POST['languages_spoken'] ?? '');
    $bio        = trim($_POST['short_bio'] ?? '');

    $businessName   = trim($_POST['business_name'] ?? '');
    $businessAddr   = trim($_POST['business_address'] ?? '');
    $tin            = trim($_POST['tin'] ?? '');
    $dotNo          = trim($_POST['dot_accreditation_no'] ?? '');
    $permitNo       = trim($_POST['business_permit_no'] ?? '');

    $payoutMethod   = $_POST['payout_method'] ?? null;
    $bankName       = trim($_POST['bank_name'] ?? '');
    $bankAccName    = trim($_POST['bank_account_name'] ?? '');
    $bankAccNo      = trim($_POST['bank_account_number'] ?? '');
    $ewalletNo      = trim($_POST['ewallet_number'] ?? '');

    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    }

    // Simple payout validation: if bank selected, require bank fields; if gcash/maya, require ewallet number
    if ($payoutMethod === 'bank') {
        if ($bankName === '' || $bankAccName === '' || $bankAccNo === '') {
            $errors[] = 'Bank details are required when payout method is Bank Transfer.';
        }
    } elseif ($payoutMethod === 'gcash' || $payoutMethod === 'maya') {
        if ($ewalletNo === '') {
            $errors[] = 'GCash/Maya number is required for e-wallet payout.';
        }
    }

    // Handle file uploads (optional)
    $profilePicPath = $profile['profile_picture'] ?? null;
    $mayorPath      = $profile['mayors_permit_path'] ?? null;
    $dotCertPath    = $profile['dot_certificate_path'] ?? null;
    $govIdPath      = $profile['government_id_path'] ?? null;

    $allowedExt = ['jpg','jpeg','png','pdf'];

    $fileFields = [
        'profile_picture'   => &$profilePicPath,
        'mayors_permit'     => &$mayorPath,
        'dot_certificate'   => &$dotCertPath,
        'government_id'     => &$govIdPath,
    ];

    foreach ($fileFields as $field => &$pathVar) {
        if (!empty($_FILES[$field]['name']) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            $tmp  = $_FILES[$field]['tmp_name'];
            $name = basename($_FILES[$field]['name']);
            $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true)) {
                $errors[] = 'Invalid file type for ' . $field . '. Allowed: jpg, png, pdf.';
                continue;
            }
            $safeName = $field . '_' . $ownerId . '_' . time() . '.' . $ext;
            $destPath = $uploadDir . '/' . $safeName;
            if (move_uploaded_file($tmp, $destPath)) {
                $pathVar = 'uploads/owners/' . $safeName;
            } else {
                $errors[] = 'Failed to upload file for ' . $field . '.';
            }
        }
    }
    unset($pathVar);

    if (empty($errors)) {
        if ($profile) {
            $stmt = $pdo->prepare('UPDATE owner_profiles
                SET full_name = :full_name,
                    display_name = :display_name,
                    profile_picture = :profile_picture,
                    mobile_number = :mobile_number,
                    mobile_notes = :mobile_notes,
                    languages_spoken = :languages_spoken,
                    short_bio = :short_bio,
                    business_name = :business_name,
                    business_address = :business_address,
                    tin = :tin,
                    dot_accreditation_no = :dot_no,
                    business_permit_no = :permit_no,
                    mayors_permit_path = :mayor_path,
                    dot_certificate_path = :dot_path,
                    government_id_path = :gov_id_path,
                    payout_method = :payout_method,
                    bank_name = :bank_name,
                    bank_account_name = :bank_acc_name,
                    bank_account_number = :bank_acc_no,
                    ewallet_number = :ewallet_no
                WHERE user_id = :uid');
        } else {
            $stmt = $pdo->prepare('INSERT INTO owner_profiles (
                    user_id, full_name, display_name, profile_picture,
                    mobile_number, mobile_notes, languages_spoken, short_bio,
                    business_name, business_address, tin, dot_accreditation_no,
                    business_permit_no, mayors_permit_path, dot_certificate_path,
                    government_id_path, payout_method, bank_name,
                    bank_account_name, bank_account_number, ewallet_number
                ) VALUES (
                    :uid, :full_name, :display_name, :profile_picture,
                    :mobile_number, :mobile_notes, :languages_spoken, :short_bio,
                    :business_name, :business_address, :tin, :dot_no,
                    :permit_no, :mayor_path, :dot_path,
                    :gov_id_path, :payout_method, :bank_name,
                    :bank_acc_name, :bank_acc_no, :ewallet_no
                )');
        }

        $stmt->execute([
            ':uid'            => $ownerId,
            ':full_name'      => $fullName,
            ':display_name'   => $displayName ?: null,
            ':profile_picture'=> $profilePicPath,
            ':mobile_number'  => $mobile ?: null,
            ':mobile_notes'   => $mobileNotes ?: null,
            ':languages_spoken'=> $languages ?: null,
            ':short_bio'      => $bio ?: null,
            ':business_name'  => $businessName ?: null,
            ':business_address'=> $businessAddr ?: null,
            ':tin'            => $tin ?: null,
            ':dot_no'         => $dotNo ?: null,
            ':permit_no'      => $permitNo ?: null,
            ':mayor_path'     => $mayorPath,
            ':dot_path'       => $dotCertPath,
            ':gov_id_path'    => $govIdPath,
            ':payout_method'  => $payoutMethod ?: null,
            ':bank_name'      => $bankName ?: null,
            ':bank_acc_name'  => $bankAccName ?: null,
            ':bank_acc_no'    => $bankAccNo ?: null,
            ':ewallet_no'     => $ewalletNo ?: null,
        ]);

        $success = true;
        $profile = $profileStmt = null;
        $profileStmt = $pdo->prepare('SELECT * FROM owner_profiles WHERE user_id = ?');
        $profileStmt->execute([$ownerId]);
        $profile = $profileStmt->fetch();
    }
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Owner Profile | HabitaSiargao</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="dashboard owner-dashboard">
<header class="topbar">
    <h1>HabitaSiargao Host</h1>
    <nav>
        <a href="dashboards/owner_dashboard.php">Dashboard</a>
        <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>
        <a href="logout.php">Logout</a>
    </nav>
</header>
<main class="dashboard-content">
    <section class="panel">
        <h2>Owner Verification & Profile</h2>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e) echo '<p>'.htmlspecialchars($e).'</p>'; ?>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success">
                <p>Profile saved successfully.</p>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="grid-2">
            <h3 class="span-2">1. Personal Identity</h3>
            <label>Full Name (as per ID)
                <input type="text" name="full_name" required value="<?php echo htmlspecialchars($profile['full_name'] ?? ''); ?>">
            </label>
            <label>Display Name (e.g., Mama Mary)
                <input type="text" name="display_name" value="<?php echo htmlspecialchars($profile['display_name'] ?? ''); ?>">
            </label>
            <label>Profile Picture (headshot)
                <input type="file" name="profile_picture">
                <?php if (!empty($profile['profile_picture'])): ?>
                    <small>Current: <a href="<?php echo htmlspecialchars($profile['profile_picture']); ?>" target="_blank">View</a></small>
                <?php endif; ?>
            </label>
            <label>Mobile Number
                <input type="text" name="mobile_number" value="<?php echo htmlspecialchars($profile['mobile_number'] ?? ''); ?>">
            </label>
            <label>Mobile Notes (WhatsApp/Viber, signal info)
                <input type="text" name="mobile_notes" value="<?php echo htmlspecialchars($profile['mobile_notes'] ?? ''); ?>">
            </label>
            <label>Languages Spoken
                <input type="text" name="languages_spoken" placeholder="English, Tagalog, Bisaya" value="<?php echo htmlspecialchars($profile['languages_spoken'] ?? ''); ?>">
            </label>
            <label class="span-2">Short Bio
                <textarea name="short_bio" rows="3"><?php echo htmlspecialchars($profile['short_bio'] ?? ''); ?></textarea>
            </label>

            <h3 class="span-2">2. Legal & Business Verification</h3>
            <label>Business / Trade Name
                <input type="text" name="business_name" value="<?php echo htmlspecialchars($profile['business_name'] ?? ''); ?>">
            </label>
            <label>Business Address
                <input type="text" name="business_address" placeholder="Brgy., Municipality" value="<?php echo htmlspecialchars($profile['business_address'] ?? ''); ?>">
            </label>
            <label>TIN
                <input type="text" name="tin" value="<?php echo htmlspecialchars($profile['tin'] ?? ''); ?>">
            </label>
            <label>DOT Accreditation No.
                <input type="text" name="dot_accreditation_no" value="<?php echo htmlspecialchars($profile['dot_accreditation_no'] ?? ''); ?>">
            </label>
            <label>Business Permit No.
                <input type="text" name="business_permit_no" value="<?php echo htmlspecialchars($profile['business_permit_no'] ?? ''); ?>">
            </label>

            <label>Mayor's Permit (scan)
                <input type="file" name="mayors_permit">
                <?php if (!empty($profile['mayors_permit_path'])): ?>
                    <small>Current: <a href="<?php echo htmlspecialchars($profile['mayors_permit_path']); ?>" target="_blank">View</a></small>
                <?php endif; ?>
            </label>
            <label>DOT Certificate (scan)
                <input type="file" name="dot_certificate">
                <?php if (!empty($profile['dot_certificate_path'])): ?>
                    <small>Current: <a href="<?php echo htmlspecialchars($profile['dot_certificate_path']); ?>" target="_blank">View</a></small>
                <?php endif; ?>
            </label>
            <label>Valid Government ID (scan)
                <input type="file" name="government_id">
                <?php if (!empty($profile['government_id_path'])): ?>
                    <small>Current: <a href="<?php echo htmlspecialchars($profile['government_id_path']); ?>" target="_blank">View</a></small>
                <?php endif; ?>
            </label>

            <h3 class="span-2">3. Payout Details</h3>
            <label>Payout Method Preference
                <select name="payout_method">
                    <option value="">-- Select --</option>
                    <option value="bank" <?php echo (isset($profile['payout_method']) && $profile['payout_method']==='bank') ? 'selected' : ''; ?>>Bank Transfer</option>
                    <option value="gcash" <?php echo (isset($profile['payout_method']) && $profile['payout_method']==='gcash') ? 'selected' : ''; ?>>GCash</option>
                    <option value="maya" <?php echo (isset($profile['payout_method']) && $profile['payout_method']==='maya') ? 'selected' : ''; ?>>Maya</option>
                </select>
            </label>
            <label>Bank Name
                <input type="text" name="bank_name" value="<?php echo htmlspecialchars($profile['bank_name'] ?? ''); ?>">
            </label>
            <label>Bank Account Name
                <input type="text" name="bank_account_name" value="<?php echo htmlspecialchars($profile['bank_account_name'] ?? ''); ?>">
            </label>
            <label>Bank Account Number
                <input type="text" name="bank_account_number" value="<?php echo htmlspecialchars($profile['bank_account_number'] ?? ''); ?>">
            </label>
            <label>GCash / Maya Number
                <input type="text" name="ewallet_number" value="<?php echo htmlspecialchars($profile['ewallet_number'] ?? ''); ?>">
            </label>

            <button type="submit" class="btn-primary span-2">Save Profile</button>
        </form>
    </section>
</main>
</body>
</html>
