<?php
$pageTitle = "Register - Farm-X";
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/header.php';

$defaultRole = $_GET['role'] ?? 'farmer';
$defaultBuyerType = $_GET['buyer_type'] ?? 'individual';
?>

<div class="container" style="max-width: 640px; padding-top: 36px; padding-bottom: 60px;">
    <div style="background: #ffffff; border-radius: var(--radius-xl); padding: 36px 32px; border: 1px solid var(--border-color); box-shadow: var(--shadow-lg);">
        <div style="text-align: center; margin-bottom: 26px;">
            <div style="width: 58px; height: 58px; border-radius: 16px; background: linear-gradient(135deg, #16a34a, #15803d); color: #ffffff; display: inline-flex; align-items: center; justify-content: center; font-size: 1.6rem; margin-bottom: 12px; box-shadow: 0 4px 12px rgba(22, 163, 74, 0.25);">
                <i class="fa-solid fa-seedling"></i>
            </div>
            <h2 style="font-size: 1.75rem; font-weight: 800; color: var(--dark); margin-bottom: 6px;">Create Your Farm-X Account</h2>
            <p style="font-size: 0.9rem; color: var(--muted);">Direct agricultural trade for farmers, individual consumers & bulk wholesalers</p>
        </div>

        <form id="registerForm" onsubmit="handleRegister(event)" novalidate>
            <!-- Primary Account Role Selection -->
            <div class="form-group" style="margin-bottom: 20px;">
                <label class="form-label">I want to register as: *</label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <label id="farmerRoleCard" style="border: 2px solid <?= ($defaultRole === 'farmer') ? 'var(--primary)' : 'var(--border-color)' ?>; border-radius: var(--radius-md); padding: 14px; cursor: pointer; display: flex; align-items: center; gap: 12px; background: <?= ($defaultRole === 'farmer') ? 'var(--primary-subtle)' : '#ffffff' ?>; transition: var(--transition);">
                        <input type="radio" name="role" value="farmer" <?= ($defaultRole === 'farmer') ? 'checked' : '' ?> onchange="toggleRoleSelection('farmer')" style="accent-color: var(--primary); width: 18px; height: 18px;">
                        <div>
                            <div style="font-weight: 750; font-size: 0.95rem; color: var(--dark);"><i class="fa-solid fa-wheat-awn" style="color: var(--primary);"></i> Farmer</div>
                            <div style="font-size: 0.74rem; color: var(--muted);">Sell & list crops & yields</div>
                        </div>
                    </label>

                    <label id="buyerRoleCard" style="border: 2px solid <?= ($defaultRole === 'buyer') ? 'var(--primary)' : 'var(--border-color)' ?>; border-radius: var(--radius-md); padding: 14px; cursor: pointer; display: flex; align-items: center; gap: 12px; background: <?= ($defaultRole === 'buyer') ? 'var(--primary-subtle)' : '#ffffff' ?>; transition: var(--transition);">
                        <input type="radio" name="role" value="buyer" <?= ($defaultRole === 'buyer') ? 'checked' : '' ?> onchange="toggleRoleSelection('buyer')" style="accent-color: var(--primary); width: 18px; height: 18px;">
                        <div>
                            <div style="font-weight: 750; font-size: 0.95rem; color: var(--dark);"><i class="fa-solid fa-basket-shopping" style="color: #0284c7;"></i> Buyer</div>
                            <div style="font-size: 0.74rem; color: var(--muted);">Individual & Bulk purchase</div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Buyer Type Sub-Selector (Visible only when Buyer is selected) -->
            <div id="buyerTypeContainer" style="<?= ($defaultRole === 'buyer') ? 'display: block;' : 'display: none;' ?> margin-bottom: 22px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: var(--radius-md); padding: 16px;">
                <label class="form-label" style="margin-bottom: 8px;">Select Buyer Category: *</label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <label id="indivBuyerCard" style="border: 2px solid <?= ($defaultBuyerType === 'individual') ? '#0284c7' : 'var(--border-color)' ?>; background: <?= ($defaultBuyerType === 'individual') ? '#e0f2fe' : '#ffffff' ?>; border-radius: var(--radius-sm); padding: 12px; cursor: pointer; display: flex; align-items: flex-start; gap: 10px;">
                        <input type="radio" name="buyer_type" value="individual" <?= ($defaultBuyerType === 'individual') ? 'checked' : '' ?> onchange="toggleBuyerSubtype('individual')" style="accent-color: #0284c7; margin-top: 3px;">
                        <div>
                            <div style="font-weight: 750; font-size: 0.88rem; color: var(--dark);"><i class="fa-solid fa-house-user" style="color: #0284c7;"></i> Individual Buyer</div>
                            <div style="font-size: 0.72rem; color: var(--muted); margin-top: 2px;">Home kitchen, household fresh bags, family consumption</div>
                        </div>
                    </label>

                    <label id="bulkBuyerCard" style="border: 2px solid <?= ($defaultBuyerType === 'bulk') ? '#b45309' : 'var(--border-color)' ?>; background: <?= ($defaultBuyerType === 'bulk') ? '#fef3c7' : '#ffffff' ?>; border-radius: var(--radius-sm); padding: 12px; cursor: pointer; display: flex; align-items: flex-start; gap: 10px;">
                        <input type="radio" name="buyer_type" value="bulk" <?= ($defaultBuyerType === 'bulk') ? 'checked' : '' ?> onchange="toggleBuyerSubtype('bulk')" style="accent-color: #b45309; margin-top: 3px;">
                        <div>
                            <div style="font-weight: 750; font-size: 0.88rem; color: var(--dark);"><i class="fa-solid fa-truck-ramp-box" style="color: #b45309;"></i> Bulk Wholesaler</div>
                            <div style="font-size: 0.72rem; color: var(--muted); margin-top: 2px;">Restaurants, supermarkets, mandi traders & institutions</div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Full Name & Email -->
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Ramesh Patel / Anita Sharma" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address *</label>
                    <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
                </div>
            </div>

            <!-- Mobile Number with STRICT 10-Digit Validation -->
            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                    <label class="form-label">Mobile Number (Strict 10 Digits) *</label>
                    <span id="phoneCounter" style="font-size: 0.75rem; font-weight: 600; color: var(--muted);">0 / 10 digits</span>
                </div>
                <div style="position: relative; display: flex; align-items: center;">
                    <span style="position: absolute; left: 14px; font-weight: 700; color: var(--slate); font-size: 0.95rem;">+91</span>
                    <input type="tel" 
                           name="phone" 
                           id="phoneInput" 
                           class="form-control" 
                           style="padding-left: 52px; font-size: 1rem; letter-spacing: 1px;" 
                           placeholder="9876543210" 
                           maxlength="10" 
                           inputmode="numeric" 
                           autocomplete="tel" 
                           required>
                    <span id="phoneValidationIcon" style="position: absolute; right: 14px; font-size: 1rem; display: none;"></span>
                </div>
                <div id="phoneHelper" style="font-size: 0.76rem; color: var(--muted); margin-top: 4px;">
                    Must be exactly 10 digits starting with 6, 7, 8, or 9.
                </div>
            </div>

            <!-- Farmer Specific Fields -->
            <div id="farmerFields" style="<?= ($defaultRole === 'farmer') ? 'display: block;' : 'display: none;' ?>">
                <div class="form-group">
                    <label class="form-label">Farm / Orchard Name</label>
                    <input type="text" name="farm_name" class="form-control" placeholder="e.g. Patel Organic Agro Farms">
                </div>
            </div>

            <!-- Bulk Buyer Specific Fields -->
            <div id="bulkBuyerFields" style="<?= ($defaultRole === 'buyer' && $defaultBuyerType === 'bulk') ? 'display: block;' : 'display: none;' ?> background: #fdfdfd; border: 1px dashed #cbd5e1; border-radius: var(--radius-md); padding: 14px; margin-bottom: 16px;">
                <div style="font-size: 0.8rem; font-weight: 750; color: #b45309; text-transform: uppercase; margin-bottom: 10px;">
                    <i class="fa-solid fa-briefcase"></i> Commercial & Wholesale Credentials
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Company / Business Name *</label>
                        <input type="text" name="business_name" id="businessNameInput" class="form-control" placeholder="e.g. Singhania Food Mart Pvt Ltd">
                    </div>
                    <div class="form-group">
                        <label class="form-label">GSTIN / Mandi License (Optional)</label>
                        <input type="text" name="gst_number" class="form-control" placeholder="e.g. 07AAAAA0000A1Z5">
                    </div>
                </div>
            </div>

            <!-- Location -->
            <div class="form-group">
                <label class="form-label">District / City & State *</label>
                <input type="text" name="location" class="form-control" placeholder="e.g. Nashik, Maharashtra or Ludhiana, Punjab" required>
            </div>

            <!-- Password -->
            <div class="form-group">
                <label class="form-label">Create Secure Password *</label>
                <input type="password" name="password" class="form-control" placeholder="At least 6 characters" minlength="6" required>
            </div>

            <button type="submit" id="submitBtn" class="btn btn-primary" style="width: 100%; margin-top: 10px; padding: 13px; font-size: 1rem; border-radius: var(--radius-md);">
                <i class="fa-solid fa-user-check"></i> Register Account
            </button>
        </form>

        <div style="text-align: center; margin-top: 20px; font-size: 0.88rem; color: var(--muted);">
            Already have an account? <a href="login.php" style="color: var(--primary); font-weight: 700; text-decoration: none;">Sign In</a>
        </div>
    </div>
