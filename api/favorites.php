<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

verifyCsrfRequest();

$currentUser = getCurrentUser($db);
if (!$currentUser) {
    echo json_encode(['success' => false, 'require_login' => true, 'message' => 'Please login to save favorites']);
    exit;
}

$action = $_GET['action'] ?? 'toggle';
$listingId = intval($_POST['listing_id'] ?? 0);

if (!$listingId) {
    echo json_encode(['success' => false, 'message' => 'Invalid listing']);
    exit;
}

$check = $db->prepare("SELECT id FROM favorites WHERE user_id = ? AND listing_id = ?");
$check->execute([$currentUser['id'], $listingId]);
$fav = $check->fetch();

if ($fav) {
    // Delete
    $del = $db->prepare("DELETE FROM favorites WHERE id = ?");
    $del->execute([$fav['id']]);
    echo json_encode(['success' => true, 'is_favorited' => false]);
} else {
    // Insert
    $ins = $db->prepare("INSERT INTO favorites (user_id, listing_id) VALUES (?, ?)");
    $ins->execute([$currentUser['id'], $listingId]);
    echo json_encode(['success' => true, 'is_favorited' => true]);
}
