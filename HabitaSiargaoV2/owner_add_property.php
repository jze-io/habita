<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/db_connect.php';

if ($_SESSION['role'] !== 'owner') {
    header('Location: dashboards/tourist_dashboard.php');
    exit;
}

$ownerId = $_SESSION['user_id'];
$errors = [];
$success = false;

// Ensure owner is verified before allowing property creation
$verifyStmt = $pdo->prepare('SELECT is_verified FROM owner_profiles WHERE user_id = ?');
$verifyStmt->execute([$ownerId]);
$verifyRow = $verifyStmt->fetch();
$isVerifiedOwner = $verifyRow && (int)$verifyRow['is_verified'] === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isVerifiedOwner) {
        if (!headers_sent()) {
            header('Location: dashboards/owner_dashboard.php?verify_required=1');
        }
        exit;
    }
    $name            = trim($_POST['name'] ?? '');
    $location        = $_POST['location'] ?? '';
    $pricePerNight   = $_POST['price_per_night'] ?? '';
    $amenities       = trim($_POST['amenities'] ?? '');
    $description     = trim($_POST['description'] ?? '');
    $latitude        = trim($_POST['latitude'] ?? '');
    $longitude       = trim($_POST['longitude'] ?? '');
    $imageUrl        = null;

    if ($name === '' || $location === '' || $pricePerNight === '') {
        $errors[] = 'Name, location, and price per night are required.';
    }

    if (!is_numeric($pricePerNight) || $pricePerNight <= 0) {
        $errors[] = 'Price per night must be a positive number.';
    }

    if ($latitude !== '' && !is_numeric($latitude)) {
        $errors[] = 'Latitude must be a valid number.';
    }

    if ($longitude !== '' && !is_numeric($longitude)) {
        $errors[] = 'Longitude must be a valid number.';
    }

    if (!empty($_FILES['image']['name'])) {
        $uploadDir = __DIR__ . '/uploads/properties/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $fileTmp  = $_FILES['image']['tmp_name'];
        $fileName = basename($_FILES['image']['name']);
        $fileSize = $_FILES['image']['size'];
        $fileType = mime_content_type($fileTmp);

        $allowedTypes = ['image/jpeg','image/png','image/webp'];

        if (!in_array($fileType, $allowedTypes, true)) {
            $errors[] = 'Invalid image type. Only JPG, PNG, or WEBP allowed.';
        } elseif ($fileSize > 4 * 1024 * 1024) {
            $errors[] = 'Image is too large. Max 4MB.';
        } else {
            $ext = pathinfo($fileName, PATHINFO_EXTENSION);
            $newName = 'prop_' . $ownerId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $targetPath = $uploadDir . $newName;

            if (move_uploaded_file($fileTmp, $targetPath)) {
                $imageUrl = 'uploads/properties/' . $newName;
            } else {
                $errors[] = 'Failed to upload image.';
            }
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("\n            INSERT INTO properties (owner_id, name, description, location, price_per_night, amenities, image_url, latitude, longitude, status)\n            VALUES (:owner_id, :name, :description, :location, :price, :amenities, :image_url, :latitude, :longitude, 'pending')\n        ");

        $stmt->bindValue(':owner_id', $ownerId, PDO::PARAM_INT);
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->bindValue(':description', $description, PDO::PARAM_STR);
        $stmt->bindValue(':location', $location, PDO::PARAM_STR);
        $stmt->bindValue(':price', $pricePerNight);
        $stmt->bindValue(':amenities', $amenities, PDO::PARAM_STR);
        $stmt->bindValue(':image_url', $imageUrl, PDO::PARAM_STR);
        $stmt->bindValue(':latitude', $latitude !== '' ? $latitude : null);
        $stmt->bindValue(':longitude', $longitude !== '' ? $longitude : null);

        $stmt->execute();
        $success = true;

        header('Location: dashboards/owner_dashboard.php?added=1');
        exit;
    }
}

if (!headers_sent() && ($_SERVER['REQUEST_METHOD'] !== 'POST')) {
    header('Location: dashboards/owner_dashboard.php');
    exit;
}
