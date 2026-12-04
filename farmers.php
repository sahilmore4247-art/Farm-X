<?php
$pageTitle = "Verified Farmers Directory - Farm-X";
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/header.php';

// Fetch all registered farmers
$stmt = $db->query("
    SELECT u.*, 
           COUNT(l.id) as total_listings,
           GROUP_CONCAT(DISTINCT l.category) as categories_grown
    FROM users u
    LEFT JOIN listings l ON u.id = l.farmer_id
    WHERE u.role = 'farmer'
    GROUP BY u.id
    ORDER BY u.rating DESC
");
$farmers = $stmt->fetchAll();
?>

<div class="container" style="padding-top: 16px;">
    <!-- Page Header -->
    <div style="text-align: center; max-width: 650px; margin: 16px auto 36px auto;">
        <span class="badge badge-green" style="margin-bottom: 8px;"><i class="fa-solid fa-wheat-awn"></i> Direct Grower Network</span>
        <h1 style="font-size: 2.2rem; font-weight: 800; color: var(--dark); margin-bottom: 10px;">Meet Our Verified Farmers</h1>
        <p style="color: var(--muted); font-size: 0.95rem;">Connect directly with hardworking cultivators producing organic grains, fresh vegetables, sweet fruits, and pure spices across India.</p>
    </div>

    <!-- Farmers Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 28px; margin-bottom: 48px;">
        <?php foreach ($farmers as $f): 
            $cats = explode(',', $f['categories_grown'] ?? '');
        ?>
            <div style="background: #ffffff; border-radius: var(--radius-lg); border: 1px solid var(--border-color); padding: 24px; box-shadow: var(--shadow-sm); display: flex; flex-direction: column;">
                <div style="display: flex; gap: 16px; align-items: center; margin-bottom: 16px;">
                    <img src="<?= htmlspecialchars($f['avatar'] ?: 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=150') ?>" alt="Farmer" style="width: 64px; height: 64px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary-border);">
                    <div>
                        <div style="font-size: 1.15rem; font-weight: 800; color: var(--dark); display: flex; align-items: center; gap: 6px;">
                            <?= htmlspecialchars($f['name']) ?>
                            <i class="fa-solid fa-circle-check" style="color: #22c55e; font-size: 0.9rem;" title="Verified Grower"></i>
                        </div>
                        <div style="font-size: 0.85rem; color: var(--primary-dark); font-weight: 600;"><?= htmlspecialchars($f['farm_name'] ?: 'Certified Farm') ?></div>
                        <div style="font-size: 0.78rem; color: var(--muted);"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($f['location']) ?></div>
                    </div>
                </div>

                <p style="font-size: 0.88rem; color: var(--slate); line-height: 1.55; margin-bottom: 16px; flex: 1;">
                    <?= htmlspecialchars($f['bio'] ?: 'Passionate farmer bringing fresh harvests directly to buyers with zero middle agents.') ?>
                </p>

                <!-- Crops grown tags -->
                <div style="margin-bottom: 18px;">
                    <div style="font-size: 0.72rem; text-transform: uppercase; color: var(--muted); font-weight: 700; margin-bottom: 6px;">Produces:</div>
                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                        <?php foreach ($cats as $c): if(empty($c)) continue; ?>
                            <span class="badge badge-gray" style="font-size: 0.72rem;"><?= htmlspecialchars(trim($c)) ?></span>
                        <?php endforeach; ?>
                        <span class="badge badge-green" style="font-size: 0.72rem;"><?= $f['total_listings'] ?> Crops Active</span>
                    </div>
                </div>

                <!-- Footer with rating and contact action -->
                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border-color); padding-top: 14px; margin-top: auto;">
                    <div>
                        <span style="font-size: 0.95rem; font-weight: 800; color: #b45309;">★ <?= number_format($f['rating'], 1) ?></span>
                        <span style="font-size: 0.75rem; color: var(--muted);">(<?= $f['reviews_count'] ?> reviews)</span>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <?php if (!empty($f['phone'])): ?>
                            <a href="tel:<?= htmlspecialchars($f['phone']) ?>" class="btn btn-outline btn-sm" title="Call Farmer">
                                <i class="fa-solid fa-phone"></i>
                            </a>
                        <?php endif; ?>
                        <a href="index.php?farmer=<?= urlencode($f['name']) ?>" class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-basket-shopping"></i> View Harvest
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
