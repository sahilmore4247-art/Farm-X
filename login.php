<?php
$pageTitle = "Login - Farm-X";
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="max-width: 520px; padding-top: 40px; padding-bottom: 60px;">
    <div style="background: #ffffff; border-radius: var(--radius-xl); padding: 36px; border: 1px solid var(--border-color); box-shadow: var(--shadow-md);">
        <div style="text-align: center; margin-bottom: 24px;">
            <div style="width: 56px; height: 56px; border-radius: 16px; background: #dcfce7; color: #15803d; display: inline-flex; align-items: center; justify-content: center; font-size: 1.6rem; margin-bottom: 12px;">
                <i class="fa-solid fa-lock"></i>
            </div>
            <h2 style="font-size: 1.65rem; font-weight: 800; color: var(--dark); margin-bottom: 6px;">Sign In to Farm-X</h2>
            <p style="font-size: 0.88rem; color: var(--muted);">Direct access for farmers listing yields and buyers sourcing fresh crops</p>
        </div>

        <!-- 1-Click Instant Demo Login Box -->
        <div style="background: var(--page-bg); border-radius: var(--radius-md); padding: 18px; border: 1px dashed var(--primary-border); margin-bottom: 24px;">
            <div style="font-size: 0.82rem; font-weight: 750; color: var(--primary-dark); text-transform: uppercase; margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between;">
                <span><i class="fa-solid fa-bolt" style="color: #f59e0b;"></i> 1-Click Instant Demo Access</span>
                <span style="font-size: 0.7rem; color: var(--muted);">Click any role:</span>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <button type="button" class="btn btn-sm" style="background: #0f172a; color: white;" onclick="switchDemoUser('admin')">
                    <i class="fa-solid fa-shield-halved"></i> Admin Portal
                </button>
                <button type="button" class="btn btn-primary btn-sm" onclick="switchDemoUser('farmer')">
                    <i class="fa-solid fa-wheat-awn"></i> Demo Farmer
                </button>
                <button type="button" class="btn btn-outline btn-sm" style="border-color: #0284c7; color: #0284c7;" onclick="switchDemoUser('buyer')">
                    <i class="fa-solid fa-house-user"></i> Indiv. Buyer
                </button>
                <button type="button" class="btn btn-secondary btn-sm" onclick="switchDemoUser('bulk_buyer')">
                    <i class="fa-solid fa-truck-ramp-box"></i> Bulk Buyer
                </button>
            </div>
            <div style="font-size: 0.72rem; color: var(--muted); text-align: center; margin-top: 10px;">
                Instant authentication without typing — test all role capabilities!
            </div>
        </div>

        <div style="position: relative; text-align: center; margin-bottom: 24px;">
            <hr style="border: none; border-top: 1px solid var(--border-color);">
            <span style="position: absolute; top: -10px; left: 50%; transform: translateX(-50%); background: #ffffff; padding: 0 12px; font-size: 0.78rem; color: var(--muted); text-transform: uppercase;">Or Login With Password</span>
        </div>

        <form id="loginForm" onsubmit="handleLogin(event)">
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="name@example.com" value="ramesh.farmer@farmx.com" required>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••" value="password123" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 8px; padding: 12px;">
                <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In
            </button>
        </form>

        <div style="text-align: center; margin-top: 20px; font-size: 0.88rem; color: var(--muted);">
            Don't have an account? <a href="register.php" style="color: var(--primary); font-weight: 700; text-decoration: none;">Register Here</a>
        </div>
    </div>
</div>

<script>
async function handleLogin(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);

    try {
        const res = await fetch('api/auth.php?action=login', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            showToast('Login successful! Redirecting...');
            setTimeout(() => window.location.href = data.redirect, 700);
        } else {
            showToast(data.message || 'Login failed', 'error');
        }
    } catch (err) {
        showToast('Server communication failed', 'error');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
