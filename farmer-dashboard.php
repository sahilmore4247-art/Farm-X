<?php
require_once __DIR__ . '/config.php';
$currentUser = getCurrentUser($db);

// Require farmer role
if (!$currentUser || $currentUser['role'] !== 'farmer') {
    header("Location: login.php?msg=farmer_only");
    exit;
}

$farmerId = $currentUser['id'];

// Farmer metrics
$cropsStmt = $db->prepare("SELECT * FROM listings WHERE farmer_id = ? ORDER BY created_at DESC");
$cropsStmt->execute([$farmerId]);
$myCrops = $cropsStmt->fetchAll();

$totalStock = 0;
foreach ($myCrops as $c) {
    $totalStock += $c['quantity'];
}

// Inquiries / Conversations count
$convStmt = $db->prepare("SELECT COUNT(*) FROM conversations WHERE farmer_id = ?");
$convStmt->execute([$farmerId]);
$totalInquiries = $convStmt->fetchColumn() ?: 0;

// Pending offers
$offerStmt = $db->prepare("
    SELECT o.*, l.title as crop_title, u.name as buyer_name, u.avatar as buyer_avatar, u.phone as buyer_phone
    FROM offers o
    JOIN listings l ON o.listing_id = l.id
    JOIN users u ON o.buyer_id = u.id
    WHERE o.farmer_id = ?
    ORDER BY o.created_at DESC
");
$offerStmt->execute([$farmerId]);
$offers = $offerStmt->fetchAll();

$pendingOffersCount = 0;
foreach ($offers as $o) {
    if ($o['status'] === 'pending') $pendingOffersCount++;
}

$pageTitle = "Farmer Dashboard - Farm-X";
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top: 16px;">
    <!-- Dashboard Top Bar -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <span class="badge badge-green"><i class="fa-solid fa-wheat-awn"></i> Kisan Partner</span>
                <span style="font-size: 0.85rem; color: var(--muted);"><?= htmlspecialchars($currentUser['farm_name'] ?: 'Family Agro Farm') ?></span>
            </div>
            <h1 style="font-size: 1.85rem; font-weight: 800; color: var(--dark); margin-top: 4px;">
                Welcome, <?= htmlspecialchars($currentUser['name']) ?> 🌾
            </h1>
        </div>
        <div style="display: flex; gap: 10px;">
            <button class="btn btn-primary" data-modal-open="addCropModal">
                <i class="fa-solid fa-plus-circle"></i> Add New Yield / Crop
            </button>
            <a href="chat.php" class="btn btn-outline">
                <i class="fa-solid fa-comments"></i> Buyer Inquiries (<?= $totalInquiries ?>)
            </a>
        </div>
    </div>

    <!-- Analytics Summary KPIs -->
    <div class="dashboard-grid">
        <div class="dash-card">
            <div class="dash-card-icon" style="background: #dcfce7; color: #15803d;">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>
            <div class="dash-card-info">
                <h4>Active Listed Crops</h4>
                <h2><?= count($myCrops) ?></h2>
            </div>
        </div>

        <div class="dash-card">
            <div class="dash-card-icon" style="background: #e0f2fe; color: #0284c7;">
                <i class="fa-solid fa-weight-hanging"></i>
            </div>
            <div class="dash-card-info">
                <h4>Total Harvest In Stock</h4>
                <h2><?= number_format($totalStock) ?> <span style="font-size: 0.9rem; font-weight: normal; color: var(--muted);">kg/units</span></h2>
            </div>
        </div>

        <div class="dash-card">
            <div class="dash-card-icon" style="background: #fef3c7; color: #b45309;">
                <i class="fa-solid fa-handshake"></i>
            </div>
            <div class="dash-card-info">
                <h4>Pending Price Offers</h4>
                <h2><?= $pendingOffersCount ?></h2>
            </div>
        </div>

        <div class="dash-card">
            <div class="dash-card-icon" style="background: #f1f5f9; color: #475569;">
                <i class="fa-solid fa-star"></i>
            </div>
            <div class="dash-card-info">
                <h4>Farmer Trust Score</h4>
                <h2>★ <?= number_format($currentUser['rating'], 1) ?></h2>
            </div>
        </div>
    </div>

    <!-- Crop Listings Table Card -->
    <div class="data-table-card" id="myListings" style="margin-bottom: 40px;">
        <div style="padding: 20px 24px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--dark);">My Listed Produce & Yields</h3>
                <p style="font-size: 0.85rem; color: var(--muted);">Manage your stock, update harvest pricing, or change availability status</p>
            </div>
            <button class="btn btn-primary btn-sm" data-modal-open="addCropModal">
                <i class="fa-solid fa-plus"></i> List Another Harvest
            </button>
        </div>

        <?php if (empty($myCrops)): ?>
            <div style="padding: 48px; text-align: center; color: var(--muted);">
                <div style="font-size: 2.8rem; margin-bottom: 8px;">🌾</div>
                <h4 style="font-size: 1.15rem; color: var(--dark); font-weight: 700; margin-bottom: 6px;">You haven't listed any crops yet</h4>
                <p style="font-size: 0.9rem; margin-bottom: 16px;">List your grains, fruits, or vegetables now so buyers across the country can discover and chat with you.</p>
                <button class="btn btn-primary" data-modal-open="addCropModal">Add First Crop</button>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Crop / Produce</th>
                            <th>Category</th>
                            <th>Farming Type</th>
                            <th>Stock Available</th>
                            <th>Expected Price</th>
                            <th>Approval Status</th>
                            <th>Stock Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myCrops as $crop): 
                            $cImgs = json_decode($crop['images'], true) ?: ['https://images.unsplash.com/photo-1574323347407-f5e1ad6d020b?w=200'];
                            $apprStatus = $crop['approval_status'] ?? 'approved';
                        ?>
                            <tr id="cropRow-<?= $crop['id'] ?>">
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <img src="<?= htmlspecialchars($cImgs[0]) ?>" alt="Crop" style="width: 50px; height: 50px; border-radius: 8px; object-fit: cover;">
                                        <div>
                                            <div style="font-weight: 750; color: var(--dark);">
                                                <a href="listing-detail.php?id=<?= $crop['id'] ?>" style="color: inherit; text-decoration: none;">
                                                    <?= htmlspecialchars($crop['title']) ?>
                                                </a>
                                            </div>
                                            <div style="font-size: 0.78rem; color: var(--muted);">Variety: <?= htmlspecialchars($crop['variety'] ?: 'Farm Traditional') ?></div>
                                            <?php if (!empty($crop['admin_note'])): ?>
                                                <div style="font-size: 0.72rem; color: #dc2626; margin-top: 2px;">
                                                    <strong>Admin Feedback:</strong> <?= htmlspecialchars($crop['admin_note']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge badge-gray"><?= htmlspecialchars($crop['category']) ?></span></td>
                                <td><span class="badge badge-green"><?= htmlspecialchars($crop['farming_type']) ?></span></td>
                                <td><strong><?= number_format($crop['quantity']) ?></strong> <?= htmlspecialchars($crop['unit']) ?></td>
                                <td>
                                    <div style="font-weight: 800; color: var(--primary-dark);">₹<?= number_format($crop['price_per_unit'], 2) ?></div>
                                    <div style="font-size: 0.72rem; color: var(--muted);"><?= $crop['is_negotiable'] ? 'Negotiable' : 'Fixed Price' ?></div>
                                </td>
                                <td>
                                    <?php if ($apprStatus === 'approved'): ?>
                                        <span class="badge badge-green" title="Verified by admin"><i class="fa-solid fa-circle-check"></i> Approved & Live</span>
                                    <?php elseif ($apprStatus === 'pending'): ?>
                                        <span class="badge badge-amber" title="Admin review in progress"><i class="fa-solid fa-clock"></i> Under Review</span>
                                    <?php else: ?>
                                        <span class="badge badge-gray" style="background:#fee2e2; color:#b91c1c;" title="Rejected by admin"><i class="fa-solid fa-circle-xmark"></i> Action Needed</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <select class="filter-select" style="padding: 4px 8px; font-size: 0.8rem; border-radius: 6px;" onchange="updateCropStatus(<?= $crop['id'] ?>, this.value)">
                                        <option value="available" <?= ($crop['status'] === 'available') ? 'selected' : '' ?>>In Stock</option>
                                        <option value="low_stock" <?= ($crop['status'] === 'low_stock') ? 'selected' : '' ?>>Low Stock</option>
                                        <option value="sold_out" <?= ($crop['status'] === 'sold_out') ? 'selected' : '' ?>>Sold Out</option>
                                    </select>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 6px;">
                                        <a href="listing-detail.php?id=<?= $crop['id'] ?>" class="btn btn-outline btn-sm" title="View Public Page">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                        <button type="button" class="btn btn-outline btn-sm" style="color: #ef4444;" title="Delete Listing" onclick="deleteCropListing(<?= $crop['id'] ?>)">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Recent Buyer Quotations & Offers Section -->
    <div class="data-table-card" style="margin-bottom: 48px;">
        <div style="padding: 20px 24px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="font-size: 1.25rem; font-weight: 800; color: var(--dark);">Incoming Buyer Offers & Quotations</h3>
                <p style="font-size: 0.85rem; color: var(--muted);">Direct price offers submitted by individual buyers and wholesalers</p>
            </div>
        </div>

        <?php if (empty($offers)): ?>
            <div style="padding: 36px; text-align: center; color: var(--muted); font-size: 0.9rem;">
                No formal offers received yet. They will appear here when buyers propose prices.
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Buyer</th>
                            <th>Crop Requested</th>
                            <th>Offered Price</th>
                            <th>Quantity</th>
                            <th>Estimated Deal Value</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($offers as $of): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <img src="<?= htmlspecialchars($of['buyer_avatar'] ?: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100') ?>" alt="Buyer" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover;">
                                        <div>
                                            <div style="font-weight: 700; color: var(--dark);"><?= htmlspecialchars($of['buyer_name']) ?></div>
                                            <div style="font-size: 0.75rem; color: var(--muted);"><?= htmlspecialchars($of['buyer_phone'] ?: 'Verified Buyer') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><strong><?= htmlspecialchars($of['crop_title']) ?></strong></td>
                                <td><span style="font-weight: 800; color: var(--primary-dark);">₹<?= number_format($of['offered_price'], 2) ?></span> / <?= htmlspecialchars($of['unit']) ?></td>
                                <td><?= number_format($of['quantity']) ?> <?= htmlspecialchars($of['unit']) ?></td>
                                <td><strong>₹<?= number_format($of['offered_price'] * $of['quantity'], 2) ?></strong></td>
                                <td>
                                    <span class="badge <?= ($of['status'] === 'accepted') ? 'badge-green' : (($of['status'] === 'rejected') ? 'badge-amber' : 'badge-blue') ?>">
                                        <?= ucfirst($of['status']) ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <a href="chat.php" class="btn btn-primary btn-sm">
                                        <i class="fa-solid fa-comments"></i> Chat & Finalize
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Crop / Yield Modal -->
<div class="modal-overlay" id="addCropModal">
    <div class="modal-box" style="max-width: 680px;">
        <div class="modal-header">
            <div>
                <h3 class="modal-title">🌾 List Your Harvest / Crop</h3>
                <p style="font-size: 0.82rem; color: var(--muted);">Directly reach buyers across regions with your farm yields</p>
            </div>
            <button class="modal-close" data-modal-close>&times;</button>
        </div>

        <form id="addCropForm" onsubmit="submitAddCrop(event)">
            <!-- Title -->
            <div class="form-group">
                <label class="form-label">Crop / Yield Title *</label>
                <input type="text" name="title" class="form-control" placeholder="e.g. Export Quality Organic Sharbati Wheat, Fresh Alphonso Mangoes" required>
            </div>

            <!-- Category & Variety -->
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Category *</label>
                    <select name="category" class="form-control" required>
                        <option value="Vegetables">Vegetables</option>
                        <option value="Grains">Grains & Cereals</option>
                        <option value="Fruits">Fruits</option>
                        <option value="Pulses">Pulses & Lentils</option>
                        <option value="Spices">Spices & Herbs</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Variety / Breed</label>
                    <input type="text" name="variety" class="form-control" placeholder="e.g. 1121 Pusa Basmati, Red Nashik, Devgad Hapus">
                </div>
            </div>

            <!-- Quantity & Unit -->
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Available Harvest Quantity *</label>
                    <input type="number" step="0.1" name="quantity" class="form-control" placeholder="e.g. 1000" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Quantity Unit *</label>
                    <select name="unit" class="form-control" required>
                        <option value="kg">kg (Kilogram)</option>
                        <option value="quintal">Quintal (100 kg)</option>
                        <option value="ton">Metric Ton (1,000 kg)</option>
                        <option value="box">Box / Crate</option>
                        <option value="dozen">Dozen</option>
                    </select>
                </div>
            </div>

            <!-- Price & Negotiable -->
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Expected Price Per Unit (₹) *</label>
                    <input type="number" step="0.5" name="price_per_unit" class="form-control" placeholder="e.g. 35" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Min. Order Quantity</label>
                    <input type="number" name="min_order_qty" class="form-control" value="10" placeholder="e.g. 10">
                </div>
            </div>

            <!-- Farming Type & Harvest Date -->
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Farming Method *</label>
                    <select name="farming_type" class="form-control">
                        <option value="100% Organic">100% Organic Certified</option>
                        <option value="Natural / Vedic">Natural / Vedic (ZBNF)</option>
                        <option value="Conventional">Conventional</option>
                        <option value="Hydroponic">Hydroponic / Greenhouse</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Harvest Date *</label>
                    <input type="date" name="harvest_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
            </div>

            <!-- Farm Location & State -->
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Farm Location / Village *</label>
                    <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($currentUser['location'] ?: 'Nashik, Maharashtra') ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">State / Region *</label>
                    <select name="state" class="form-control">
                        <option value="Maharashtra">Maharashtra</option>
                        <option value="Punjab">Punjab</option>
                        <option value="Karnataka">Karnataka</option>
                        <option value="Haryana">Haryana</option>
                        <option value="Uttar Pradesh">Uttar Pradesh</option>
                        <option value="Gujarat">Gujarat</option>
                        <option value="Madhya Pradesh">Madhya Pradesh</option>
                        <option value="Tamil Nadu">Tamil Nadu</option>
                    </select>
                </div>
            </div>

            <!-- Image Upload or URL -->
            <div class="form-group">
                <label class="form-label">Crop Image (Upload File or paste Photo URL)</label>
                <div style="display: flex; gap: 10px;">
                    <input type="file" name="crop_images[]" class="form-control" accept="image/*">
                </div>
                <input type="url" name="image_url" class="form-control" style="margin-top: 8px;" placeholder="Or paste image URL (e.g. https://images.unsplash.com/...)">
            </div>

            <!-- Description -->
            <div class="form-group">
                <label class="form-label">Description & Quality Notes</label>
                <textarea name="description" class="form-control" rows="3" placeholder="Describe taste, grain size, moisture, natural curing, packaging bags, etc."></textarea>
            </div>

            <div class="form-group" style="display: flex; align-items: center; gap: 8px;">
                <input type="checkbox" name="is_negotiable" id="is_negotiable" value="1" checked style="width: 18px; height: 18px;">
                <label for="is_negotiable" style="font-size: 0.9rem; font-weight: 600; color: var(--dark); cursor: pointer;">
                    Allow buyers to negotiate price in chat
                </label>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px;">
                <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check"></i> Publish Crop Listing
                </button>
            </div>
        </form>
    </div>
</div>

<script>
async function submitAddCrop(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);

    try {
        const res = await fetch('api/listings.php?action=create', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message || 'Crop listed successfully!');
            setTimeout(() => window.location.reload(), 800);
        } else {
            showToast(data.message || 'Error listing crop', 'error');
        }
    } catch (err) {
        showToast('Server communication failed', 'error');
    }
}

async function updateCropStatus(cropId, status) {
    try {
        const formData = new FormData();
        formData.append('listing_id', cropId);
        formData.append('status', status);

        const res = await fetch('api/listings.php?action=update_status', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            showToast(`Status updated to ${status}`);
        }
    } catch (err) {
        showToast('Failed to update status', 'error');
    }
}

async function deleteCropListing(cropId) {
    if (!confirm('Are you sure you want to remove this crop listing?')) return;

    try {
        const formData = new FormData();
        formData.append('listing_id', cropId);

        const res = await fetch('api/listings.php?action=delete', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            showToast('Listing removed');
            const row = document.getElementById(`cropRow-${cropId}`);
            if (row) row.remove();
        }
    } catch (err) {
        showToast('Failed to delete listing', 'error');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
