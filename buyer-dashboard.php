<?php
require_once __DIR__ . '/config.php';
$currentUser = getCurrentUser($db);

if (!$currentUser) {
    header("Location: login.php?msg=buyer_auth");
    exit;
}

$buyerId = $currentUser['id'];

// Fetch buyer's favorite crops
$favStmt = $db->prepare("
    SELECT l.*, u.name as farmer_name, u.farm_name, u.avatar as farmer_avatar, u.rating as farmer_rating
    FROM favorites f
    JOIN listings l ON f.listing_id = l.id
    JOIN users u ON l.farmer_id = u.id
    WHERE f.user_id = ?
    ORDER BY f.created_at DESC
");
$favStmt->execute([$buyerId]);
$favorites = $favStmt->fetchAll();

// Fetch buyer's submitted offers
$offerStmt = $db->prepare("
    SELECT o.*, l.title as crop_title, l.unit, u.name as farmer_name, u.farm_name, u.phone as farmer_phone
    FROM offers o
    JOIN listings l ON o.listing_id = l.id
    JOIN users u ON o.farmer_id = u.id
    WHERE o.buyer_id = ?
    ORDER BY o.created_at DESC
");
$offerStmt->execute([$buyerId]);
$myOffers = $offerStmt->fetchAll();

// Fetch buyer's chats
$chatStmt = $db->prepare("
    SELECT c.*, l.title as crop_title, u.name as farmer_name, u.farm_name, u.avatar as farmer_avatar
    FROM conversations c
    LEFT JOIN listings l ON c.listing_id = l.id
    JOIN users u ON c.farmer_id = u.id
    WHERE c.buyer_id = ?
    ORDER BY c.last_message_at DESC
");
$chatStmt->execute([$buyerId]);
$chats = $chatStmt->fetchAll();

$pageTitle = "Buyer Dashboard - Farm-X";
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top: 16px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <?php if (($currentUser['buyer_type'] ?? '') === 'bulk'): ?>
                    <span class="badge badge-amber" style="font-size: 0.8rem; padding: 4px 10px;">
                        <i class="fa-solid fa-truck-ramp-box"></i> Bulk Commercial Wholesaler
                    </span>
                    <?php if (!empty($currentUser['business_name'])): ?>
                        <span style="font-size: 0.85rem; font-weight: 700; color: var(--dark);"><?= htmlspecialchars($currentUser['business_name']) ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="badge badge-blue" style="font-size: 0.8rem; padding: 4px 10px;">
                        <i class="fa-solid fa-house-user"></i> Individual Household Buyer
                    </span>
                <?php endif; ?>
                <span style="font-size: 0.85rem; color: var(--muted);"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($currentUser['location'] ?: 'India') ?></span>
                <span class="badge badge-green" style="font-size: 0.72rem;"><i class="fa-solid fa-mobile-screen"></i> +91 <?= htmlspecialchars($currentUser['phone']) ?> (10-Digit Verified)</span>
            </div>
            <h1 style="font-size: 1.85rem; font-weight: 800; color: var(--dark); margin-top: 6px;">
                Hello, <?= htmlspecialchars($currentUser['name']) ?> 🛒
            </h1>
        </div>
        <div>
            <a href="index.php" class="btn btn-primary">
                <i class="fa-solid fa-magnifying-glass"></i> Browse More Farm Produce
            </a>
        </div>
    </div>

    <!-- Stats -->
    <div class="dashboard-grid">
        <div class="dash-card">
            <div class="dash-card-icon" style="background: #fee2e2; color: #ef4444;">
                <i class="fa-solid fa-heart"></i>
            </div>
            <div class="dash-card-info">
                <h4>Saved Favorite Crops</h4>
                <h2><?= count($favorites) ?></h2>
            </div>
        </div>

        <div class="dash-card">
            <div class="dash-card-icon" style="background: #e0f2fe; color: #0284c7;">
                <i class="fa-solid fa-comments"></i>
            </div>
            <div class="dash-card-info">
                <h4>Active Farmer Chats</h4>
                <h2><?= count($chats) ?></h2>
            </div>
        </div>

        <div class="dash-card">
            <div class="dash-card-icon" style="background: #fef3c7; color: #b45309;">
                <i class="fa-solid fa-handshake"></i>
            </div>
            <div class="dash-card-info">
                <h4>Price Offers Sent</h4>
                <h2><?= count($myOffers) ?></h2>
            </div>
        </div>
    </div>

    <!-- Active Farmer Conversations -->
    <div class="data-table-card" style="margin-bottom: 36px;">
        <div style="padding: 20px 24px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--dark);">My Messages with Farmers</h3>
            <a href="chat.php" class="btn btn-outline btn-sm">Open Full Messenger &rarr;</a>
        </div>

        <?php if (empty($chats)): ?>
            <div style="padding: 32px; text-align: center; color: var(--muted); font-size: 0.9rem;">
                No conversations yet. Visit any crop listing and click "Chat with Farmer"!
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Farmer</th>
                            <th>Produce Discussed</th>
                            <th>Last Message</th>
                            <th>Activity</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($chats as $ch): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <img src="<?= htmlspecialchars($ch['farmer_avatar'] ?: 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=100') ?>" alt="Farmer" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover;">
                                        <div>
                                            <div style="font-weight: 750; color: var(--dark);"><?= htmlspecialchars($ch['farmer_name']) ?></div>
                                            <div style="font-size: 0.75rem; color: var(--muted);"><?= htmlspecialchars($ch['farm_name'] ?: 'Verified Farm') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><strong><?= htmlspecialchars($ch['crop_title'] ?: 'Produce Inquiry') ?></strong></td>
                                <td style="color: var(--muted); max-width: 280px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <?= htmlspecialchars($ch['last_message'] ?: 'Conversation initiated') ?>
                                </td>
                                <td style="font-size: 0.8rem; color: var(--muted);"><?= date('d M, h:i A', strtotime($ch['last_message_at'])) ?></td>
                                <td style="text-align: right;">
                                    <a href="chat.php?id=<?= $ch['id'] ?>" class="btn btn-primary btn-sm">
                                        <i class="fa-solid fa-comments"></i> Resume Chat
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- My Favorite Crops -->
    <div style="margin-bottom: 48px;">
        <div class="section-header">
            <h3>Saved Favorite Produce (<?= count($favorites) ?>)</h3>
        </div>

        <?php if (empty($favorites)): ?>
            <div style="background: #ffffff; border-radius: var(--radius-lg); padding: 36px; text-align: center; color: var(--muted); border: 1px dashed var(--border-color);">
                <i class="fa-regular fa-heart" style="font-size: 2.2rem; margin-bottom: 8px; opacity: 0.4;"></i>
                <p>You haven't saved any crops to your favorites yet. Click the heart icon on any crop to bookmark it for later!</p>
            </div>
        <?php else: ?>
            <div class="produce-grid">
                <?php foreach ($favorites as $crop): 
                    $images = json_decode($crop['images'], true) ?: ['assets/images/hero-farm-harvest.jpg'];
                    $isOrg = stripos($crop['farming_type'], 'organic') !== false;
                ?>
                    <article class="botanical-card">
                        <div class="botanical-card-top">
                            <span class="pill-organic-tag <?= !$isOrg ? 'pill-natural-tag' : '' ?>">
                                <?= htmlspecialchars($isOrg ? 'ORGANIC' : strtoupper(explode(' ', $crop['farming_type'])[0])) ?>
                            </span>
                            <button type="button" class="botanical-fav-btn" style="color: #dc2626;" onclick="toggleFavorite(<?= $crop['id'] ?>, this)" title="Remove from Favorites">
                                <i class="fa-solid fa-heart"></i>
                            </button>
                        </div>
                        <a href="listing-detail.php?id=<?= $crop['id'] ?>" class="botanical-img-frame" style="display: block;">
                            <img src="<?= htmlspecialchars($images[0]) ?>" alt="<?= htmlspecialchars($crop['title']) ?>">
                        </a>
                        <div style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--primary-light); font-weight: 700; margin-bottom: 3px;">
                            <?= htmlspecialchars($crop['category']) ?> · <?= htmlspecialchars($crop['farm_name'] ?: $crop['farmer_name']) ?>
                        </div>
                        <h4 class="botanical-crop-title"><a href="listing-detail.php?id=<?= $crop['id'] ?>"><?= htmlspecialchars($crop['title']) ?></a></h4>
                        <div class="botanical-divider"></div>
                        <div class="botanical-footer-row">
                            <div class="botanical-price">
                                <span class="botanical-price-num">₹<?= number_format($crop['price_per_unit'], 0) ?></span>
                                <span class="botanical-price-unit">/ <?= htmlspecialchars($crop['unit']) ?></span>
                            </div>
                            <div class="botanical-action-btns">
                                <button type="button" class="btn-circle-chat" onclick="startChatWithFarmer(<?= $crop['id'] ?>, <?= $crop['farmer_id'] ?>)" title="Chat with Farmer">
                                    <i class="fa-regular fa-comment-dots"></i>
                                </button>
                                <a href="listing-detail.php?id=<?= $crop['id'] ?>" class="btn-circle-plus" title="View Crop">
                                    <i class="fa-solid fa-plus"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
