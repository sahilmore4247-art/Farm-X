<?php
$pageTitle = "Farm-X - Freshness You Can See | Direct Farm-to-Buyer Marketplace";
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/header.php';

// Fetch distinct categories
$categories = ['All', 'Grains', 'Vegetables', 'Fruits', 'Pulses', 'Spices'];

// Fetch only APPROVED active listings with farmer details for marketplace
$stmt = $db->query("
    SELECT l.*, u.name as farmer_name, u.farm_name, u.avatar as farmer_avatar, u.rating as farmer_rating, u.reviews_count as farmer_reviews, u.phone as farmer_phone
    FROM listings l
    JOIN users u ON l.farmer_id = u.id
    WHERE (l.approval_status = 'approved' OR l.approval_status IS NULL)
    ORDER BY l.featured DESC, l.created_at DESC
");
$allListings = $stmt->fetchAll();

// Helper to compute deterministic realistic freshness score (91% - 99%) based on harvest date & shelf life
function computeFreshnessScore($harvestDate, $shelfLifeDays) {
    if (empty($harvestDate)) return 96;
    $daysOld = max(0, (int) round((time() - strtotime($harvestDate)) / 86400));
    $shelf = max(7, (int) ($shelfLifeDays ?: 30));
    $ratio = min(1, $daysOld / max(1, $shelf));
    $score = (int) round(99 - ($ratio * 8));
    return max(88, min(99, $score));
}

// Count category counts for visual cards
$catCounts = [];
foreach ($allListings as $item) {
    $c = $item['category'];
    $catCounts[$c] = ($catCounts[$c] ?? 0) + 1;
}

// Fetch summary metrics
$totalFarmers = $db->query("SELECT COUNT(*) FROM users WHERE role = 'farmer'")->fetchColumn() ?: 0;
$totalApprovedListings = count($allListings);
$totalQuantity = $db->query("SELECT SUM(quantity) FROM listings WHERE approval_status = 'approved' OR approval_status IS NULL")->fetchColumn() ?: 0;

// Check user favorites if logged in
$userFavIds = [];
if ($currentUser) {
    $fStmt = $db->prepare("SELECT listing_id FROM favorites WHERE user_id = ?");
    $fStmt->execute([$currentUser['id']]);
    $userFavIds = $fStmt->fetchAll(PDO::FETCH_COLUMN);
}

// URL category preset if clicked from footer
$presetCategory = $_GET['category'] ?? 'All';
?>

<div class="container">
    <!-- ===================================================================
         SIGNATURE EDITORIAL HERO + OVERLAPPING 4-CARD CAROUSEL
         =================================================================== -->
    <section class="editorial-hero-shell">
        <!-- Left Editorial Story Column -->
        <aside class="editorial-left-col">
            <div>
                <div class="editorial-index-row">
                    <span class="editorial-index-num">01</span>
                    <span class="editorial-index-line"></span>
                    <span>Direct Harvest</span>
                </div>

                <h2 class="editorial-serif-heading">
                    Freshness<br>You Can <span>See.</span>
                </h2>

                <div class="editorial-wheat-divider">
                    <span class="line"></span>
                    <i class="fa-solid fa-wheat-awn"></i>
                    <span class="line"></span>
                </div>

                <p class="editorial-copy">
                    We bring you handpicked, unadulterated grains, crisp vegetables, and orchard fruits sourced directly from verified farms. Know who grew it, chat directly, and get fair farm-gate rates.
                </p>

                <div class="editorial-pillars-row">
                    <div class="editorial-pillar-item">
                        <div class="editorial-pillar-icon"><i class="fa-solid fa-seedling"></i></div>
                        <div class="editorial-pillar-val">100%</div>
                        <div class="editorial-pillar-lbl">Direct Farm</div>
                    </div>
                    <div class="editorial-pillar-item">
                        <div class="editorial-pillar-icon"><i class="fa-solid fa-warehouse"></i></div>
                        <div class="editorial-pillar-val"><?= $totalFarmers ?>+</div>
                        <div class="editorial-pillar-lbl">Verified Farms</div>
                    </div>
                    <div class="editorial-pillar-item">
                        <div class="editorial-pillar-icon"><i class="fa-solid fa-comments"></i></div>
                        <div class="editorial-pillar-val">0%</div>
                        <div class="editorial-pillar-lbl">Middlemen</div>
                    </div>
                </div>
            </div>

            <!-- Delicate Botanical Stem SVG Line Art -->
            <div class="editorial-botanical-art">
                <svg viewBox="0 0 220 130" fill="none" xmlns="http://www.w3.org/2000/svg" width="185">
                    <path d="M12 122C42 96 86 64 152 24" stroke="#788074" stroke-width="1.3" stroke-linecap="round"/>
                    <path d="M46 95C34 74 44 52 62 46C64 68 58 84 46 95Z" stroke="#788074" stroke-width="1.1"/>
                    <path d="M52 91C74 88 92 98 96 112C76 114 60 105 52 91Z" stroke="#788074" stroke-width="1.1"/>
                    <path d="M88 66C77 48 86 28 104 22C106 42 100 57 88 66Z" stroke="#788074" stroke-width="1.1"/>
                    <path d="M94 63C116 61 132 70 136 84C116 86 102 78 94 63Z" stroke="#788074" stroke-width="1.1"/>
                    <path d="M127 40C119 25 127 10 142 6C143 22 138 34 127 40Z" stroke="#788074" stroke-width="1.1"/>
                    <path d="M152 24C162 12 178 10 192 14C184 28 168 30 152 24Z" stroke="#788074" stroke-width="1.1"/>
                </svg>
            </div>
        </aside>

        <!-- Right Framed Showcase Canvas + Overlapping Produce Carousel -->
        <div class="hero-window-frame">
            <div class="hero-banner-canvas" style="background-image: url('assets/images/hero-farm-harvest.jpg');">
                <div class="hero-banner-overlay"></div>
                <div class="hero-banner-content">
                    <div class="hero-eyebrow">HANDPICKED. ORGANIC. ALWAYS FRESH.</div>
                    <h1 class="hero-headline">
                        Straight from the farm.<br>
                        Naturally yours.
                    </h1>
                    <div class="hero-btn-group">
                        <a href="#marketplace" class="btn-botanical-cta">
                            SHOP ALL YIELDS <i class="fa-solid fa-arrow-right"></i>
                        </a>
                        <?php if ($currentUser && $currentUser['role'] === 'farmer'): ?>
                            <a href="farmer-dashboard.php" class="btn-botanical-secondary">
                                <i class="fa-solid fa-plus"></i> List Your Harvest
                            </a>
                        <?php else: ?>
                            <a href="register.php?role=farmer" class="btn-botanical-secondary">
                                <i class="fa-solid fa-tractor"></i> Sell Your Harvest
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Overlapping 4-Card Carousel -->
            <div class="hero-carousel-section">
                <button type="button" class="carousel-arrow-btn prev" id="heroPrevBtn" aria-label="Previous yields">
                    <i class="fa-solid fa-arrow-left"></i>
                </button>
                <button type="button" class="carousel-arrow-btn next" id="heroNextBtn" aria-label="Next yields">
                    <i class="fa-solid fa-arrow-right"></i>
                </button>

                <div class="hero-carousel-track" id="heroCarouselTrack">
                    <?php foreach ($allListings as $idx => $crop):
                        $images = json_decode($crop['images'], true) ?: ['assets/images/hero-farm-harvest.jpg'];
                        $coverImg = $images[0];
                        $freshnessScore = computeFreshnessScore($crop['harvest_date'], $crop['shelf_life_days']);
                        $harvestStr = !empty($crop['harvest_date']) ? date('M d, Y', strtotime($crop['harvest_date'])) : 'This Week';
                        $isOrganic = stripos($crop['farming_type'], 'organic') !== false;
                        $badgeText = $isOrganic ? 'ORGANIC' : strtoupper(explode(' ', $crop['farming_type'])[0]);
                        $isFav = in_array($crop['id'], $userFavIds);
                    ?>
                        <article class="botanical-card hero-slide-item" data-slide-index="<?= $idx ?>" style="<?= $idx >= 4 ? 'display: none;' : '' ?>">
                            <div class="botanical-card-top">
                                <span class="pill-organic-tag <?= !$isOrganic ? 'pill-natural-tag' : '' ?>">
                                    <?= htmlspecialchars($badgeText) ?>
                                </span>
                                <button type="button" class="botanical-fav-btn" title="Save to Favorites" onclick="toggleFavorite(<?= $crop['id'] ?>, this)" style="<?= $isFav ? 'color: #dc2626;' : '' ?>">
                                    <i class="<?= $isFav ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                                </button>
                            </div>

                            <a href="listing-detail.php?id=<?= $crop['id'] ?>" class="botanical-img-frame" style="display: block;">
                                <img src="<?= htmlspecialchars($coverImg) ?>" alt="<?= htmlspecialchars($crop['title']) ?>" loading="lazy">
                            </a>

                            <h3 class="botanical-crop-title">
                                <a href="listing-detail.php?id=<?= $crop['id'] ?>">
                                    <?= htmlspecialchars(mb_strimwidth($crop['title'], 0, 34, '…')) ?>
                                </a>
                            </h3>

                            <div class="botanical-meta-line">
                                <i class="fa-solid fa-warehouse"></i>
                                <span><?= htmlspecialchars($crop['farm_name'] ?: $crop['farmer_name']) ?></span>
                            </div>
                            <div class="botanical-meta-line">
                                <i class="fa-regular fa-calendar"></i>
                                <span>Harvested: <?= $harvestStr ?></span>
                            </div>

                            <div class="botanical-divider"></div>

                            <div class="botanical-score-row">
                                <span class="botanical-score-label">Freshness Score</span>
                                <span class="botanical-score-val"><?= $freshnessScore ?>%</span>
                            </div>

                            <div class="botanical-divider"></div>

                            <div class="botanical-footer-row">
                                <div class="botanical-price">
                                    <span class="botanical-price-num">₹<?= number_format($crop['price_per_unit'], 0) ?></span>
                                    <span class="botanical-price-unit">/ <?= htmlspecialchars($crop['unit']) ?></span>
                                </div>
                                <div class="botanical-action-btns">
                                    <button type="button" class="btn-circle-chat" title="Chat directly with farmer" onclick="startChatWithFarmer(<?= $crop['id'] ?>, <?= $crop['farmer_id'] ?>)">
                                        <i class="fa-regular fa-comment-dots"></i>
                                    </button>
                                    <a href="listing-detail.php?id=<?= $crop['id'] ?>" class="btn-circle-plus" title="View Crop & Order">
                                        <i class="fa-solid fa-plus"></i>
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ===================================================================
         4-CARD TRUST PILLAR STRIP (Matching Bottom Strip of Reference)
         =================================================================== -->
    <section class="trust-strip-grid">
        <div class="trust-feature-card">
            <img src="assets/images/trust-pesticide-free.jpg" alt="Pesticide Free" class="trust-bg-photo">
            <div class="trust-card-content">
                <div class="trust-circle-icon"><i class="fa-solid fa-leaf"></i></div>
                <h4>Pesticide Free</h4>
                <p>Grown naturally without harmful chemicals by verified farmers.</p>
            </div>
        </div>

        <div class="trust-feature-card">
            <img src="assets/images/trust-peak-freshness.jpg" alt="Peak Freshness" class="trust-bg-photo">
            <div class="trust-card-content">
                <div class="trust-circle-icon"><i class="fa-regular fa-clock"></i></div>
                <h4>Peak Freshness</h4>
                <p>Harvested at the right time with verified harvest date stamps.</p>
            </div>
        </div>

        <div class="trust-feature-card">
            <img src="assets/images/trust-direct-delivery.jpg" alt="Direct Logistics" class="trust-bg-photo">
            <div class="trust-card-content">
                <div class="trust-circle-icon"><i class="fa-solid fa-comments"></i></div>
                <h4>Direct Farm Chat</h4>
                <p>Talk directly with growers to confirm quality & dispatch terms.</p>
            </div>
        </div>

        <div class="trust-feature-card">
            <img src="assets/images/trust-eco-box.jpg" alt="Sustainable Packaging" class="trust-bg-photo">
            <div class="trust-card-content">
                <div class="trust-circle-icon"><i class="fa-solid fa-box-open"></i></div>
                <h4>Individual & Bulk</h4>
                <p>Flexible home bags (5kg) up to commercial metric-ton orders.</p>
            </div>
        </div>
    </section>

    <!-- ===================================================================
         DAILY APMC MANDI RATES TICKER
         =================================================================== -->
    <div class="mandi-ticker-section">
        <div class="ticker-badge-label">
            <i class="fa-solid fa-chart-line"></i> Daily Farm Gate Rates
        </div>
        <div class="ticker-content-track">
            <div class="ticker-item">
                <span class="ticker-crop-name">Sharbati Golden Wheat:</span>
                <span class="ticker-price">₹45/kg</span>
                <span class="ticker-trend-up">+1.5%</span>
            </div>
            <div class="ticker-item">
                <span class="ticker-crop-name">Nashik Red Onion:</span>
                <span class="ticker-price">₹28/kg</span>
                <span class="ticker-trend-down">-0.8%</span>
            </div>
            <div class="ticker-item">
                <span class="ticker-crop-name">1121 Basmati Rice:</span>
                <span class="ticker-price">₹110/kg</span>
                <span class="ticker-trend-up">+2.1%</span>
            </div>
            <div class="ticker-item">
                <span class="ticker-crop-name">Devgad Alphonso Mangoes:</span>
                <span class="ticker-price">₹650/box</span>
                <span class="ticker-trend-up">+3.8%</span>
            </div>
            <div class="ticker-item">
                <span class="ticker-crop-name">Roma Plum Tomatoes:</span>
                <span class="ticker-price">₹32/kg</span>
                <span class="ticker-trend-up">+0.6%</span>
            </div>
            <div class="ticker-item">
                <span class="ticker-crop-name">Tellicherry Black Pepper:</span>
                <span class="ticker-price">₹620/kg</span>
                <span class="ticker-trend-up">+1.2%</span>
            </div>
            <div class="ticker-item">
                <span class="ticker-crop-name">Organic Moong Dal:</span>
                <span class="ticker-price">₹135/kg</span>
                <span class="ticker-trend-up">+0.4%</span>
            </div>
        </div>
    </div>

    <!-- ===================================================================
         EXPLORE PRODUCE BY CATEGORY (Visual Photography Grid)
         =================================================================== -->
    <section id="categoriesSection" style="margin-bottom: 40px;">
        <div class="section-header">
            <div>
                <h2>Explore Fresh Produce Categories</h2>
                <p>Select a harvest category to filter verified grains, vegetables, fruits, pulses, and spices</p>
            </div>
        </div>

        <div class="category-visual-grid">
            <a href="#marketplace" onclick="selectCategoryFilter('Grains')" class="category-visual-card">
                <img src="https://images.unsplash.com/photo-1586201375761-83865001e31c?w=600" alt="Grains">
                <div class="cat-visual-overlay"></div>
                <div class="cat-visual-text">
                    <h4>Grains & Millets</h4>
                    <span><?= $catCounts['Grains'] ?? 2 ?> Varieties Available</span>
                </div>
            </a>

            <a href="#marketplace" onclick="selectCategoryFilter('Vegetables')" class="category-visual-card">
                <img src="https://images.unsplash.com/photo-1592924357228-91a4daadcfea?w=600" alt="Vegetables">
                <div class="cat-visual-overlay"></div>
                <div class="cat-visual-text">
                    <h4>Fresh Vegetables</h4>
                    <span><?= $catCounts['Vegetables'] ?? 2 ?> Farm Fresh</span>
                </div>
            </a>

            <a href="#marketplace" onclick="selectCategoryFilter('Fruits')" class="category-visual-card">
                <img src="https://images.unsplash.com/photo-1553279768-865429fa0078?w=600" alt="Fruits">
                <div class="cat-visual-overlay"></div>
                <div class="cat-visual-text">
                    <h4>Orchard Fruits</h4>
                    <span><?= $catCounts['Fruits'] ?? 2 ?> Naturally Sweet</span>
                </div>
            </a>

            <a href="#marketplace" onclick="selectCategoryFilter('Pulses')" class="category-visual-card">
                <img src="https://images.unsplash.com/photo-1585994192701-f1a505c817ea?w=600" alt="Pulses">
                <div class="cat-visual-overlay"></div>
                <div class="cat-visual-text">
                    <h4>Organic Pulses</h4>
                    <span><?= $catCounts['Pulses'] ?? 1 ?> Unpolished Dal</span>
                </div>
            </a>

            <a href="#marketplace" onclick="selectCategoryFilter('Spices')" class="category-visual-card">
                <img src="https://images.unsplash.com/photo-1509358271058-acd22cc93898?w=600" alt="Spices">
                <div class="cat-visual-overlay"></div>
                <div class="cat-visual-text">
                    <h4>Estate Spices</h4>
                    <span><?= $catCounts['Spices'] ?? 1 ?> Western Ghats</span>
                </div>
            </a>
        </div>
    </section>

    <!-- ===================================================================
         FULL MARKETPLACE CATALOG WITH LIVE SEARCH & FILTERS
         =================================================================== -->
    <section class="filter-card" id="marketplace">
        <div class="filter-primary-row">
            <div class="search-input-group">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="filterSearch" placeholder="Search crops, grains, fruits, or farmers (e.g. Basmati Rice, Nashik Onion, Grapes)...">
            </div>

            <select class="filter-select" id="filterFarmingType">
                <option value="all">All Farming Types</option>
                <option value="100% Organic">100% Organic Certified</option>
                <option value="Natural">Natural / Vedic (ZBNF)</option>
                <option value="Conventional">Conventional Harvest</option>
            </select>

            <select class="filter-select" id="filterState">
                <option value="all">All Regions / States</option>
                <option value="Maharashtra">Maharashtra</option>
                <option value="Punjab">Punjab</option>
                <option value="Karnataka">Karnataka</option>
            </select>

            <select class="filter-select" id="filterSort">
                <option value="latest">Sort: Recently Harvested</option>
                <option value="price_asc">Price: Low to High</option>
                <option value="price_desc">Price: High to Low</option>
                <option value="quantity_desc">Stock Available: High</option>
            </select>
        </div>

        <div class="category-pills">
            <?php foreach ($categories as $cat): ?>
                <button type="button" class="cat-pill <?= (strcasecmp($cat, $presetCategory) === 0) ? 'active' : '' ?>" data-category="<?= htmlspecialchars($cat) ?>">
                    <?php 
                    $catIcons = [
                        'All' => 'fa-cubes',
                        'Grains' => 'fa-wheat-awn',
                        'Vegetables' => 'fa-carrot',
                        'Fruits' => 'fa-apple-whole',
                        'Pulses' => 'fa-bowl-rice',
                        'Spices' => 'fa-pepper-hot'
                    ];
                    ?>
                    <i class="fa-solid <?= $catIcons[$cat] ?? 'fa-leaf' ?>"></i>
                    <?= htmlspecialchars($cat) ?>
                </button>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="section-header">
        <div>
            <h2>Verified Farm Harvests & Yields</h2>
            <p>Admin-approved farm yields with harvest transparency and direct grower chat</p>
        </div>
        <div style="font-weight: 700; color: var(--primary); font-size: 0.92rem;" id="resultsCount">
            <?= count($allListings) ?> yields available
        </div>
    </div>

    <div class="produce-grid" id="produceGrid">
        <?php foreach ($allListings as $crop): 
            $images = json_decode($crop['images'], true) ?: ['assets/images/hero-farm-harvest.jpg'];
            $coverImg = $images[0];
            $freshnessScore = computeFreshnessScore($crop['harvest_date'], $crop['shelf_life_days']);
            $harvestStr = !empty($crop['harvest_date']) ? date('M d, Y', strtotime($crop['harvest_date'])) : 'Recent Harvest';
            $isOrganic = stripos($crop['farming_type'], 'organic') !== false;
            $badgeText = $isOrganic ? 'ORGANIC' : strtoupper(explode(' ', $crop['farming_type'])[0]);
            $isFav = in_array($crop['id'], $userFavIds);
        ?>
            <article class="botanical-card crop-card"
                 data-title="<?= htmlspecialchars($crop['title']) ?>"
                 data-variety="<?= htmlspecialchars($crop['variety']) ?>"
                 data-category="<?= htmlspecialchars($crop['category']) ?>"
                 data-farmer="<?= htmlspecialchars($crop['farmer_name'] . ' ' . $crop['farm_name']) ?>"
                 data-type="<?= htmlspecialchars($crop['farming_type']) ?>"
                 data-state="<?= htmlspecialchars($crop['state']) ?>"
                 data-location="<?= htmlspecialchars($crop['location']) ?>"
                 data-price="<?= $crop['price_per_unit'] ?>"
                 data-quantity="<?= $crop['quantity'] ?>">

                <div class="botanical-card-top">
                    <span class="pill-organic-tag <?= !$isOrganic ? 'pill-natural-tag' : '' ?>">
                        <?= htmlspecialchars($badgeText) ?>
                    </span>
                    <button type="button" class="botanical-fav-btn" title="Save to Favorites" onclick="toggleFavorite(<?= $crop['id'] ?>, this)" style="<?= $isFav ? 'color: #dc2626;' : '' ?>">
                        <i class="<?= $isFav ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                    </button>
                </div>

                <a href="listing-detail.php?id=<?= $crop['id'] ?>" class="botanical-img-frame" style="display: block; height: 175px;">
                    <img src="<?= htmlspecialchars($coverImg) ?>" alt="<?= htmlspecialchars($crop['title']) ?>" loading="lazy">
                </a>

                <div style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--primary-light); font-weight: 700; margin-bottom: 3px;">
                    <?= htmlspecialchars($crop['category']) ?> · <?= number_format($crop['quantity']) ?> <?= htmlspecialchars($crop['unit']) ?> available
                </div>

                <h3 class="botanical-crop-title">
                    <a href="listing-detail.php?id=<?= $crop['id'] ?>">
                        <?= htmlspecialchars($crop['title']) ?>
                    </a>
                </h3>

                <div class="botanical-meta-line">
                    <i class="fa-solid fa-warehouse"></i>
                    <span><?= htmlspecialchars($crop['farm_name'] ?: $crop['farmer_name']) ?> · <?= htmlspecialchars($crop['location']) ?></span>
                </div>
                <div class="botanical-meta-line">
                    <i class="fa-regular fa-calendar"></i>
                    <span>Harvested: <?= $harvestStr ?> · Min <?= $crop['min_order_qty'] ?> <?= htmlspecialchars($crop['unit']) ?></span>
                </div>

                <div class="botanical-divider"></div>

                <div class="botanical-score-row">
                    <span class="botanical-score-label">Freshness Score</span>
                    <span class="botanical-score-val"><?= $freshnessScore ?>%</span>
                </div>

                <div class="botanical-divider"></div>

                <div class="botanical-footer-row">
                    <div class="botanical-price">
                        <span class="botanical-price-num">₹<?= number_format($crop['price_per_unit'], 0) ?></span>
                        <span class="botanical-price-unit">/ <?= htmlspecialchars($crop['unit']) ?></span>
                        <?php if ($crop['is_negotiable']): ?>
                            <span style="font-size: 0.68rem; color: var(--secondary); font-weight: 700; margin-left: 6px; background: var(--secondary-subtle); padding: 1px 6px; border-radius: 8px;">Negotiable</span>
                        <?php endif; ?>
                    </div>
                    <div class="botanical-action-btns">
                        <button type="button" class="btn-circle-chat" title="Chat with Farmer" onclick="startChatWithFarmer(<?= $crop['id'] ?>, <?= $crop['farmer_id'] ?>)">
                            <i class="fa-regular fa-comment-dots"></i>
                        </button>
                        <a href="listing-detail.php?id=<?= $crop['id'] ?>" class="btn-circle-plus" title="Inspect & Order">
                            <i class="fa-solid fa-plus"></i>
                        </a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <!-- ===================================================================
         INDIVIDUAL HOUSEHOLD VS BULK WHOLESALE BUYERS
         =================================================================== -->
    <section class="buyer-segment-section">
        <div style="text-align: center; max-width: 680px; margin: 0 auto 28px auto;">
            <span class="badge badge-green" style="margin-bottom: 10px;">Tailored Supply Channels</span>
            <h2 style="font-size: 2rem; font-weight: 600; color: var(--dark);">
                Built for Home Kitchens & Commercial Trade
            </h2>
            <p style="color: var(--muted); font-size: 0.92rem; margin-top: 6px;">
                Whether sourcing 10kg of authentic Basmati for your family or booking 5 Metric Tons for retail distribution, Farm-X connects you directly.
            </p>
        </div>

        <div class="buyer-segment-grid">
            <div class="buyer-segment-card indiv">
                <div class="segment-icon-box" style="background: var(--primary-subtle); color: var(--primary);">
                    <i class="fa-solid fa-house-chimney-user"></i>
                </div>
                <span class="badge badge-green" style="margin-bottom: 8px;">Retail & Households</span>
                <h3 class="serif-title" style="font-size: 1.5rem; font-weight: 600; color: var(--dark); margin-bottom: 8px;">For Individual Buyers</h3>
                <p style="font-size: 0.9rem; color: var(--slate); line-height: 1.6;">
                    Fresh, pesticide-free harvest straight from local farms. Skip cold-storage supermarket markups and unverified chemical polishing.
                </p>
                <ul class="segment-perks-list">
                    <li><i class="fa-solid fa-circle-check"></i> Convenient home quantities starting from 5kg–25kg</li>
                    <li><i class="fa-solid fa-circle-check"></i> Chat with farmers to confirm harvest dates & farming practice</li>
                    <li><i class="fa-solid fa-circle-check"></i> Instant price calculator with zero middleman fees</li>
                </ul>
                <a href="register.php?role=buyer&buyer_type=individual" class="btn btn-outline" style="width: 100%; border-color: var(--primary); color: var(--primary);">
                    <i class="fa-solid fa-user-plus"></i> Join as Individual Buyer
                </a>
            </div>

            <div class="buyer-segment-card bulk">
                <div class="segment-icon-box" style="background: var(--secondary-subtle); color: var(--secondary);">
                    <i class="fa-solid fa-truck-ramp-box"></i>
                </div>
                <span class="badge badge-amber" style="margin-bottom: 8px;">Wholesale & Mandi Trade</span>
                <h3 class="serif-title" style="font-size: 1.5rem; font-weight: 600; color: var(--dark); margin-bottom: 8px;">For Bulk & Commercial Buyers</h3>
                <p style="font-size: 0.9rem; color: var(--slate); line-height: 1.6;">
                    Tailored for restaurants, organic chains, and Mandi traders procuring steady multi-quintal volume with GSTIN credentials.
                </p>
                <ul class="segment-perks-list">
                    <li><i class="fa-solid fa-circle-check"></i> Multi-quintal and metric-ton stock visibility</li>
                    <li><i class="fa-solid fa-circle-check"></i> Formal in-app price quotation & offer negotiation cards</li>
                    <li><i class="fa-solid fa-circle-check"></i> Admin-verified grower & commercial buyer trust layer</li>
                </ul>
                <a href="register.php?role=buyer&buyer_type=bulk" class="btn btn-secondary" style="width: 100%;">
                    <i class="fa-solid fa-building-circle-check"></i> Register as Bulk Wholesaler
                </a>
            </div>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
