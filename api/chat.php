<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$currentUser = getCurrentUser($db);
$action = $_GET['action'] ?? '';

if ($action === 'init_conversation') {
    if (!$currentUser) {
        echo json_encode(['success' => false, 'require_login' => true, 'message' => 'Please login to chat']);
        exit;
    }

    $listingId = intval($_POST['listing_id'] ?? 0);
    $farmerId = intval($_POST['farmer_id'] ?? 0);
    $buyerId = $currentUser['id'];

    if ($farmerId === $buyerId) {
        echo json_encode(['success' => false, 'message' => 'This is your own produce listing']);
        exit;
    }

    // Check if conversation already exists
    $stmt = $db->prepare("
        SELECT id FROM conversations 
        WHERE farmer_id = ? AND buyer_id = ? AND (listing_id = ? OR listing_id IS NULL)
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->execute([$farmerId, $buyerId, $listingId]);
    $conv = $stmt->fetch();

    if ($conv) {
        echo json_encode(['success' => true, 'conversation_id' => $conv['id']]);
        exit;
    }

    // Create new conversation
    $insert = $db->prepare("
        INSERT INTO conversations (listing_id, farmer_id, buyer_id, last_message, last_message_at)
        VALUES (?, ?, ?, 'Conversation started', CURRENT_TIMESTAMP)
    ");
    $insert->execute([$listingId ?: null, $farmerId, $buyerId]);
    $newId = $db->lastInsertId();

    // Send an initial system welcome greeting
    $welcome = $db->prepare("
        INSERT INTO messages (conversation_id, sender_id, message, message_type)
        VALUES (?, ?, 'Hello! I am interested in your produce. Is this available?', 'text')
    ");
    $welcome->execute([$newId, $buyerId]);

    echo json_encode(['success' => true, 'conversation_id' => $newId]);
    exit;
}

if ($action === 'fetch_messages') {
    $convId = intval($_GET['conversation_id'] ?? 0);
    $sinceId = intval($_GET['since_id'] ?? 0);

    if (!$convId) {
        echo json_encode(['success' => false, 'message' => 'Missing conversation id']);
        exit;
    }

    $stmt = $db->prepare("
        SELECT m.*, u.name as sender_name, u.avatar as sender_avatar
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.conversation_id = ? AND m.id > ?
        ORDER BY m.id ASC
    ");
    $stmt->execute([$convId, $sinceId]);
    $rows = $stmt->fetchAll();

    $myId = $currentUser ? $currentUser['id'] : 0;
    $messages = [];
    foreach ($rows as $r) {
        $messages[] = [
            'id' => $r['id'],
            'sender_id' => $r['sender_id'],
            'sender_name' => $r['sender_name'],
            'message' => $r['message'],
            'message_type' => $r['message_type'],
            'offer_data' => $r['offer_data'] ? json_decode($r['offer_data'], true) : null,
            'is_me' => ($r['sender_id'] == $myId),
            'time_formatted' => date('h:i A', strtotime($r['created_at']))
        ];
    }

    echo json_encode(['success' => true, 'messages' => $messages]);
    exit;
}

if ($action === 'send_message') {
    if (!$currentUser) {
        echo json_encode(['success' => false, 'message' => 'Please login to send message']);
        exit;
    }

    $convId = intval($_POST['conversation_id'] ?? 0);
    $text = trim($_POST['message'] ?? '');
    $type = $_POST['type'] ?? 'text';
    $offerData = $_POST['offer_data'] ?? null;

    if (!$convId || (empty($text) && empty($offerData))) {
        echo json_encode(['success' => false, 'message' => 'Empty message']);
        exit;
    }

    $stmt = $db->prepare("
        INSERT INTO messages (conversation_id, sender_id, message, message_type, offer_data)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $convId, 
        $currentUser['id'], 
        $text, 
        $type, 
        $offerData ? (is_string($offerData) ? $offerData : json_encode($offerData)) : null
    ]);
    $msgId = $db->lastInsertId();

    // Update conversation last message preview
    $updateConv = $db->prepare("
        UPDATE conversations 
        SET last_message = ?, last_message_at = CURRENT_TIMESTAMP
        WHERE id = ?
    ");
    $updateConv->execute([mb_substr($text, 0, 90), $convId]);

    echo json_encode([
        'success' => true,
        'message_item' => [
            'id' => $msgId,
            'sender_id' => $currentUser['id'],
            'sender_name' => $currentUser['name'],
            'message' => $text,
            'message_type' => $type,
            'offer_data' => $offerData ? (is_string($offerData) ? json_decode($offerData, true) : $offerData) : null,
            'is_me' => true,
            'time_formatted' => date('h:i A')
        ]
    ]);
    exit;
}

if ($action === 'respond_offer') {
    if (!$currentUser) {
        echo json_encode(['success' => false, 'message' => 'Please login']);
        exit;
    }

    $msgId = intval($_POST['message_id'] ?? 0);
    $status = $_POST['status'] ?? 'accepted'; // 'accepted' or 'rejected'

    $stmt = $db->prepare("SELECT * FROM messages WHERE id = ?");
    $stmt->execute([$msgId]);
    $msg = $stmt->fetch();

    if (!$msg || !$msg['offer_data']) {
        echo json_encode(['success' => false, 'message' => 'Offer not found']);
        exit;
    }

    $offer = json_decode($msg['offer_data'], true);
    $offer['status'] = $status;
    $updatedJson = json_encode($offer);

    $up = $db->prepare("UPDATE messages SET offer_data = ? WHERE id = ?");
    $up->execute([$updatedJson, $msgId]);

    // Send response notice message
    $replyText = ($status === 'accepted') 
        ? " Deal Accepted! I have agreed to ₹{$offer['price']}/{$offer['unit']} for {$offer['quantity']} {$offer['unit']}. Let's finalize the pickup/delivery."
        : " The offer of ₹{$offer['price']}/{$offer['unit']} was declined. Please propose an updated quotation or call.";

    $sysMsg = $db->prepare("
        INSERT INTO messages (conversation_id, sender_id, message, message_type)
        VALUES (?, ?, ?, 'text')
    ");
    $sysMsg->execute([$msg['conversation_id'], $currentUser['id'], $replyText]);

    echo json_encode(['success' => true, 'new_status' => $status]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action']);