</div>

<script>
// Role Selection Switcher
function toggleRoleSelection(role) {
    const farmerCard = document.getElementById('farmerRoleCard');
    const buyerCard = document.getElementById('buyerRoleCard');
    const buyerTypeContainer = document.getElementById('buyerTypeContainer');
    const farmerFields = document.getElementById('farmerFields');
    const bulkBuyerFields = document.getElementById('bulkBuyerFields');

    if (role === 'farmer') {
        farmerCard.style.borderColor = 'var(--primary)';
        farmerCard.style.background = 'var(--primary-subtle)';
        buyerCard.style.borderColor = 'var(--border-color)';
        buyerCard.style.background = '#ffffff';

        farmerFields.style.display = 'block';
        buyerTypeContainer.style.display = 'none';
        bulkBuyerFields.style.display = 'none';
    } else {
        buyerCard.style.borderColor = '#0284c7';
        buyerCard.style.background = '#e0f2fe';
        farmerCard.style.borderColor = 'var(--border-color)';
        farmerCard.style.background = '#ffffff';

        farmerFields.style.display = 'none';
        buyerTypeContainer.style.display = 'block';
        
        // Check selected buyer type
        const selectedType = document.querySelector('input[name="buyer_type"]:checked')?.value || 'individual';
        toggleBuyerSubtype(selectedType);
    }
}

