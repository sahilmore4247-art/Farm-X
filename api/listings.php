<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$currentUser = getCurrentUser($db);
$action = $_GET['action'] ?? '';

if ($action === 'create') {
    if (!$currentUser || $currentUser['role'] !== 'farmer') {
        echo json_encode(['success' => false, 'message' => 'Only registered farmers can list produce']);
        exit;
    }

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'Vegetables');
    $variety = trim($_POST['variety'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $quantity = floatval($_POST['quantity'] ?? 0);
    $unit = trim($_POST['unit'] ?? 'kg');
    $min_order_qty = floatval($_POST['min_order_qty'] ?? 1);
    $price_per_unit = floatval($_POST['price_per_unit'] ?? 0);
    $is_negotiable = isset($_POST['is_negotiable']) ? 1 : 0;
    $farming_type = trim($_POST['farming_type'] ?? '100% Organic');
    $harvest_date = $_POST['harvest_date'] ?? date('Y-m-d');
    $shelf_life_days = intval($_POST['shelf_life_days'] ?? 14);
    $location = trim($_POST['location'] ?? $currentUser['location']);
    $district = trim($_POST['district'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $pincode = trim($_POST['pincode'] ?? '');

    if (empty($title) || $quantity <= 0 || $price_per_unit <= 0) {
        echo json_encode(['success' => false, 'message' => 'Please fill in title, valid quantity, and expected price']);
        exit;
    }

    // Process images
    $imagesList = [];
    
    // Check uploaded files
    if (!empty($_FILES['crop_images']['name'][0])) {
        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }
        foreach ($_FILES['crop_images']['tmp_name'] as $idx => $tmpName) {
            if ($tmpName && is_uploaded_file($tmpName)) {
                $ext = pathinfo($_FILES['crop_images']['name'][$idx], PATHINFO_EXTENSION);
                $newName = 'crop_' . time() . '_' . uniqid() . '.' . $ext;
                $dest = $uploadDir . $newName;
                if (move_uploaded_file($tmpName, $dest)) {
                    $imagesList[] = 'uploads/' . $newName;
                }
            }
        }
    }

    // Check fallback image url input
    $imageUrlInput = trim($_POST['image_url'] ?? '');
    if (!empty($imageUrlInput)) {
        $imagesList[] = $imageUrlInput;
    }

    // If still no image provided, assign an attractive agricultural default based on category
    if (empty($imagesList)) {
        $defaults = [
            'Grains' => 'https://images.unsplash.com/photo-1574323347407-f5e1ad6d020b?w=800&auto=format&fit=crop&q=80',
            'Fruits' => 'https://images.unsplash.com/photo-1619566636858-adf3ef46400b?w=800&auto=format&fit=crop&q=80',
            'Vegetables' => 'https://images.unsplash.com/photo-1592924357228-91a4daadcfea?w=800&auto=format&fit=crop&q=80',
            'Pulses' => 'https://images.unsplash.com/photo-1585994192701-f1a505c817ea?w=800&auto=format&fit=crop&q=80',
            'Spices' => 'https://images.unsplash.com/photo-1509358271058-acd22cc93898?w=800&auto=format&fit=crop&q=80'
        ];
        $imagesList[] = $defaults[$category] ?? 'https://images.unsplash.com/photo-1500937386664-56d1dfef3854?w=800&auto=format&fit=crop&q=80';
    }

    $stmt = $db->prepare("
        INSERT INTO listings (
            farmer_id, title, category, variety, description, quantity, unit,
            min_order_qty, price_per_unit, currency, is_negotiable, farming_type,
            harvest_date, shelf_life_days, location, district, state, pincode, status, approval_status, images
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?, '₹', ?, ?,
            ?, ?, ?, ?, ?, ?, 'available', 'approved', ?
        )
    ");

    $stmt->execute([
        $currentUser['id'], $title, $category, $variety, $description, $quantity, $unit,
        $min_order_qty, $price_per_unit, $is_negotiable, $farming_type,
        $harvest_date, $shelf_life_days, $location, $district, $state, $pincode, json_encode($imagesList)
    ]);

    $newId = $db->lastInsertId();

    echo json_encode([
        'success' => true,
        'listing_id' => $newId,
        'message' => 'Produce listed successfully!'
    ]);
    exit;
}

if ($action === 'update_status') {
    if (!$currentUser) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $id = intval($_POST['listing_id'] ?? 0);
    $status = $_POST['status'] ?? 'available';

    $stmt = $db->prepare("UPDATE listings SET status = ? WHERE id = ? AND farmer_id = ?");
    $stmt->execute([$status, $id, $currentUser['id']]);

    echo json_encode(['success' => true, 'status' => $status]);
    exit;
}

if ($action === 'delete') {
    if (!$currentUser) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $id = intval($_POST['listing_id'] ?? 0);
    $stmt = $db->prepare("DELETE FROM listings WHERE id = ? AND farmer_id = ?");
    $stmt->execute([$id, $currentUser['id']]);

    echo json_encode(['success' => true, 'message' => 'Crop listing deleted']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
