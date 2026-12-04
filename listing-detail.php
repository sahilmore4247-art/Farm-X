<?php
require_once __DIR__ . '/config.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header("Location: index.php");
    exit;
}

// Fetch listing with farmer profile
$stmt = $db->prepare("
    SELECT l.*, u.id as farmer_uid, u.name as farmer_name, u.email as farmer_email, u.phone as farmer_phone,
           u.farm_name, u.bio as farmer_bio, u.avatar as farmer_avatar, u.rating as farmer_rating,
           u.reviews_count as farmer_reviews, u.location as farmer_location
    FROM listings l
    JOIN users u ON l.farmer_id = u.id
    WHERE l.id = ?
");
$stmt->execute([$id]);
$crop = $stmt->fetch();

if (!$crop) {
    die("Crop listing not found.");
}

$viewer = getCurrentUser($db);
$isApproved = ($crop['approval_status'] ?? 'approved') === 'approved';
$isOwnerOrAdmin = $viewer && ($viewer['role'] === 'admin' || intval($viewer['id']) === intval($crop['farmer_id']));
if (!$isApproved && !$isOwnerOrAdmin) {
    die("This crop listing is awaiting admin verification.");
}

// Increment views count via prepared statement
$viewStmt = $db->prepare("UPDATE listings SET views_count = views_count + 1 WHERE id = ?");
$viewStmt->execute([$crop['id']]);

// Parse images
$images = json_decode($crop['images'], true) ?: ['https://images.unsplash.com/photo-1574323347407-f5e1ad6d020b?w=800'];

// Other listings by this farmer
$otherStmt = $db->prepare("SELECT * FROM listings WHERE farmer_id = ? AND id != ? LIMIT 3");
$otherStmt->execute([$crop['farmer_id'], $crop['id']]);
$otherCrops = $otherStmt->fetchAll();

$pageTitle = htmlspecialchars($crop['title']) . " - Farm-X";
require_once __DIR__ . '/includes/header.php';

$daysAgo = round((time() - strtotime($crop['harvest_date'])) / (60 * 60 * 24));
$freshnessBadge = ($daysAgo <= 0) ? "Harvested Today" : ($daysAgo == 1 ? "Harvested Yesterday" : "Harvested {$daysAgo} Days Ago");
?>

<div class="container" style="padding-top: 16px;">
    <!-- Breadcrumb -->
    <div style="font-size: 0.84rem; color: var(--muted); margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
        <a href="index.php" style="color: inherit; text-decoration: none;">Marketplace</a>
        <span>/</span>
        <a href="index.php?category=<?= urlencode($crop['category']) ?>" style="color: inherit; text-decoration: none;"><?= htmlspecialchars($crop['category']) ?></a>
        <span>/</span>
        <span style="color: var(--dark); font-weight: 600;"><?= htmlspecialchars($crop['title']) ?></span>
    </div>

    <!-- Main Detail Layout -->
    <div class="crop-detail-layout">
        <!-- Left: Image Gallery & Description -->
        <div>
            <div class="crop-gallery-card">
                <img id="mainCropImage" src="<?= htmlspecialchars($images[0]) ?>" alt="<?= htmlspecialchars($crop['title']) ?>" class="crop-main-img">
                
                <?php if (count($images) > 1): ?>
                    <div class="crop-thumbs">
                        <?php foreach ($images as $idx => $imgUrl): ?>
                            <img src="<?= htmlspecialchars($imgUrl) ?>" 
                                 alt="Thumb" 
                                 class="crop-thumb <?= ($idx === 0) ? 'active' : '' ?>"
                                 onclick="document.getElementById('mainCropImage').src = this.src; document.querySelectorAll('.crop-thumb').forEach(t => t.classList.remove('active')); this.classList.add('active');">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Detailed Description & Farming Practice Card -->
            <div style="background: #ffffff; border-radius: var(--radius-lg); padding: 28px; border: 1px solid var(--border-color); margin-top: 24px;">
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--dark); margin-bottom: 14px;">About This Crop & Harvest</h3>
                <p style="color: var(--slate); font-size: 0.95rem; line-height: 1.7; margin-bottom: 24px; white-space: pre-line;">
                    <?= htmlspecialchars($crop['description']) ?>
                </p>

                <!-- Harvest Specs Grid -->
                <h4 style="font-size: 1rem; font-weight: 750; color: var(--dark); margin-bottom: 14px;">Harvest & Quality Specifications</h4>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; font-size: 0.88rem;">
                    <div style="background: var(--page-bg); padding: 12px 16px; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                        <span style="color: var(--muted); font-size: 0.75rem; text-transform: uppercase; display: block;">Cultivation Method</span>
                        <strong style="color: var(--primary-dark);"><i class="fa-solid fa-leaf"></i> <?= htmlspecialchars($crop['farming_type']) ?></strong>
                    </div>

                    <div style="background: var(--page-bg); padding: 12px 16px; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                        <span style="color: var(--muted); font-size: 0.75rem; text-transform: uppercase; display: block;">Harvest Date</span>
                        <strong style="color: var(--dark);"><i class="fa-regular fa-calendar-check"></i> <?= date('d M Y', strtotime($crop['harvest_date'])) ?> (<?= $freshnessBadge ?>)</strong>
                    </div>

                    <div style="background: var(--page-bg); padding: 12px 16px; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                        <span style="color: var(--muted); font-size: 0.75rem; text-transform: uppercase; display: block;">Estimated Shelf Life</span>
                        <strong style="color: var(--dark);"><i class="fa-solid fa-hourglass-half"></i> <?= $crop['shelf_life_days'] ?> Days under normal storage</strong>
                    </div>

                    <div style="background: var(--page-bg); padding: 12px 16px; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                        <span style="color: var(--muted); font-size: 0.75rem; text-transform: uppercase; display: block;">Farm Location / Mandi</span>
                        <strong style="color: var(--dark);"><i class="fa-solid fa-map-pin"></i> <?= htmlspecialchars($crop['location']) ?> (<?= htmlspecialchars($crop['state']) ?>)</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Pricing, Instant Calculator, Direct Contact & Farmer Profile -->
        <div>
            <div class="crop-detail-info">
                <!-- Badges -->
                <div style="display: flex; gap: 8px; margin-bottom: 12px; flex-wrap: wrap;">
                    <span class="badge badge-green"><i class="fa-solid fa-leaf"></i> <?= htmlspecialchars($crop['farming_type']) ?></span>
                    <span class="badge badge-blue"><i class="fa-regular fa-clock"></i> <?= $freshnessBadge ?></span>
                    <span class="badge badge-gray"><i class="fa-solid fa-tag"></i> <?= htmlspecialchars($crop['category']) ?></span>
                </div>

                <h1 style="font-size: 1.85rem; font-weight: 800; color: var(--dark); line-height: 1.25; margin-bottom: 8px;">
                    <?= htmlspecialchars($crop['title']) ?>
                </h1>
                <div style="font-size: 0.9rem; color: var(--muted); margin-bottom: 20px;">
                    Variety: <strong style="color: var(--dark);"><?= htmlspecialchars($crop['variety'] ?: 'Farm Traditional') ?></strong>
                </div>

                <!-- Price Highlight Box -->
                <div class="detail-price-card">
                    <div style="display: flex; align-items: baseline; justify-content: space-between;">
                        <div>
                            <span style="font-size: 0.8rem; text-transform: uppercase; color: var(--primary-dark); font-weight: 700;">Expected Farm Gate Price</span>
                            <div style="display: flex; align-items: baseline; gap: 6px;">
                                <span style="font-size: 2.2rem; font-weight: 800; color: var(--primary-dark);">₹<?= number_format($crop['price_per_unit'], 2) ?></span>
                                <span style="color: var(--muted); font-size: 1rem; font-weight: 600;">/ <?= htmlspecialchars($crop['unit']) ?></span>
                            </div>
                        </div>
                        <?php if ($crop['is_negotiable']): ?>
                            <span class="badge badge-amber" style="padding: 6px 12px; font-size: 0.82rem;">
                                <i class="fa-solid fa-handshake"></i> Open to Offers
                            </span>
                        <?php endif; ?>
                    </div>
                    <div style="font-size: 0.82rem; color: var(--primary-dark); margin-top: 8px;">
                        <i class="fa-solid fa-circle-check"></i> Zero hidden buyer fees. Direct payment to farmer.
                    </div>
                </div>

                <!-- Interactive Quantity & Estimated Total Calculator -->
                <div class="calculator-box">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <span style="font-size: 0.85rem; font-weight: 700; color: var(--dark);">Calculate Estimated Cost</span>
                        <span style="font-size: 0.78rem; color: var(--muted);">Available: <strong><?= number_format($crop['quantity']) ?> <?= htmlspecialchars($crop['unit']) ?></strong></span>
                    </div>

                    <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 12px;">
                        <input type="hidden" id="calcUnitPrice" value="<?= $crop['price_per_unit'] ?>">
                        <div style="position: relative; flex: 1;">
                            <input type="number" id="calcQuantity" min="<?= $crop['min_order_qty'] ?>" max="<?= $crop['quantity'] ?>" value="<?= max($crop['min_order_qty'], 10) ?>" class="form-control" style="padding-right: 50px;">
                            <span style="position: absolute; right: 12px; top: 11px; font-size: 0.85rem; font-weight: 600; color: var(--muted);"><?= htmlspecialchars($crop['unit']) ?></span>
                        </div>
                        <div style="text-align: right; min-width: 130px;">
                            <div style="font-size: 0.72rem; color: var(--muted); text-transform: uppercase;">Estimated Total</div>
                            <div id="calcTotalPrice" style="font-size: 1.35rem; font-weight: 800; color: var(--primary-dark);">₹0</div>
                        </div>
                    </div>
                    <div style="font-size: 0.75rem; color: var(--muted);">Min. order quantity: <?= $crop['min_order_qty'] ?> <?= htmlspecialchars($crop['unit']) ?></div>
                </div>

                <!-- Direct Farmer Communication Buttons -->
                <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 28px;">
                    <!-- Real-time Chat Trigger -->
                    <button type="button" class="btn btn-primary btn-lg" onclick="startChatWithFarmer(<?= $crop['id'] ?>, <?= $crop['farmer_id'] ?>)" style="width: 100%;">
                        <i class="fa-solid fa-comments"></i> Chat Directly with Farmer
                    </button>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <!-- Send Negotiation Offer Modal Button -->
                        <button type="button" class="btn btn-outline" data-modal-open="offerModal">
                            <i class="fa-solid fa-handshake"></i> Send Offer / Quote
                        </button>
                        
                        <!-- WhatsApp Direct Inquiry -->
                        <?php 
                        $waPhone = preg_replace('/[^0-9]/', '', $crop['farmer_phone'] ?: '919822014589');
                        $waText = urlencode("Hello " . $crop['farmer_name'] . ", I found your listing for " . $crop['title'] . " on Farm-X and would like to purchase.");
                        ?>
                        <a href="https://wa.me/<?= $waPhone ?>?text=<?= $waText ?>" target="_blank" class="btn btn-outline" style="border-color: #22c55e; color: #166534;">
                            <i class="fa-brands fa-whatsapp" style="color: #22c55e;"></i> WhatsApp
                        </a>
                    </div>

                    <?php if (!empty($crop['farmer_phone'])): ?>
                        <a href="tel:<?= htmlspecialchars($crop['farmer_phone']) ?>" class="btn btn-outline btn-sm" style="color: var(--muted);">
                            <i class="fa-solid fa-phone"></i> Call Farmer: <?= htmlspecialchars($crop['farmer_phone']) ?>
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Verified Farmer Profile Card -->
                <div style="background: var(--page-bg); border-radius: var(--radius-md); padding: 18px; border: 1px solid var(--border-color);">
                    <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 12px;">
                        <img src="<?= htmlspecialchars($crop['farmer_avatar'] ?: 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=100') ?>" alt="Farmer" style="width: 52px; height: 52px; border-radius: 50%; object-fit: cover;">
                        <div>
                            <div style="font-size: 1.02rem; font-weight: 750; color: var(--dark); display: flex; align-items: center; gap: 6px;">
                                <?= htmlspecialchars($crop['farmer_name']) ?>
                                <i class="fa-solid fa-circle-check" style="color: #22c55e;" title="Verified Grower"></i>
                            </div>
                            <div style="font-size: 0.8rem; color: var(--primary-dark); font-weight: 600;"><?= htmlspecialchars($crop['farm_name'] ?: 'Verified Farm') ?></div>
                            <div style="font-size: 0.75rem; color: var(--muted);"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($crop['farmer_location']) ?></div>
                        </div>
                    </div>
                    <p style="font-size: 0.82rem; color: var(--slate); line-height: 1.5; margin-bottom: 12px;">
                        <?= htmlspecialchars($crop['farmer_bio'] ?: 'Dedicated sustainable cultivator providing high quality direct farm produce.') ?>
                    </p>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem; border-top: 1px solid var(--border-color); padding-top: 10px;">
                        <span>Farmer Rating: <strong style="color: #b45309;">★ <?= number_format($crop['farmer_rating'], 1) ?></strong> (<?= $crop['farmer_reviews'] ?> reviews)</span>
                        <a href="farmers.php?id=<?= $crop['farmer_id'] ?>" style="color: var(--primary); text-decoration: none; font-weight: 600;">View Profile &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Other Produce From This Farmer -->
    <?php if (!empty($otherCrops)): ?>
        <div style="margin-top: 36px; margin-bottom: 48px;">
            <div class="section-header">
                <h3>More Fresh Produce from <?= htmlspecialchars($crop['farmer_name']) ?></h3>
            </div>
            <div class="produce-grid">
                <?php foreach ($otherCrops as $oc): 
                    $ocImgs = json_decode($oc['images'], true) ?: ['assets/images/hero-farm-harvest.jpg'];
                    $ocIsOrg = stripos($oc['farming_type'], 'organic') !== false;
                ?>
                    <article class="botanical-card">
                        <div class="botanical-card-top">
                            <span class="pill-organic-tag <?= !$ocIsOrg ? 'pill-natural-tag' : '' ?>">
                                <?= htmlspecialchars($ocIsOrg ? 'ORGANIC' : strtoupper(explode(' ', $oc['farming_type'])[0])) ?>
                            </span>
                        </div>
                        <a href="listing-detail.php?id=<?= $oc['id'] ?>" class="botanical-img-frame" style="display: block;">
                            <img src="<?= htmlspecialchars($ocImgs[0]) ?>" alt="<?= htmlspecialchars($oc['title']) ?>">
                        </a>
                        <div style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--primary-light); font-weight: 700; margin-bottom: 3px;">
                            <?= htmlspecialchars($oc['category']) ?>
                        </div>
                        <h4 class="botanical-crop-title"><a href="listing-detail.php?id=<?= $oc['id'] ?>"><?= htmlspecialchars($oc['title']) ?></a></h4>
                        <div class="botanical-divider"></div>
                        <div class="botanical-footer-row">
                            <div class="botanical-price">
                                <span class="botanical-price-num">₹<?= number_format($oc['price_per_unit'], 0) ?></span>
                                <span class="botanical-price-unit">/ <?= htmlspecialchars($oc['unit']) ?></span>
                            </div>
                            <a href="listing-detail.php?id=<?= $oc['id'] ?>" class="btn-circle-plus" title="View Yield">
                                <i class="fa-solid fa-plus"></i>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Send Formal Offer Modal -->
