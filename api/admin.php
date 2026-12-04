<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

verifyCsrfRequest();

$currentUser = getCurrentUser($db);

// Strict Admin Access Control
if (!$currentUser || $currentUser['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Admin access required']);
    exit;
}

$action = $_GET['action'] ?? '';

// 1. Approve Crop Listing
if ($action === 'approve_crop') {
    $listingId = intval($_POST['listing_id'] ?? 0);
    if (!$listingId) {
        echo json_encode(['success' => false, 'message' => 'Invalid listing ID']);
        exit;
    }

    $stmt = $db->prepare("UPDATE listings SET approval_status = 'approved', admin_note = NULL WHERE id = ?");
    $stmt->execute([$listingId]);

    echo json_encode(['success' => true, 'message' => 'Crop yield approved successfully and is now live on marketplace!']);
    exit;
}

// 2. Reject Crop Listing with Reason Note
if ($action === 'reject_crop') {
    $listingId = intval($_POST['listing_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? 'Crop details do not meet marketplace standards');

    if (!$listingId) {
        echo json_encode(['success' => false, 'message' => 'Invalid listing ID']);
        exit;
    }

    $stmt = $db->prepare("UPDATE listings SET approval_status = 'rejected', admin_note = ? WHERE id = ?");
    $stmt->execute([$reason, $listingId]);

    echo json_encode(['success' => true, 'message' => 'Crop yield rejected. Farmer will see feedback note.']);
    exit;
}

// 3. Delete Crop Listing
if ($action === 'delete_crop') {
    $listingId = intval($_POST['listing_id'] ?? 0);
    if (!$listingId) {
        echo json_encode(['success' => false, 'message' => 'Invalid listing ID']);
        exit;
    }

    $stmt = $db->prepare("DELETE FROM listings WHERE id = ?");
    $stmt->execute([$listingId]);

    echo json_encode(['success' => true, 'message' => 'Crop listing permanently removed.']);
    exit;
}

// 4. Approve / Verify User (Farmer or Buyer)
if ($action === 'approve_user') {
    $userId = intval($_POST['user_id'] ?? 0);
    if (!$userId) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        exit;
    }

    $stmt = $db->prepare("UPDATE users SET verification_status = 'approved', is_verified = 1 WHERE id = ?");
    $stmt->execute([$userId]);

    echo json_encode(['success' => true, 'message' => 'User verified and approved successfully!']);
    exit;
}

// 5. Reject / Suspend User (Farmer or Buyer)
if ($action === 'reject_user') {
    $userId = intval($_POST['user_id'] ?? 0);
    if (!$userId) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        exit;
    }

    $stmt = $db->prepare("UPDATE users SET verification_status = 'rejected', is_verified = 0 WHERE id = ?");
    $stmt->execute([$userId]);

    echo json_encode(['success' => true, 'message' => 'User marked as rejected/suspended.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid admin action']);
