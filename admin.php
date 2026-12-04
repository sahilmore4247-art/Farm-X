<?php
$pageTitle = "Admin Control Portal - Farm-X";
require_once __DIR__ . '/config.php';
$currentUser = getCurrentUser($db);

// Check if logged in as Admin
$isAdmin = ($currentUser && $currentUser['role'] === 'admin');

// Fetch Metrics if Admin
if ($isAdmin) {
    // Crop metrics
    $totalCrops = $db->query("SELECT COUNT(*) FROM listings")->fetchColumn() ?: 0;
    $pendingCropsCount = $db->query("SELECT COUNT(*) FROM listings WHERE approval_status = 'pending'")->fetchColumn() ?: 0;
    $approvedCropsCount = $db->query("SELECT COUNT(*) FROM listings WHERE approval_status = 'approved'")->fetchColumn() ?: 0;
    $rejectedCropsCount = $db->query("SELECT COUNT(*) FROM listings WHERE approval_status = 'rejected'")->fetchColumn() ?: 0;

    // User metrics
    $totalFarmers = $db->query("SELECT COUNT(*) FROM users WHERE role = 'farmer'")->fetchColumn() ?: 0;
    $pendingFarmersCount = $db->query("SELECT COUNT(*) FROM users WHERE role = 'farmer' AND verification_status = 'pending'")->fetchColumn() ?: 0;

    $totalBuyers = $db->query("SELECT COUNT(*) FROM users WHERE role = 'buyer'")->fetchColumn() ?: 0;
    $bulkBuyersCount = $db->query("SELECT COUNT(*) FROM users WHERE role = 'buyer' AND buyer_type = 'bulk'")->fetchColumn() ?: 0;
    $individualBuyersCount = $db->query("SELECT COUNT(*) FROM users WHERE role = 'buyer' AND (buyer_type = 'individual' OR buyer_type IS NULL)")->fetchColumn() ?: 0;

    // Fetch All Listings with Farmer Info
    $stmtCrops = $db->query("
        SELECT l.*, u.name as farmer_name, u.farm_name, u.phone as farmer_phone, u.location as farmer_location, u.avatar as farmer_avatar
        FROM listings l
        JOIN users u ON l.farmer_id = u.id
        ORDER BY CASE WHEN l.approval_status = 'pending' THEN 0 WHEN l.approval_status = 'approved' THEN 1 ELSE 2 END, l.created_at DESC
    ");
    $allCrops = $stmtCrops->fetchAll();

    // Fetch All Farmers
    $stmtFarmers = $db->query("
        SELECT u.*, COUNT(l.id) as crop_count
        FROM users u
        LEFT JOIN listings l ON u.id = l.farmer_id
        WHERE u.role = 'farmer'
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ");
    $allFarmers = $stmtFarmers->fetchAll();

    // Fetch All Buyers
    $stmtBuyers = $db->query("
        SELECT u.*, COUNT(DISTINCT o.id) as offers_count
        FROM users u
        LEFT JOIN offers o ON u.id = o.buyer_id
        WHERE u.role = 'buyer'
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ");
    $allBuyers = $stmtBuyers->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top: 20px; padding-bottom: 60px;">

    <?php if (!$isAdmin): ?>
        <!-- Non-Admin Notice & 1-Click Access for Testing -->
        <div style="background: #ffffff; border-radius: var(--radius-xl); padding: 48px 32px; text-align: center; max-width: 600px; margin: 40px auto; border: 1px solid var(--border-color); box-shadow: var(--shadow-lg);">
            <div style="width: 70px; height: 70px; border-radius: 20px; background: #fee2e2; color: #ef4444; display: inline-flex; align-items: center; justify-content: center; font-size: 2rem; margin-bottom: 16px;">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <h2 style="font-size: 1.8rem; font-weight: 800; color: var(--dark); margin-bottom: 8px;">Admin Portal Access Required</h2>
            <p style="font-size: 0.92rem; color: var(--muted); margin-bottom: 24px; line-height: 1.6;">
                You are currently logged in as <?= $currentUser ? "<strong>" . htmlspecialchars($currentUser['name']) . " (" . ucfirst($currentUser['role']) . ")</strong>" : "a Guest" ?>. Switch to the Administrator account to manage approvals for crops, farmers, and individual/bulk buyers.
            </p>
            <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
                <button class="btn btn-primary btn-lg" onclick="switchDemoUser('admin')">
                    <i class="fa-solid fa-key"></i> Switch to Admin Account (1-Click)
                </button>
                <a href="index.php" class="btn btn-outline btn-lg">Back to Homepage</a>
            </div>
        </div>
    <?php else: ?>

        <!-- Admin Portal Header -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
            <div>
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                    <span class="badge badge-green" style="background: #052e16; color: #86efac; border: 1px solid #166534; font-size: 0.76rem; padding: 4px 10px;">
                        <i class="fa-solid fa-shield-halved"></i> Central Admin Oversight
                    </span>
                    <span style="font-size: 0.82rem; color: var(--muted);">Live Platform Control • Farm-X v2.0</span>
                </div>
                <h1 style="font-size: 2rem; font-weight: 800; color: var(--dark); letter-spacing: -0.5px;">
                    Farmer Yields & User Approval Portal
                </h1>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="index.php" class="btn btn-outline btn-sm" target="_blank">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i> View Live Marketplace
                </a>
                <button class="btn btn-primary btn-sm" onclick="window.location.reload()">
                    <i class="fa-solid fa-rotate-right"></i> Refresh Data
                </button>
            </div>
        </div>

        <!-- Admin Top Metrics Cards -->
        <div class="dashboard-grid" style="margin-bottom: 30px;">
            <!-- Pending Crop Approvals -->
            <div class="dash-card" style="<?= ($pendingCropsCount > 0) ? 'border-color: #f59e0b; background: #fffbeb;' : '' ?>">
                <div class="dash-card-icon" style="background: #fef3c7; color: #b45309;">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>
                <div class="dash-card-info">
                    <h4>Pending Yield Approvals</h4>
                    <h2 style="<?= ($pendingCropsCount > 0) ? 'color: #b45309;' : '' ?>"><?= $pendingCropsCount ?></h2>
                </div>
            </div>

            <!-- Approved Live Yields -->
            <div class="dash-card">
                <div class="dash-card-icon" style="background: #dcfce7; color: #15803d;">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div class="dash-card-info">
                    <h4>Active Live Yields</h4>
                    <h2><?= $approvedCropsCount ?> <span style="font-size: 0.85rem; font-weight: normal; color: var(--muted);">/ <?= $totalCrops ?></span></h2>
                </div>
            </div>

            <!-- Farmers -->
            <div class="dash-card">
                <div class="dash-card-icon" style="background: #e0f2fe; color: #0284c7;">
                    <i class="fa-solid fa-wheat-awn"></i>
                </div>
                <div class="dash-card-info">
                    <h4>Registered Farmers</h4>
                    <h2><?= $totalFarmers ?> <span style="font-size: 0.8rem; font-weight: normal; color: var(--muted);">(<?= $pendingFarmersCount ?> pending)</span></h2>
                </div>
            </div>

            <!-- Buyers (Individual vs Bulk) -->
            <div class="dash-card">
                <div class="dash-card-icon" style="background: #f1f5f9; color: #475569;">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div class="dash-card-info">
                    <h4>Registered Buyers</h4>
                    <h2><?= $totalBuyers ?> <span style="font-size: 0.8rem; font-weight: normal; color: var(--muted);"><?= $bulkBuyersCount ?> Bulk | <?= $individualBuyersCount ?> Indiv</span></h2>
                </div>
            </div>
        </div>

        <!-- Admin Navigation Tabs -->
        <div style="display: flex; gap: 8px; border-bottom: 2px solid var(--border-color); margin-bottom: 24px; overflow-x: auto; padding-bottom: 2px;">
            <button class="admin-tab-btn active" onclick="switchAdminTab('cropsTab', this)">
                <i class="fa-solid fa-wheat-awn"></i> Farmer Yield Approvals
                <?php if ($pendingCropsCount > 0): ?>
                    <span class="badge badge-amber" style="margin-left: 6px; padding: 2px 7px;"><?= $pendingCropsCount ?> Pending</span>
                <?php endif; ?>
            </button>

            <button class="admin-tab-btn" onclick="switchAdminTab('farmersTab', this)">
                <i class="fa-solid fa-people-roof"></i> Farmer Verifications (<?= $totalFarmers ?>)
            </button>

            <button class="admin-tab-btn" onclick="switchAdminTab('buyersTab', this)">
                <i class="fa-solid fa-basket-shopping"></i> Buyer Verification (Individual & Bulk) (<?= $totalBuyers ?>)
            </button>
        </div>

        <!-- TAB 1: CROP YIELD APPROVALS -->
        <div id="cropsTab" class="admin-tab-content">
            <div class="data-table-card">
                <div style="padding: 18px 24px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--dark);">Farmer Crops & Yield Approval Queue</h3>
                        <p style="font-size: 0.82rem; color: var(--muted);">Review crops listed by farmers. Approved crops go live on the public marketplace immediately.</p>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <button class="btn btn-outline btn-sm" onclick="filterCropRows('all')">All (<?= count($allCrops) ?>)</button>
                        <button class="btn btn-outline btn-sm" style="border-color: #f59e0b; color: #b45309;" onclick="filterCropRows('pending')">Pending (<?= $pendingCropsCount ?>)</button>
                        <button class="btn btn-outline btn-sm" style="border-color: #22c55e; color: #15803d;" onclick="filterCropRows('approved')">Approved (<?= $approvedCropsCount ?>)</button>
                    </div>
                </div>

                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Crop Details</th>
                                <th>Category & Method</th>
                                <th>Farmer & Location</th>
                                <th>Harvest Stock</th>
                                <th>Price (₹)</th>
                                <th>Approval Status</th>
                                <th style="text-align: right;">Admin Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allCrops as $crop): 
                                $imgs = json_decode($crop['images'], true) ?: ['https://images.unsplash.com/photo-1574323347407-f5e1ad6d020b?w=200'];
                                $status = $crop['approval_status'] ?: 'approved';
                            ?>
                                <tr class="crop-row-item" data-status="<?= $status ?>" id="adminCropRow-<?= $crop['id'] ?>">
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 12px;">
                                            <img src="<?= htmlspecialchars($imgs[0]) ?>" alt="Crop" style="width: 52px; height: 52px; border-radius: 8px; object-fit: cover;">
                                            <div>
                                                <div style="font-weight: 750; color: var(--dark);">
                                                    <a href="listing-detail.php?id=<?= $crop['id'] ?>" target="_blank" style="color: inherit; text-decoration: none;">
                                                        <?= htmlspecialchars($crop['title']) ?>
                                                    </a>
                                                </div>
                                                <div style="font-size: 0.76rem; color: var(--muted);">
                                                    Variety: <?= htmlspecialchars($crop['variety'] ?: 'Farm Traditional') ?> • Harvest: <?= date('d M Y', strtotime($crop['harvest_date'])) ?>
                                                </div>
                                                <?php if (!empty($crop['admin_note'])): ?>
                                                    <div style="font-size: 0.72rem; color: #dc2626; margin-top: 2px;">
                                                        <strong>Note:</strong> <?= htmlspecialchars($crop['admin_note']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div><span class="badge badge-gray"><?= htmlspecialchars($crop['category']) ?></span></div>
                                        <div style="margin-top: 4px;"><span class="badge badge-green" style="font-size: 0.68rem;"><?= htmlspecialchars($crop['farming_type']) ?></span></div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: var(--dark); font-size: 0.88rem;"><?= htmlspecialchars($crop['farmer_name']) ?></div>
                                        <div style="font-size: 0.75rem; color: var(--primary-dark);"><?= htmlspecialchars($crop['farm_name'] ?: 'Family Farm') ?></div>
                                        <div style="font-size: 0.72rem; color: var(--muted);"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($crop['location']) ?></div>
                                    </td>
                                    <td>
                                        <strong><?= number_format($crop['quantity']) ?></strong> <?= htmlspecialchars($crop['unit']) ?>
                                        <div style="font-size: 0.72rem; color: var(--muted);">Min: <?= $crop['min_order_qty'] ?> <?= htmlspecialchars($crop['unit']) ?></div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 800; color: var(--primary-dark); font-size: 1.05rem;">₹<?= number_format($crop['price_per_unit'], 2) ?></div>
                                        <div style="font-size: 0.72rem; color: var(--muted);"><?= $crop['is_negotiable'] ? 'Negotiable' : 'Fixed' ?></div>
                                    </td>
                                    <td id="statusBadgeCell-<?= $crop['id'] ?>">
                                        <?php if ($status === 'approved'): ?>
                                            <span class="badge badge-green"><i class="fa-solid fa-circle-check"></i> Approved & Live</span>
                                        <?php elseif ($status === 'pending'): ?>
                                            <span class="badge badge-amber"><i class="fa-solid fa-clock"></i> Pending Review</span>
                                        <?php else: ?>
                                            <span class="badge badge-gray" style="background: #fee2e2; color: #b91c1c; border-color: #fecaca;"><i class="fa-solid fa-circle-xmark"></i> Rejected</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: inline-flex; gap: 6px; align-items: center;">
                                            <?php if ($status !== 'approved'): ?>
                                                <button class="btn btn-primary btn-sm" onclick="adminApproveCrop(<?= $crop['id'] ?>)" title="Approve and Publish to Marketplace">
                                                    <i class="fa-solid fa-check"></i> Approve
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($status !== 'rejected'): ?>
                                                <button class="btn btn-outline btn-sm" style="color: #b45309; border-color: #fde68a;" onclick="openRejectModal(<?= $crop['id'] ?>, '<?= htmlspecialchars(addslashes($crop['title'])) ?>')" title="Reject or Request Modification">
                                                    <i class="fa-solid fa-ban"></i> Reject
                                                </button>
                                            <?php endif; ?>

                                            <button class="btn btn-outline btn-sm" style="color: #ef4444;" onclick="adminDeleteCrop(<?= $crop['id'] ?>)" title="Delete Crop">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: FARMER VERIFICATIONS -->
        <div id="farmersTab" class="admin-tab-content" style="display: none;">
            <div class="data-table-card">
                <div style="padding: 18px 24px; border-bottom: 1px solid var(--border-color);">
                    <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--dark);">Farmer Verification & Profiling</h3>
                    <p style="font-size: 0.82rem; color: var(--muted);">Verify farmer credentials, agricultural location, and harvest genuineness</p>
                </div>

                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Farmer Profile</th>
                                <th>Farm & Location</th>
                                <th>Phone (10 Digits)</th>
                                <th>Active Crops</th>
                                <th>Verification Status</th>
                                <th style="text-align: right;">Admin Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allFarmers as $f): 
                                $vStatus = $f['verification_status'] ?: 'approved';
                            ?>
                                <tr id="farmerRow-<?= $f['id'] ?>">
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 12px;">
                                            <img src="<?= htmlspecialchars($f['avatar'] ?: 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=100') ?>" alt="Farmer" style="width: 44px; height: 44px; border-radius: 50%; object-fit: cover;">
                                            <div>
                                                <div style="font-weight: 750; color: var(--dark);"><?= htmlspecialchars($f['name']) ?></div>
                                                <div style="font-size: 0.74rem; color: var(--muted);"><?= htmlspecialchars($f['email']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: var(--dark); font-size: 0.88rem;"><?= htmlspecialchars($f['farm_name'] ?: 'Unspecified Farm') ?></div>
                                        <div style="font-size: 0.75rem; color: var(--muted);"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($f['location']) ?></div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: var(--slate); font-size: 0.88rem;">+91 <?= htmlspecialchars($f['phone']) ?></div>
                                        <span class="badge badge-green" style="font-size: 0.65rem;">10-digit Validated</span>
                                    </td>
                                    <td>
                                        <strong><?= $f['crop_count'] ?></strong> listed crops
                                    </td>
                                    <td id="farmerStatusBadge-<?= $f['id'] ?>">
                                        <?php if ($vStatus === 'approved'): ?>
                                            <span class="badge badge-green"><i class="fa-solid fa-circle-check"></i> Verified Grower</span>
                                        <?php elseif ($vStatus === 'pending'): ?>
                                            <span class="badge badge-amber"><i class="fa-solid fa-clock"></i> Verification Pending</span>
                                        <?php else: ?>
                                            <span class="badge badge-gray" style="background:#fee2e2; color:#b91c1c;"><i class="fa-solid fa-triangle-exclamation"></i> Suspended</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: inline-flex; gap: 6px;">
                                            <?php if ($vStatus !== 'approved'): ?>
                                                <button class="btn btn-primary btn-sm" onclick="adminApproveUser(<?= $f['id'] ?>, 'farmer')">
                                                    <i class="fa-solid fa-badge-check"></i> Verify Farmer
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($vStatus !== 'rejected'): ?>
                                                <button class="btn btn-outline btn-sm" style="color: #ef4444;" onclick="adminRejectUser(<?= $f['id'] ?>, 'farmer')">
                                                    <i class="fa-solid fa-user-xmark"></i> Suspend
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 3: BUYER VERIFICATIONS (INDIVIDUAL VS BULK) -->
        <div id="buyersTab" class="admin-tab-content" style="display: none;">
            <div class="data-table-card">
                <div style="padding: 18px 24px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <div>
                        <h3 style="font-size: 1.2rem; font-weight: 800; color: var(--dark);">Buyer Oversight: Individual vs Bulk Wholesalers</h3>
                        <p style="font-size: 0.82rem; color: var(--muted);">Differentiate retail home consumers from commercial trade wholesalers and verify business credentials.</p>
                    </div>
                </div>

                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Buyer Profile</th>
                                <th>Buyer Category</th>
                                <th>Commercial Entity / GST</th>
                                <th>Phone (10 Digits) & Location</th>
                                <th>Verification</th>
                                <th style="text-align: right;">Admin Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allBuyers as $b): 
                                $bType = $b['buyer_type'] ?: 'individual';
                                $bvStatus = $b['verification_status'] ?: 'approved';
                            ?>
                                <tr id="buyerRow-<?= $b['id'] ?>">
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 12px;">
                                            <img src="<?= htmlspecialchars($b['avatar'] ?: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100') ?>" alt="Buyer" style="width: 44px; height: 44px; border-radius: 50%; object-fit: cover;">
                                            <div>
                                                <div style="font-weight: 750; color: var(--dark);"><?= htmlspecialchars($b['name']) ?></div>
                                                <div style="font-size: 0.74rem; color: var(--muted);"><?= htmlspecialchars($b['email']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($bType === 'bulk'): ?>
                                            <span class="badge badge-amber" style="font-size: 0.78rem; padding: 4px 10px;">
                                                <i class="fa-solid fa-truck-ramp-box"></i> Bulk Wholesaler
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-blue" style="font-size: 0.78rem; padding: 4px 10px;">
                                                <i class="fa-solid fa-house-user"></i> Individual Consumer
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($bType === 'bulk'): ?>
                                            <div style="font-weight: 700; color: var(--dark); font-size: 0.88rem;"><?= htmlspecialchars($b['business_name'] ?: 'Wholesale Trading Entity') ?></div>
                                            <div style="font-size: 0.74rem; color: var(--muted);">GST/License: <code><?= htmlspecialchars($b['gst_number'] ?: 'Verified on trade') ?></code></div>
                                        <?php else: ?>
                                            <span style="font-size: 0.82rem; color: var(--muted);">Household Kitchen</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: var(--slate); font-size: 0.88rem;">+91 <?= htmlspecialchars($b['phone']) ?></div>
                                        <div style="font-size: 0.74rem; color: var(--muted);"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($b['location']) ?></div>
                                    </td>
                                    <td id="buyerStatusBadge-<?= $b['id'] ?>">
                                        <?php if ($bvStatus === 'approved'): ?>
                                            <span class="badge badge-green"><i class="fa-solid fa-circle-check"></i> Approved</span>
                                        <?php elseif ($bvStatus === 'pending'): ?>
                                            <span class="badge badge-amber"><i class="fa-solid fa-clock"></i> Pending Review</span>
                                        <?php else: ?>
                                            <span class="badge badge-gray" style="background:#fee2e2; color:#b91c1c;"><i class="fa-solid fa-circle-xmark"></i> Blocked</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: inline-flex; gap: 6px;">
                                            <?php if ($bvStatus !== 'approved'): ?>
                                                <button class="btn btn-primary btn-sm" onclick="adminApproveUser(<?= $b['id'] ?>, 'buyer')">
                                                    <i class="fa-solid fa-check"></i> Verify
                                                </button>
                                            <?php endif; ?>

                                            <?php if ($bvStatus !== 'rejected'): ?>
                                                <button class="btn btn-outline btn-sm" style="color: #ef4444;" onclick="adminRejectUser(<?= $b['id'] ?>, 'buyer')">
                                                    <i class="fa-solid fa-ban"></i> Block
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php endif; ?>
</div>

<!-- Modal: Reject Crop with Reason -->
<div class="modal-overlay" id="adminRejectModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title">⚠️ Reject Farmer Crop Yield</h3>
            <button class="modal-close" data-modal-close>&times;</button>
        </div>
        <p style="font-size: 0.88rem; color: var(--muted); margin-bottom: 16px;">
            Rejecting: <strong id="rejectCropTitleDisplay" style="color: var(--dark);"></strong>. Please provide a clear explanation so the farmer can update their harvest details.
        </p>

        <form onsubmit="handleRejectCropSubmit(event)">
            <input type="hidden" id="rejectCropId" name="listing_id">

            <div class="form-group">
                <label class="form-label">Reason for Rejection *</label>
                <select id="presetReasons" class="form-control" style="margin-bottom: 8px;" onchange="document.getElementById('rejectReasonInput').value = this.value">
                    <option value="">-- Choose Common Preset Reason --</option>
                    <option value="Photo is blurry or not clear. Please upload a clear photo of the actual harvested crop.">Photo is blurry or not clear</option>
                    <option value="Price per kg is significantly higher or lower than prevailing APMC Mandi rates.">Price discrepancy with Mandi guidelines</option>
                    <option value="Organic certification claimed but no farming practice details provided.">Missing organic practice details</option>
                    <option value="Quantity or minimum order exceeds typical logistics limit.">Quantity details incomplete</option>
                </select>
                <textarea id="rejectReasonInput" name="reason" class="form-control" rows="3" placeholder="Enter reason note that will be shown to farmer..." required></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button type="button" class="btn btn-outline" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn-primary" style="background: #dc2626; border-color: #dc2626;">
                    <i class="fa-solid fa-ban"></i> Confirm Rejection
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.admin-tab-btn {
    background: transparent;
    border: none;
    padding: 12px 20px;
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--muted);
    cursor: pointer;
    border-bottom: 3px solid transparent;
    transition: var(--transition);
    display: inline-flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
}
.admin-tab-btn:hover {
    color: var(--primary);
}
.admin-tab-btn.active {
    color: var(--primary-dark);
    border-bottom-color: var(--primary);
}
</style>

<script>
function switchAdminTab(tabId, btn) {
    document.querySelectorAll('.admin-tab-content').forEach(c => c.style.display = 'none');
    document.querySelectorAll('.admin-tab-btn').forEach(b => b.classList.remove('active'));

    const target = document.getElementById(tabId);
    if (target) target.style.display = 'block';
    if (btn) btn.classList.add('active');
}

function filterCropRows(status) {
    const rows = document.querySelectorAll('.crop-row-item');
    rows.forEach(r => {
        if (status === 'all' || r.dataset.status === status) {
            r.style.display = '';
        } else {
            r.style.display = 'none';
        }
    });
}

async function adminApproveCrop(listingId) {
    try {
        const formData = new FormData();
        formData.append('listing_id', listingId);

        const res = await fetch('api/admin.php?action=approve_crop', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message);
            const badgeCell = document.getElementById(`statusBadgeCell-${listingId}`);
            if (badgeCell) {
                badgeCell.innerHTML = '<span class="badge badge-green"><i class="fa-solid fa-circle-check"></i> Approved & Live</span>';
            }
            const row = document.getElementById(`adminCropRow-${listingId}`);
            if (row) row.dataset.status = 'approved';
        } else {
            showToast(data.message || 'Action failed', 'error');
        }
    } catch (e) {
        showToast('Server communication failed', 'error');
    }
}

function openRejectModal(listingId, title) {
    document.getElementById('rejectCropId').value = listingId;
    document.getElementById('rejectCropTitleDisplay').textContent = title;
    document.getElementById('rejectReasonInput').value = '';
    const modal = document.getElementById('adminRejectModal');
    if (modal) modal.classList.add('active');
}

async function handleRejectCropSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const listingId = formData.get('listing_id');

    try {
        const res = await fetch('api/admin.php?action=reject_crop', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message);
            const modal = document.getElementById('adminRejectModal');
            if (modal) modal.classList.remove('active');

            const badgeCell = document.getElementById(`statusBadgeCell-${listingId}`);
            if (badgeCell) {
                badgeCell.innerHTML = '<span class="badge badge-gray" style="background: #fee2e2; color: #b91c1c; border-color: #fecaca;"><i class="fa-solid fa-circle-xmark"></i> Rejected</span>';
            }
            const row = document.getElementById(`adminCropRow-${listingId}`);
            if (row) row.dataset.status = 'rejected';
        } else {
            showToast(data.message || 'Action failed', 'error');
        }
    } catch (err) {
        showToast('Server error', 'error');
    }
}