<div class="modal-overlay" id="offerModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title">🌾 Propose an Offer / Quotation</h3>
            <button class="modal-close" data-modal-close>&times;</button>
        </div>
        <p style="font-size: 0.88rem; color: var(--muted); margin-bottom: 18px;">
            Negotiate directly with <strong><?= htmlspecialchars($crop['farmer_name']) ?></strong> for <strong><?= htmlspecialchars($crop['title']) ?></strong>. Listed price: ₹<?= $crop['price_per_unit'] ?>/<?= $crop['unit'] ?>.
        </p>
        <form id="proposeOfferForm" onsubmit="handleSendOffer(event)">
            <input type="hidden" name="listing_id" value="<?= $crop['id'] ?>">
            <input type="hidden" name="farmer_id" value="<?= $crop['farmer_id'] ?>">
            <input type="hidden" name="unit" value="<?= htmlspecialchars($crop['unit']) ?>">

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Your Offered Price (₹ / <?= htmlspecialchars($crop['unit']) ?>)</label>
                    <input type="number" step="0.5" name="offered_price" class="form-control" required value="<?= $crop['price_per_unit'] ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Desired Quantity (<?= htmlspecialchars($crop['unit']) ?>)</label>
                    <input type="number" name="quantity" class="form-control" min="<?= $crop['min_order_qty'] ?>" max="<?= $crop['quantity'] ?>" required value="<?= max($crop['min_order_qty'], 25) ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Note to Farmer (Optional)</label>
                <textarea name="note" class="form-control" rows="3" placeholder="e.g. Can you supply this regularly every week? What packing bags do you use?"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-paper-plane"></i> Send Offer & Open Chat
                </button>
            </div>
        </form>
    </div>
</div>

<script>
async function handleSendOffer(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);

    try {
        const res = await fetch('api/offers.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message);
            setTimeout(() => {
                window.location.href = `chat.php?id=${data.conversation_id}`;
            }, 800);
        } else {
            if (data.require_login) {
                showToast('Please log in as a buyer to send offers', 'error');
                setTimeout(() => window.location.href = 'login.php', 1200);
            } else {
                showToast(data.message || 'Error sending offer', 'error');
            }
        }
    } catch (err) {
        showToast('Failed to connect to server', 'error');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
