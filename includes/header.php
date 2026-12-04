<?php
require_once __DIR__ . '/../config.php';
$currentUser = getCurrentUser($db);

// Count unread messages for logged in user
$unreadCount = 0;
$favCount = 0;
if ($currentUser) {
    $unreadStmt = $db->prepare("
        SELECT COUNT(m.id) FROM messages m
        JOIN conversations c ON m.conversation_id = c.id
        WHERE (c.farmer_id = ? OR c.buyer_id = ?)
          AND m.sender_id != ?
          AND m.is_read = 0
    ");
    $unreadStmt->execute([$currentUser['id'], $currentUser['id'], $currentUser['id']]);
    $unreadCount = $unreadStmt->fetchColumn() ?: 0;

    $favStmt = $db->prepare("SELECT COUNT(*) FROM favorites WHERE user_id = ?");
    $favStmt->execute([$currentUser['id']]);
    $favCount = $favStmt->fetchColumn() ?: 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? APP_NAME . ' - ' . APP_TAGLINE) ?></title>
    <meta name="csrf-token" content="<?= htmlspecialchars(getCsrfToken()) ?>">
    <script>
    (function() {
        const origFetch = window.fetch;
        window.fetch = function(input, init) {
            init = init || {};
            const method = (init.method || 'GET').toUpperCase();
            const url = typeof input === 'string' ? input : (input && input.url) || '';
            if (method !== 'GET' && !url.startsWith('http://') && !url.startsWith('https://')) {
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) {
                    const headers = new Headers(init.headers || {});
                    if (!headers.has('X-CSRF-Token')) {
                        headers.set('X-CSRF-Token', meta.getAttribute('content'));
                    }
                    init.headers = headers;
                }
            }
            return origFetch.call(this, input, init);
        };
    })();
    </script>
    <!-- Editorial Serif + Modern Geometric Sans Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=3.0">
</head>
<body>