function toggleBuyerSubtype(type) {
    const indivCard = document.getElementById('indivBuyerCard');
    const bulkCard = document.getElementById('bulkBuyerCard');
    const bulkFields = document.getElementById('bulkBuyerFields');
    const businessNameInput = document.getElementById('businessNameInput');

    if (type === 'bulk') {
        bulkCard.style.borderColor = '#b45309';
        bulkCard.style.background = '#fef3c7';
        indivCard.style.borderColor = 'var(--border-color)';
        indivCard.style.background = '#ffffff';
        bulkFields.style.display = 'block';
        if (businessNameInput) businessNameInput.required = true;
    } else {
        indivCard.style.borderColor = '#0284c7';
        indivCard.style.background = '#e0f2fe';
        bulkCard.style.borderColor = 'var(--border-color)';
        bulkCard.style.background = '#ffffff';
        bulkFields.style.display = 'none';
        if (businessNameInput) businessNameInput.required = false;
    }
}

// STRICT 10-DIGIT MOBILE NUMBER VALIDATION LOGIC
const phoneInput = document.getElementById('phoneInput');
const phoneCounter = document.getElementById('phoneCounter');
const phoneHelper = document.getElementById('phoneHelper');
const phoneIcon = document.getElementById('phoneValidationIcon');

phoneInput.addEventListener('input', function(e) {
    // Strip anything that is not a number
    let clean = this.value.replace(/\D/g, '');
    if (clean.length > 10) {
        clean = clean.slice(0, 10);
    }
    this.value = clean;

    const len = clean.length;
    phoneCounter.textContent = `${len} / 10 digits`;

    // Validate starting digit and length
    const startsValid = clean.length > 0 ? /^[6-9]/.test(clean) : true;
    const isComplete = len === 10 && /^[6-9]\d{9}$/.test(clean);

    phoneIcon.style.display = 'block';

    if (!startsValid) {
        phoneInput.style.borderColor = '#ef4444';
        phoneHelper.style.color = '#ef4444';
        phoneHelper.textContent = '❌ Indian mobile numbers must start with 6, 7, 8, or 9.';
        phoneIcon.innerHTML = '❌';
    } else if (len > 0 && len < 10) {
        phoneInput.style.borderColor = '#f59e0b';
        phoneHelper.style.color = '#b45309';
        phoneHelper.textContent = `⚠️ Exactly 10 digits required (${10 - len} more digits needed).`;
        phoneIcon.innerHTML = '⏳';
    } else if (isComplete) {
        phoneInput.style.borderColor = '#22c55e';
        phoneHelper.style.color = '#15803d';
        phoneHelper.textContent = '✅ Perfect! Valid 10-digit mobile number.';
        phoneIcon.innerHTML = '✅';
    } else {
        phoneInput.style.borderColor = 'var(--border-color)';
        phoneHelper.style.color = 'var(--muted)';
        phoneHelper.textContent = 'Must be exactly 10 digits starting with 6, 7, 8, or 9.';
        phoneIcon.style.display = 'none';
    }
});

async function handleRegister(e) {
    e.preventDefault();
    const form = e.target;
    const phoneVal = phoneInput.value.trim();

    // Strict validation check before submission
    if (phoneVal.length !== 10 || !/^[6-9]\d{9}$/.test(phoneVal)) {
        phoneInput.focus();
        showToast('Please enter an exact 10-digit mobile number starting with 6, 7, 8, or 9', 'error');
        return;
    }

    const submitBtn = document.getElementById('submitBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Creating Account...';

    const formData = new FormData(form);

    try {
        const res = await fetch('api/auth.php?action=register', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            showToast('Account registered successfully! Welcome to Farm-X');
            setTimeout(() => window.location.href = data.redirect, 800);
        } else {
            showToast(data.message || 'Registration failed', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fa-solid fa-user-check"></i> Register Account';
        }
    } catch (err) {
        showToast('Server communication failed', 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fa-solid fa-user-check"></i> Register Account';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
