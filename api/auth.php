<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action === 'switch_demo') {
    $role = $_GET['role'] ?? 'farmer';
    
    // Find the primary demo user for this role
    if ($role === 'admin') {
        $stmt = $db->prepare("SELECT * FROM users WHERE role = 'admin' LIMIT 1");
    } elseif ($role === 'farmer') {
        $stmt = $db->prepare("SELECT * FROM users WHERE role = 'farmer' LIMIT 1");
    } elseif ($role === 'bulk_buyer') {
        $stmt = $db->prepare("SELECT * FROM users WHERE role = 'buyer' AND buyer_type = 'bulk' LIMIT 1");
        if (!$stmt->fetch()) {
            $stmt = $db->prepare("SELECT * FROM users WHERE email = 'vikram.buyer@farmx.com' LIMIT 1");
        }
    } else {
        // Individual buyer
        $stmt = $db->prepare("SELECT * FROM users WHERE role = 'buyer' AND (buyer_type = 'individual' OR buyer_type IS NULL) LIMIT 1");
    }
    $stmt->execute();
    $user = $stmt->fetch();

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['buyer_type'] = $user['buyer_type'] ?? 'individual';

        $redirect = 'index.php';
        if ($user['role'] === 'admin') {
            $redirect = 'admin.php';
        } elseif ($user['role'] === 'farmer') {
            $redirect = 'farmer-dashboard.php';
        }

        echo json_encode([
            'success' => true,
            'redirect' => $redirect,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'role' => $user['role'],
                'buyer_type' => $user['buyer_type'] ?? 'individual',
                'avatar' => $user['avatar']
            ]
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Demo user not found']);
    exit;
}

if ($action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please provide email and password']);
        exit;
    }

    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['buyer_type'] = $user['buyer_type'] ?? 'individual';

        $redirect = 'index.php';
        if ($user['role'] === 'admin') {
            $redirect = 'admin.php';
        } elseif ($user['role'] === 'farmer') {
            $redirect = 'farmer-dashboard.php';
        }

        echo json_encode([
            'success' => true,
            'redirect' => $redirect
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
    exit;
}

if ($action === 'register') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'farmer';
    $buyerType = $_POST['buyer_type'] ?? 'individual';
    $rawPhone = trim($_POST['phone'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $farm_name = trim($_POST['farm_name'] ?? '');
    $business_name = trim($_POST['business_name'] ?? '');
    $gst_number = trim($_POST['gst_number'] ?? '');

    if (empty($name) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Full Name, email, and password are required']);
        exit;
    }

    // STRICT 10-DIGIT MOBILE NUMBER VALIDATION
    $phoneClean = preg_replace('/[^0-9]/', '', $rawPhone);
    if (strlen($phoneClean) !== 10 || !preg_match('/^[6-9]\d{9}$/', $phoneClean)) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid mobile number! Please provide an exact 10-digit mobile number starting with 6, 7, 8, or 9.'
        ]);
        exit;
    }

    // Check duplicate email
    $check = $db->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$email]);
    if ($check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'An account with this email already exists']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $defaultAvatar = ($role === 'farmer') 
        ? 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=200&auto=format&fit=crop&q=80'
        : 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=200&auto=format&fit=crop&q=80';

    // Set verification status (Pending for admin approval)
    $verificationStatus = 'pending';

    $insert = $db->prepare("
        INSERT INTO users (name, email, password, role, buyer_type, phone, farm_name, business_name, gst_number, location, avatar, is_verified, verification_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)
    ");
    $insert->execute([
        $name, $email, $hash, $role, 
        ($role === 'buyer' ? $buyerType : 'individual'), 
        $phoneClean, 
        $farm_name, 
        $business_name, 
        $gst_number, 
        $location, 
        $defaultAvatar, 
        $verificationStatus
    ]);
    $userId = $db->lastInsertId();

    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_role'] = $role;
    $_SESSION['buyer_type'] = ($role === 'buyer' ? $buyerType : 'individual');

    echo json_encode([
        'success' => true,
        'redirect' => $role === 'farmer' ? 'farmer-dashboard.php' : 'index.php'
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