<!-- Subtle Top Botanical Demo Role Bar -->
<div class="demo-banner">
    <div class="demo-banner-inner">
        <div class="demo-left">
            <span class="demo-dot"></span>
            <span>
                <?= $currentUser 
                    ? "Active Session: <strong>" . htmlspecialchars($currentUser['name']) . "</strong> (" . ucfirst($currentUser['role']) . ($currentUser['role'] === 'buyer' ? ' · ' . ucfirst($currentUser['buyer_type'] ?? 'individual') : '') . ")" 
                    : "Welcome to Farm-X — Explore directly as Guest or switch roles:" ?>
            </span>
        </div>
        <div class="demo-actions">
            <span class="demo-switch-label">Quick Switch:</span>
            <button class="demo-btn <?= ($currentUser && $currentUser['role'] === 'admin') ? 'active' : '' ?>" onclick="switchDemoUser('admin')">
                <i class="fa-solid fa-shield-halved"></i> Admin
            </button>
            <button class="demo-btn <?= ($currentUser && $currentUser['role'] === 'farmer') ? 'active' : '' ?>" onclick="switchDemoUser('farmer')">
                <i class="fa-solid fa-wheat-awn"></i> Farmer
            </button>
            <button class="demo-btn <?= ($currentUser && $currentUser['role'] === 'buyer' && ($currentUser['buyer_type'] ?? 'individual') === 'individual') ? 'active' : '' ?>" onclick="switchDemoUser('buyer')">
                <i class="fa-solid fa-house-user"></i> Individual Buyer
            </button>
            <button class="demo-btn <?= ($currentUser && $currentUser['role'] === 'buyer' && ($currentUser['buyer_type'] ?? '') === 'bulk') ? 'active' : '' ?>" onclick="switchDemoUser('bulk_buyer')">
                <i class="fa-solid fa-truck-ramp-box"></i> Bulk Buyer
            </button>
            <?php if ($currentUser): ?>
                <a href="logout.php" class="demo-btn demo-btn-logout">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i> Sign Out
                </a>
            <?php else: ?>
                <a href="login.php" class="demo-btn">
                    <i class="fa-solid fa-user-lock"></i> Sign In
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Main Botanical Luxury Navbar -->
<header class="navbar">
    <div class="nav-container">
        <!-- Brand Logo -->
        <a href="index.php" class="brand-link">
            <div class="brand-emblem">
                <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" width="32" height="32">
                    <path d="M18 31C18 31 7 25.5 7 15C7 8.5 13 5 18 5C23 5 29 8.5 29 15C29 25.5 18 31 18 31Z" fill="#2A4824" fill-opacity="0.12"/>
                    <path d="M18 30C18 30 9.5 24 9.5 15.5C9.5 10.5 14 7 18 7C22 7 26.5 10.5 26.5 15.5C26.5 24 18 30 18 30Z" stroke="#2A4824" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M18 30V13" stroke="#2A4824" stroke-width="1.8" stroke-linecap="round"/>
                    <path d="M18 22L22.5 17.5" stroke="#2A4824" stroke-width="1.6" stroke-linecap="round"/>
                    <path d="M18 18L13.5 14" stroke="#2A4824" stroke-width="1.6" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="brand-text">
                <h1>FARM<span>-X</span></h1>
                <p>FROM OUR FARMS TO YOUR HOME</p>
            </div>
        </a>

        <!-- Center Navigation Links -->
        <nav class="nav-center">
            <ul class="nav-links">
                <li><a href="index.php#marketplace" class="<?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : '' ?>">Shop Yields <i class="fa-solid fa-chevron-down" style="font-size: 0.65rem; opacity: 0.7;"></i></a></li>
                <li><a href="farmers.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'farmers.php') ? 'active' : '' ?>">Our Farms</a></li>
                <li><a href="index.php#categoriesSection">Categories</a></li>
                <li>
                    <a href="chat.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'chat.php') ? 'active' : '' ?>">
                        Farmer Chat
                        <?php if ($unreadCount > 0): ?>
                            <span class="nav-pill-count"><?= $unreadCount ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li><a href="admin.php" class="<?= (basename($_SERVER['PHP_SELF']) == 'admin.php') ? 'active' : '' ?>">Admin Portal</a></li>
            </ul>
        </nav>

        <!-- Right Utility Actions -->
        <div class="nav-actions">
            <a href="index.php#marketplace" class="nav-icon-btn" title="Search Crops" onclick="setTimeout(() => document.getElementById('filterSearch')?.focus(), 300);">
                <i class="fa-solid fa-magnifying-glass"></i>
            </a>

            <?php if ($currentUser): ?>
                <a href="<?= $currentUser['role'] === 'farmer' ? 'farmer-dashboard.php' : ($currentUser['role'] === 'admin' ? 'admin.php' : 'buyer-dashboard.php') ?>" class="nav-icon-btn" title="Saved / Dashboard">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <?php if ($favCount > 0 && $currentUser['role'] === 'buyer'): ?>
                        <span class="icon-badge"><?= $favCount ?></span>
                    <?php elseif ($unreadCount > 0): ?>
                        <span class="icon-badge"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </a>

                <?php if ($currentUser['role'] === 'farmer'): ?>
                    <a href="farmer-dashboard.php" class="btn btn-primary btn-sm nav-cta-btn">
                        <i class="fa-solid fa-plus"></i> List Yield
                    </a>
                <?php endif; ?>

                <!-- Minimal User Profile Pill -->
                <div class="user-menu-pill" id="userMenuPill">
                    <img src="<?= htmlspecialchars($currentUser['avatar'] ?: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100') ?>" alt="Avatar" class="user-menu-avatar">
                    <div class="user-info-text">
                        <div class="user-info-name"><?= htmlspecialchars($currentUser['name']) ?></div>
                        <div class="user-info-role">
                            <?php 
                            if ($currentUser['role'] === 'admin') {
                                echo 'System Admin';
                            } elseif ($currentUser['role'] === 'farmer') {
                                echo htmlspecialchars($currentUser['farm_name'] ?: 'Verified Farmer');
                            } elseif (($currentUser['buyer_type'] ?? '') === 'bulk') {
                                echo 'Bulk Wholesaler';
                            } else {
                                echo 'Individual Buyer';
                            }
                            ?>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-down" style="font-size: 0.7rem; color: var(--muted); margin-left: 2px;"></i>

                    <div class="dropdown-menu" id="userDropdownMenu">
                        <?php if ($currentUser['role'] === 'admin'): ?>
                            <a href="admin.php"><i class="fa-solid fa-shield-halved"></i> Admin Approval Portal</a>
                            <a href="admin.php#cropsTab"><i class="fa-solid fa-wheat-awn"></i> Yield Approvals</a>
                            <a href="admin.php#buyersTab"><i class="fa-solid fa-users"></i> Buyer Verifications</a>
                        <?php elseif ($currentUser['role'] === 'farmer'): ?>
                            <a href="farmer-dashboard.php"><i class="fa-solid fa-chart-line"></i> Farmer Dashboard</a>
                            <a href="farmer-dashboard.php#myListings"><i class="fa-solid fa-boxes-stacked"></i> My Crop Listings</a>
                            <a href="chat.php"><i class="fa-solid fa-comment-dots"></i> Buyer Inquiries</a>
                        <?php else: ?>
                            <a href="buyer-dashboard.php"><i class="fa-solid fa-heart"></i> Saved & Orders</a>
                            <a href="chat.php"><i class="fa-solid fa-comments"></i> Farmer Chats</a>
                        <?php endif; ?>
                        <div class="dropdown-divider"></div>
                        <a href="logout.php" style="color: #b91c1c;"><i class="fa-solid fa-arrow-right-from-bracket"></i> Sign Out</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="nav-icon-btn" title="Sign In">
                    <i class="fa-regular fa-user"></i>
                </a>
                <a href="register.php?role=farmer" class="btn btn-primary btn-sm nav-cta-btn">
                    Join as Farmer
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="main-content">
