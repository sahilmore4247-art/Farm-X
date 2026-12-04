<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

verifyCsrfRequest();

$currentUser = getCurrentUser($db);
if (!$currentUser) {
    echo json_encode(['success' => false, 'require_login' => true, 'message' => 'Please login to submit an offer']);
    exit;
}

$listingId = intval($_POST['listing_id'] ?? 0);
$offeredPrice = floatval($_POST['offered_price'] ?? 0);
$quantity = floatval($_POST['quantity'] ?? 0);
$unit = trim($_POST['unit'] ?? 'kg');
$note = trim($_POST['note'] ?? '');

if (!$listingId || $offeredPrice <= 0 || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Please provide valid price and quantity']);
    exit;
}

// Verify listing exists and derive authentic farmer_id from database
$lStmt = $db->prepare("SELECT id, farmer_id, unit FROM listings WHERE id = ?");
$lStmt->execute([$listingId]);
$listingRow = $lStmt->fetch();
if (!$listingRow) {
    echo json_encode(['success' => false, 'message' => 'Listing not found']);
    exit;
}
$farmerId = intval($listingRow['farmer_id']);
if ($farmerId === intval($currentUser['id'])) {
    echo json_encode(['success' => false, 'message' => 'You cannot make an offer on your own listing']);
    exit;
}

// 1. Record offer in offers table
$insertOffer = $db->prepare("
    INSERT INTO offers (listing_id, buyer_id, farmer_id, offered_price, quantity, unit, note, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
");
$insertOffer->execute([$listingId, $currentUser['id'], $farmerId, $offeredPrice, $quantity, $unit, $note]);
$offerId = $db->lastInsertId();

// 2. Ensure conversation exists
$checkConv = $db->prepare("
    SELECT id FROM conversations 
    WHERE farmer_id = ? AND buyer_id = ? AND (listing_id = ? OR listing_id IS NULL)
    LIMIT 1
");
$checkConv->execute([$farmerId, $currentUser['id'], $listingId]);
$conv = $checkConv->fetch();

if ($conv) {
    $convId = $conv['id'];
} else {
    $newConv = $db->prepare("
        INSERT INTO conversations (listing_id, farmer_id, buyer_id, last_message, last_message_at)
        VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)
    ");
    $newConv->execute([$listingId, $farmerId, $currentUser['id'], "New Offer: ₹{$offeredPrice}/{$unit}"]);
    $convId = $db->lastInsertId();
}

// 3. Post offer message into chat
$offerData = [
    'offer_id' => $offerId,
    'price' => $offeredPrice,
    'quantity' => $quantity,
    'unit' => $unit,
    'status' => 'pending'
];

$offerText = "🌾 Formal Offer Sent: ₹{$offeredPrice}/{$unit} for {$quantity} {$unit}." . (!empty($note) ? " Note: " . $note : "");

$msgStmt = $db->prepare("
    INSERT INTO messages (conversation_id, sender_id, message, message_type, offer_data)
    VALUES (?, ?, ?, 'offer', ?)
");
$msgStmt->execute([$convId, $currentUser['id'], $offerText, json_encode($offerData)]);

// Update conv last message
$upd = $db->prepare("UPDATE conversations SET last_message = ?, last_message_at = CURRENT_TIMESTAMP WHERE id = ?");
$upd->execute(["Offer: ₹{$offeredPrice}/{$unit} ({$quantity} {$unit})", $convId]);

echo json_encode([
    'success' => true,
    'conversation_id' => $convId,
    'message' => 'Offer sent to farmer successfully! Opening chat...'
]);
