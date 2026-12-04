<?php
require_once __DIR__ . '/config.php';
$currentUser = getCurrentUser($db);

if (!$currentUser) {
    // If not logged in, auto-suggest or redirect to login
    header("Location: login.php?msg=chat_auth");
    exit;
}

$myId = $currentUser['id'];
$activeConvId = intval($_GET['id'] ?? 0);

// Fetch all conversations for current user
$convsStmt = $db->prepare("
    SELECT c.*,
           l.title as crop_title, l.price_per_unit, l.unit, l.images as crop_images,
           farmer.id as f_id, farmer.name as farmer_name, farmer.avatar as farmer_avatar, farmer.farm_name, farmer.phone as farmer_phone,
           buyer.id as b_id, buyer.name as buyer_name, buyer.avatar as buyer_avatar, buyer.phone as buyer_phone
    FROM conversations c
    LEFT JOIN listings l ON c.listing_id = l.id
    JOIN users farmer ON c.farmer_id = farmer.id
    JOIN users buyer ON c.buyer_id = buyer.id
    WHERE c.farmer_id = ? OR c.buyer_id = ?
    ORDER BY c.last_message_at DESC
");
$convsStmt->execute([$myId, $myId]);
$conversations = $convsStmt->fetchAll();

// If no conversation id specified, default to the first one
if (!$activeConvId && !empty($conversations)) {
    $activeConvId = $conversations[0]['id'];
}

// Fetch active conversation details
$activeConv = null;
foreach ($conversations as $c) {
    if ($c['id'] == $activeConvId) {
        $activeConv = $c;
        break;
    }
}

// Fetch messages for active conversation
$messages = [];
if ($activeConv) {
    // Mark messages as read
    $markRead = $db->prepare("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id != ?");
    $markRead->execute([$activeConvId, $myId]);

    $msgStmt = $db->prepare("
        SELECT m.*, u.name as sender_name, u.avatar as sender_avatar
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.conversation_id = ?
        ORDER BY m.id ASC
    ");
    $msgStmt->execute([$activeConvId]);
    $messages = $msgStmt->fetchAll();
}

$pageTitle = "Direct Chat & Negotiation - Farm-X";
require_once __DIR__ . '/includes/header.php';

// Figure out other user
$otherUser = null;
if ($activeConv) {
    if ($myId == $activeConv['farmer_id']) {
        $otherUser = [
            'id' => $activeConv['b_id'],
            'name' => $activeConv['buyer_name'],
            'avatar' => $activeConv['buyer_avatar'],
            'role' => 'Buyer',
            'phone' => $activeConv['buyer_phone']
        ];
    } else {
        $otherUser = [
            'id' => $activeConv['f_id'],
            'name' => $activeConv['farmer_name'],
            'avatar' => $activeConv['farmer_avatar'],
            'role' => 'Farmer (' . ($activeConv['farm_name'] ?: 'Verified Farm') . ')',
            'phone' => $activeConv['farmer_phone']
        ];
    }
}
?>

<div class="container" style="padding-top: 16px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        <div>
            <h1 style="font-size: 1.6rem; font-weight: 800; color: var(--dark); margin-bottom: 2px;">
                <i class="fa-solid fa-comments" style="color: var(--primary);"></i> Farm Direct Messenger
            </h1>
            <p style="font-size: 0.86rem; color: var(--muted);">Direct communication, freshness confirmation, and price negotiation between farmer and buyer</p>
        </div>
        <div style="display: flex; gap: 8px;">
            <span class="badge badge-green"><i class="fa-solid fa-circle" style="font-size: 0.5rem;"></i> Live System Active</span>
        </div>
    </div>

    <!-- Chat Container -->
    <div class="chat-page-container">
        <!-- Sidebar: Conversations List -->
        <div class="chat-sidebar">
            <div class="chat-sidebar-header">
                <strong style="font-size: 0.95rem; color: var(--dark);">Conversations (<?= count($conversations) ?>)</strong>
                <a href="index.php" class="btn btn-outline btn-sm" title="Find more produce"><i class="fa-solid fa-plus"></i></a>
            </div>

            <div class="chat-conversations-list">
                <?php if (empty($conversations)): ?>
                    <div style="padding: 32px 16px; text-align: center; color: var(--muted); font-size: 0.88rem;">
                        <i class="fa-regular fa-comment-dots" style="font-size: 2.2rem; margin-bottom: 8px; display: block; opacity: 0.5;"></i>
                        No conversations yet.<br>
                        Browse crops on marketplace and click "Chat with Farmer"!
                    </div>
                <?php else: ?>
                    <?php foreach ($conversations as $cv): 
                        $isCurrent = ($cv['id'] == $activeConvId);
                        $partnerName = ($myId == $cv['farmer_id']) ? $cv['buyer_name'] : $cv['farmer_name'];
                        $partnerAvatar = ($myId == $cv['farmer_id']) ? $cv['buyer_avatar'] : $cv['farmer_avatar'];
                        $cropImgs = json_decode($cv['crop_images'], true) ?: [];
                        $cropThumb = !empty($cropImgs) ? $cropImgs[0] : null;
                    ?>
                        <a href="chat.php?id=<?= $cv['id'] ?>" class="chat-conversation-item <?= $isCurrent ? 'active' : '' ?>">
                            <div class="conv-avatar-wrapper">
                                <img src="<?= htmlspecialchars($partnerAvatar ?: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100') ?>" alt="User" class="conv-avatar">
                                <?php if ($cropThumb): ?>
                                    <img src="<?= htmlspecialchars($cropThumb) ?>" alt="Crop" class="conv-crop-thumb">
                                <?php endif; ?>
                            </div>
                            <div class="conv-details">
                                <div class="conv-name-row">
                                    <div class="conv-name"><?= htmlspecialchars($partnerName) ?></div>
                                    <div class="conv-time"><?= date('H:i', strtotime($cv['last_message_at'])) ?></div>
                                </div>
                                <?php if (!empty($cv['crop_title'])): ?>
                                    <div class="conv-crop-title">🌾 <?= htmlspecialchars($cv['crop_title']) ?></div>
                                <?php endif; ?>
                                <div class="conv-last-msg"><?= htmlspecialchars($cv['last_message'] ?: 'Conversation initiated') ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Main Chat Area -->
        <div class="chat-main">
            <?php if ($activeConv && $otherUser): ?>
                <input type="hidden" id="activeConversationId" value="<?= $activeConv['id'] ?>">

                <!-- Chat Header -->
                <div class="chat-header">
                    <div class="chat-header-user">
                        <img src="<?= htmlspecialchars($otherUser['avatar'] ?: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100') ?>" alt="User" style="width: 42px; height: 42px; border-radius: 50%; object-fit: cover;">
                        <div>
                            <div style="font-weight: 750; font-size: 0.95rem; color: var(--dark); display: flex; align-items: center; gap: 6px;">
                                <?= htmlspecialchars($otherUser['name']) ?>
                                <span class="badge badge-green" style="font-size: 0.65rem;">Online</span>
                            </div>
                            <div style="font-size: 0.78rem; color: var(--muted);"><?= htmlspecialchars($otherUser['role']) ?></div>
                        </div>
                    </div>

                    <!-- Crop Reference Banner -->
                    <?php if (!empty($activeConv['crop_title'])): ?>
                        <div class="chat-crop-banner">
                            <span style="font-size: 1.1rem;">🌾</span>
                            <div>
                                <div style="font-weight: 700; color: var(--primary-dark); font-size: 0.82rem;">
                                    Discussing: <?= htmlspecialchars($activeConv['crop_title']) ?>
                                </div>
                                <div style="font-size: 0.75rem; color: var(--slate);">
                                    Price: <strong>₹<?= $activeConv['price_per_unit'] ?>/<?= $activeConv['unit'] ?></strong>
                                    <a href="listing-detail.php?id=<?= $activeConv['listing_id'] ?>" target="_blank" style="margin-left: 6px; color: var(--primary); text-decoration: underline;">View Crop</a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div>
                        <?php if (!empty($otherUser['phone'])): ?>
                            <a href="tel:<?= htmlspecialchars($otherUser['phone']) ?>" class="btn btn-outline btn-sm" title="Call directly">
                                <i class="fa-solid fa-phone"></i> Call
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Messages Scroll Area -->
                <?php 
                $lastMsgId = 0;
                if (!empty($messages)) {
                    $lastMsgId = end($messages)['id'];
                }
                ?>
                <div class="chat-messages-scroll" id="chatMessagesScroll" data-last-id="<?= $lastMsgId ?>">
                    <?php foreach ($messages as $m): 
                        $isMe = ($m['sender_id'] == $myId);
                        $offerData = !empty($m['offer_data']) ? json_decode($m['offer_data'], true) : null;
                    ?>
                        <div class="chat-bubble-row <?= $isMe ? 'sent' : 'received' ?>" id="msg-<?= $m['id'] ?>">
                            <div class="chat-bubble">
                                <div><?= htmlspecialchars($m['message']) ?></div>
                                
                                <?php if ($m['message_type'] === 'offer' && $offerData): ?>
                                    <div class="chat-offer-card">
                                        <div class="chat-offer-header">
                                            <span>🌾 Negotiation Offer</span>
                                            <span class="badge <?= ($offerData['status'] === 'accepted') ? 'badge-green' : (($offerData['status'] === 'rejected') ? 'badge-amber' : 'badge-blue') ?>">
                                                <?= ucfirst($offerData['status'] ?? 'Pending') ?>
                                            </span>
                                        </div>
                                        <div class="chat-offer-price">
                                            ₹<?= number_format($offerData['price'], 2) ?>
                                            <span style="font-size: 0.8rem; font-weight: normal; color: var(--muted);">/ <?= htmlspecialchars($offerData['unit'] ?? 'kg') ?></span>
                                        </div>
                                        <div style="font-size: 0.85rem; color: var(--slate); margin-bottom: 6px;">
                                            Proposed Quantity: <strong><?= $offerData['quantity'] ?> <?= htmlspecialchars($offerData['unit'] ?? 'kg') ?></strong>
                                        </div>
                                        <div style="font-size: 0.82rem; color: var(--muted);">
                                            Estimated Total: <strong>₹<?= number_format($offerData['price'] * $offerData['quantity'], 2) ?></strong>
                                        </div>

                                        <?php if (!$isMe && ($offerData['status'] ?? 'pending') === 'pending'): ?>
                                            <div class="chat-offer-actions">
                                                <button type="button" class="btn btn-primary btn-sm" onclick="respondToOffer(<?= $m['id'] ?>, 'accepted')">
                                                    <i class="fa-solid fa-check"></i> Accept Offer
                                                </button>
                                                <button type="button" class="btn btn-outline btn-sm" onclick="respondToOffer(<?= $m['id'] ?>, 'rejected')">
                                                    <i class="fa-solid fa-xmark"></i> Decline
                                                </button>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="chat-time"><?= date('h:i A', strtotime($m['created_at'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Chat Input Area -->
                <div class="chat-input-area">
                    <!-- Quick Reply Chips -->
                    <div class="chat-quick-replies">
                        <span class="quick-chip">🌱 Is this 100% organic?</span>
                        <span class="quick-chip">📅 When was this harvested?</span>
                        <span class="quick-chip">🚚 Can you arrange transport/dispatch?</span>
                        <span class="quick-chip">📦 What packing bags do you use?</span>
                        <span class="quick-chip">🌾 Can I get a 2kg sample?</span>
                    </div>

                    <!-- Input Form -->
                    <form id="chatMessageForm" class="chat-form">
                        <input type="text" id="chatMessageInput" class="chat-input" placeholder="Type your message, question on quality, or delivery terms..." autocomplete="off" required>
                        <button type="submit" class="btn btn-primary" style="border-radius: var(--radius-lg); padding: 12px 20px;">
                            <i class="fa-solid fa-paper-plane"></i> Send
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; color: var(--muted); padding: 40px; text-align: center;">
                    <div style="font-size: 3rem; margin-bottom: 12px;">💬</div>
                    <h3 style="font-size: 1.25rem; font-weight: 750; color: var(--dark); margin-bottom: 6px;">Select a conversation to start chatting</h3>
                    <p style="font-size: 0.9rem; max-width: 420px; margin-bottom: 20px;">Direct messages allow farmers and buyers to coordinate harvest freshness, pickup, and bulk grain negotiations.</p>
                    <a href="index.php" class="btn btn-primary btn-sm"><i class="fa-solid fa-basket-shopping"></i> Browse Produce</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