async function adminDeleteCrop(listingId) {
    if (!confirm('Are you sure you want to permanently delete this crop listing?')) return;
    try {
        const formData = new FormData();
        formData.append('listing_id', listingId);

        const res = await fetch('api/admin.php?action=delete_crop', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message);
            const row = document.getElementById(`adminCropRow-${listingId}`);
            if (row) row.remove();
        } else {
            showToast(data.message || 'Delete failed', 'error');
        }
    } catch (e) {
        showToast('Server error', 'error');
    }
}

async function adminApproveUser(userId, role) {
    try {
        const formData = new FormData();
        formData.append('user_id', userId);

        const res = await fetch('api/admin.php?action=approve_user', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message);
            const targetBadge = document.getElementById(`${role}StatusBadge-${userId}`);
            if (targetBadge) {
                targetBadge.innerHTML = '<span class="badge badge-green"><i class="fa-solid fa-circle-check"></i> Verified / Approved</span>';
            }
        }
    } catch (e) {
        showToast('Server error', 'error');
    }
}

async function adminRejectUser(userId, role) {
    if (!confirm('Are you sure you want to suspend/reject this user?')) return;
    try {
        const formData = new FormData();
        formData.append('user_id', userId);

        const res = await fetch('api/admin.php?action=reject_user', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message);
            const targetBadge = document.getElementById(`${role}StatusBadge-${userId}`);
            if (targetBadge) {
                targetBadge.innerHTML = '<span class="badge badge-gray" style="background:#fee2e2; color:#b91c1c;"><i class="fa-solid fa-circle-xmark"></i> Blocked / Suspended</span>';
            }
        }
    } catch (e) {
        showToast('Server error', 'error');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
