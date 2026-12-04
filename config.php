<?php
// Farm-X Configuration & Database Initializer
$sessionDir = __DIR__ . '/data/sessions';
if (!is_dir($sessionDir)) {
    @mkdir($sessionDir, 0750, true);
}
if (is_dir($sessionDir) && is_writable($sessionDir)) {
    @session_save_path($sessionDir);
}

$isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

if (session_status() === PHP_SESSION_NONE) {
    @ini_set('session.use_strict_mode', '1');
    @ini_set('session.use_only_cookies', '1');
    @session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    @session_start();
}

// Security headers for web requests
if (php_sapi_name() !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// App Settings (sanitize Host header to prevent Host Header Injection)
define('APP_NAME', 'Farm-X');
define('APP_TAGLINE', 'Direct Farm-to-Buyer Yield & Crop Marketplace');
define('CURRENCY_SYMBOL', '₹');
$rawHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$safeHost = preg_match('/^[a-zA-Z0-9.\-:]+$/', $rawHost) ? $rawHost : 'localhost';
define('BASE_URL', ($isHttps ? "https" : "http") . "://" . $safeHost . str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/Farm-X')));

// SQLite Database Setup (zero-config, high performance, robust)
$dbDir = __DIR__ . '/data';
if (!is_dir($dbDir)) {
    mkdir($dbDir, 0777, true);
}
$dbFile = $dbDir . '/farmx.sqlite';

try {
    $db = new PDO("sqlite:" . $dbFile);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec("PRAGMA foreign_keys = ON;");
} catch (PDOException $e) {
    die("Database Connection Error: " . $e->getMessage());
}

// Ensure Schema exists and migrate new columns
function initializeDatabase($db) {
    $db->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'farmer', -- 'farmer', 'buyer', 'both', 'admin'
            buyer_type TEXT DEFAULT 'individual', -- 'individual', 'bulk'
            business_name TEXT,
            gst_number TEXT,
            verification_status TEXT DEFAULT 'approved', -- 'pending', 'approved', 'rejected'
            phone TEXT,
            farm_name TEXT,
            location TEXT,
            bio TEXT,
            avatar TEXT,
            rating REAL DEFAULT 4.8,
            reviews_count INTEGER DEFAULT 12,
            is_verified INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS listings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            farmer_id INTEGER NOT NULL,
            title TEXT NOT NULL,
            category TEXT NOT NULL, -- 'Grains', 'Vegetables', 'Fruits', 'Pulses', 'Spices', 'Organic Greens'
            variety TEXT,
            description TEXT,
            quantity REAL NOT NULL,
            unit TEXT NOT NULL DEFAULT 'kg', -- 'kg', 'quintal', 'ton', 'crate', 'box', 'dozen'
            min_order_qty REAL DEFAULT 1,
            price_per_unit REAL NOT NULL,
            currency TEXT DEFAULT '₹',
            is_negotiable INTEGER DEFAULT 1,
            farming_type TEXT DEFAULT '100% Organic', -- '100% Organic', 'Natural / Vedic', 'Conventional', 'Hydroponic'
            harvest_date DATE,
            shelf_life_days INTEGER DEFAULT 14,
            location TEXT NOT NULL,
            district TEXT,
            state TEXT,
            pincode TEXT,
            status TEXT DEFAULT 'available', -- 'available', 'low_stock', 'sold_out'
            approval_status TEXT DEFAULT 'approved', -- 'pending', 'approved', 'rejected'
            admin_note TEXT,
            images TEXT, -- JSON array of image URLs
            featured INTEGER DEFAULT 0,
            views_count INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (farmer_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS conversations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            listing_id INTEGER,
            farmer_id INTEGER NOT NULL,
            buyer_id INTEGER NOT NULL,
            last_message TEXT,
            last_message_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(farmer_id, buyer_id, listing_id),
            FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE SET NULL,
            FOREIGN KEY (farmer_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            conversation_id INTEGER NOT NULL,
            sender_id INTEGER NOT NULL,
            message TEXT NOT NULL,
            message_type TEXT DEFAULT 'text', -- 'text', 'offer', 'image', 'system'
            offer_data TEXT, -- JSON if offer
            is_read INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
            FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS offers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            listing_id INTEGER NOT NULL,
            buyer_id INTEGER NOT NULL,
            farmer_id INTEGER NOT NULL,
            offered_price REAL NOT NULL,
            quantity REAL NOT NULL,
            unit TEXT NOT NULL,
            note TEXT,
            status TEXT DEFAULT 'pending', -- 'pending', 'accepted', 'countered', 'rejected'
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE,
            FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (farmer_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS favorites (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            listing_id INTEGER NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(user_id, listing_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
        );
    ");

    // Dynamic schema migrations for existing databases
    migrateExistingTables($db);

    // Check if demo data is needed
    $stmt = $db->query("SELECT COUNT(*) as count FROM users");
    $userCount = $stmt->fetch()['count'];
    if ($userCount == 0) {
        seedSampleData($db);
    } else {
        ensureAdminUser($db);
    }
}

function migrateExistingTables($db) {
    try {
        // Check users columns
        $userCols = $db->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('buyer_type', $userCols)) {
            $db->exec("ALTER TABLE users ADD COLUMN buyer_type TEXT DEFAULT 'individual'");
        }
        if (!in_array('business_name', $userCols)) {
            $db->exec("ALTER TABLE users ADD COLUMN business_name TEXT");
        }
        if (!in_array('gst_number', $userCols)) {
            $db->exec("ALTER TABLE users ADD COLUMN gst_number TEXT");
        }
        if (!in_array('verification_status', $userCols)) {
            $db->exec("ALTER TABLE users ADD COLUMN verification_status TEXT DEFAULT 'approved'");
        }

        // Check listings columns
        $listingCols = $db->query("PRAGMA table_info(listings)")->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('approval_status', $listingCols)) {
            $db->exec("ALTER TABLE listings ADD COLUMN approval_status TEXT DEFAULT 'approved'");
        }
        if (!in_array('admin_note', $listingCols)) {
            $db->exec("ALTER TABLE listings ADD COLUMN admin_note TEXT");
        }
    } catch (Exception $e) {
        // Silently handle if column exists
    }
}

function ensureAdminUser($db) {
    $checkAdmin = $db->prepare("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
    $checkAdmin->execute();
    if (!$checkAdmin->fetch()) {
        $adminPwd = getenv('FARMX_DEMO_ADMIN_PASS') ?: 'admin123';
        $hashedPwd = password_hash($adminPwd, PASSWORD_DEFAULT);
        $ins = $db->prepare("
            INSERT INTO users (name, email, password, role, buyer_type, phone, location, bio, avatar, is_verified, verification_status)
            VALUES (?, ?, ?, 'admin', 'individual', '9876543210', 'Central HQ, New Delhi', 'Chief Agricultural Operations Admin for Farm-X verification and crop oversight.', 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=200&auto=format&fit=crop&q=80', 1, 'approved')
        ");
        $ins->execute(['System Administrator', 'admin@farmx.com', $hashedPwd]);
    }

    // Ensure bulk buyer attributes for Vikram
    $upd = $db->prepare("UPDATE users SET buyer_type = 'bulk', business_name = 'Singhania Wholesale Mart', gst_number = '07AAAAA0000A1Z5' WHERE email = 'vikram.buyer@farmx.com' AND (buyer_type IS NULL OR buyer_type = 'individual')");
    $upd->execute();
}

function seedSampleData($db) {
    // Passwords hashed via Bcrypt (overrideable with FARMX_DEMO_USER_PASS env var)
    $demoPwd = getenv('FARMX_DEMO_USER_PASS') ?: 'password123';
    $hashedPwd = password_hash($demoPwd, PASSWORD_DEFAULT);

    // 1. Seed Users (Farmers & Buyers)
    $farmers = [
        [
            'name' => 'Rameshwar Patil',
            'email' => 'ramesh.farmer@farmx.com',
            'role' => 'farmer',
            'phone' => '+91 98220 14589',
            'farm_name' => 'Patil Organic Agro Farms',
            'location' => 'Nashik, Maharashtra',
            'bio' => '3rd generation organic cultivator specializing in export-grade table grapes, red onions, and fresh seasonal tomatoes. Global GAP certified.',
            'avatar' => 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=200&auto=format&fit=crop&q=80',
            'rating' => 4.9,
            'reviews_count' => 38,
            'is_verified' => 1
        ],
        [
            'name' => 'Sukhdev Singh Dhillon',
            'email' => 'sukhdev.farmer@farmx.com',
            'role' => 'farmer',
            'phone' => '+91 98140 76231',
            'farm_name' => 'Dhillon Golden Fields',
            'location' => 'Ludhiana, Punjab',
            'bio' => 'Passionate grower of authentic Traditional 1121 Basmati Rice, Sharbati Golden Wheat, and Mustard. Clean water irrigated, zero pesticide.',
            'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=200&auto=format&fit=crop&q=80',
            'rating' => 4.95,
            'reviews_count' => 54,
            'is_verified' => 1
        ],
        [
            'name' => 'Lakshmi Narayana',
            'email' => 'lakshmi.farmer@farmx.com',
            'role' => 'farmer',
            'phone' => '+91 94480 32190',
            'farm_name' => 'Malnad Spices & Orchards',
            'location' => 'Chikkamagaluru, Karnataka',
            'bio' => 'Estate coffee, green cardamom, tellicherry black pepper, and premium shade-grown organic fruits directly from Western Ghats.',
            'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80',
            'rating' => 4.85,
            'reviews_count' => 29,
            'is_verified' => 1
        ]
    ];

    $buyers = [
        [
            'name' => 'Anita Sharma',
            'email' => 'anita.buyer@farmx.com',
            'role' => 'buyer',
            'phone' => '+91 99887 54321',
            'farm_name' => 'Wholesome Kitchens Ltd.',
            'location' => 'Mumbai, Maharashtra',
            'bio' => 'Procurement head sourcing fresh farm-to-table vegetables, aromatic rice, and fruits for organic store chains.',
            'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=200&auto=format&fit=crop&q=80',
            'rating' => 5.0,
            'reviews_count' => 15,
            'is_verified' => 1
        ],
        [
            'name' => 'Vikram Singhania',
            'email' => 'vikram.buyer@farmx.com',
            'role' => 'buyer',
            'phone' => '+91 98765 11223',
            'farm_name' => 'Singhania Wholesale Mart',
            'location' => 'New Delhi, Delhi',
            'bio' => 'Direct grain & pulse bulk distributor connecting verified farmers with urban cooperatives.',
            'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=200&auto=format&fit=crop&q=80',
            'rating' => 4.7,
            'reviews_count' => 42,
            'is_verified' => 1
        ]
    ];

    $insertUser = $db->prepare("
        INSERT INTO users (name, email, password, role, phone, farm_name, location, bio, avatar, rating, reviews_count, is_verified)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($farmers as $f) {
        $insertUser->execute([
            $f['name'], $f['email'], $hashedPwd, $f['role'], $f['phone'],
            $f['farm_name'], $f['location'], $f['bio'], $f['avatar'],
            $f['rating'], $f['reviews_count'], $f['is_verified']
        ]);
    }

    foreach ($buyers as $b) {
        $insertUser->execute([
            $b['name'], $b['email'], $hashedPwd, $b['role'], $b['phone'],
            $b['farm_name'], $b['location'], $b['bio'], $b['avatar'],
            $b['rating'], $b['reviews_count'], $b['is_verified']
        ]);
    }

    // 2. Seed Realistic Crops & Yield Listings
    $listings = [
        [
            'farmer_id' => 1,
            'title' => 'Fresh A-Grade Red Onions (Nashik Special)',
            'category' => 'Vegetables',
            'variety' => 'Nashik Gavran Red Onion',
            'description' => 'Crisp, pungent, and long-keeping export-grade red onions harvested just this week. Cured under natural sunshine, tight outer dry skins, no sprouting, moisture controlled. Excellent shelf life up to 4 months in dry storage.',
            'quantity' => 1500,
            'unit' => 'kg',
            'min_order_qty' => 50,
            'price_per_unit' => 28,
            'currency' => '₹',
            'is_negotiable' => 1,
            'farming_type' => '100% Organic',
            'harvest_date' => date('Y-m-d', strtotime('-5 days')),
            'shelf_life_days' => 120,
            'location' => 'Lasalgaon, Nashik',
            'district' => 'Nashik',
            'state' => 'Maharashtra',
            'pincode' => '422306',
            'status' => 'available',
            'images' => json_encode([
                'https://images.unsplash.com/photo-1618512496248-a07fe83aa8cb?w=800&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1580201092675-a0a6a6cafbb1?w=800&auto=format&fit=crop&q=80'
            ]),
            'featured' => 1,
            'views_count' => 342
        ],
        [
            'farmer_id' => 2,
            'title' => 'Traditional Extra-Long Grain 1121 Basmati Rice',
            'category' => 'Grains',
            'variety' => 'Super Basmati 1121 (Aged 1 Year)',
            'description' => 'Unadulterated authentic Himalayan watershed Basmati Rice with an intoxicating sweet aroma and kernel elongation over 2.5x upon cooking. Aged naturally in clean aerated silos for fluffy, non-sticky texture. Perfect for biryanis, fine dining, or daily premium meals.',
            'quantity' => 4500,
            'unit' => 'kg',
            'min_order_qty' => 25,
            'price_per_unit' => 110,
            'currency' => '₹',
            'is_negotiable' => 1,
            'farming_type' => 'Natural / Vedic',
            'harvest_date' => date('Y-m-d', strtotime('-30 days')),
            'shelf_life_days' => 730,
            'location' => 'Samrala Road, Ludhiana',
            'district' => 'Ludhiana',
            'state' => 'Punjab',
            'pincode' => '141114',
            'status' => 'available',
            'images' => json_encode([
                'https://images.unsplash.com/photo-1586201375761-83865001e31c?w=800&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1536304993881-ff6e9eefa2a6?w=800&auto=format&fit=crop&q=80'
            ]),
            'featured' => 1,
            'views_count' => 610
        ],
        [
            'farmer_id' => 1,
            'title' => 'Juicy Farm-Fresh Crimson Table Grapes (Sharad Seedless)',
            'category' => 'Fruits',
            'variety' => 'Sharad Seedless Black & Thomson Green',
            'description' => 'Handpicked bunch-by-bunch at peak brix sweetness (Brix 18-20+). Rich in antioxidants, crisp skin, sweet nectar crunch. Shipped in protective ventilated cardboard crates with grape-pads to preserve bloom and freshness.',
            'quantity' => 800,
            'unit' => 'kg',
            'min_order_qty' => 10,
            'price_per_unit' => 85,
            'currency' => '₹',
            'is_negotiable' => 1,
            'farming_type' => '100% Organic',
            'harvest_date' => date('Y-m-d', strtotime('-2 days')),
            'shelf_life_days' => 14,
            'location' => 'Dindori Valley, Nashik',
            'district' => 'Nashik',
            'state' => 'Maharashtra',
            'pincode' => '422202',
            'status' => 'available',
            'images' => json_encode([
                'https://images.unsplash.com/photo-1537640538966-79f369143f8f?w=800&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1596363505729-4190a9506133?w=800&auto=format&fit=crop&q=80'
            ]),
            'featured' => 1,
            'views_count' => 489
        ],
        [
            'farmer_id' => 3,
            'title' => 'Shade-Grown Tellicherry Bold Black Pepper',
            'category' => 'Spices',
            'variety' => 'TGSEB (Tellicherry Garbled Special Extra Bold)',
            'description' => 'Hand-harvested sun-dried jumbo black peppercorns grown under the canopy of silver oak and jackfruit trees in Western Ghats. High essential piperine oil content, punchy floral spice kick, deeply aromatic.',
            'quantity' => 350,
            'unit' => 'kg',
            'min_order_qty' => 5,
            'price_per_unit' => 620,
            'currency' => '₹',
            'is_negotiable' => 0,
            'farming_type' => '100% Organic',
            'harvest_date' => date('Y-m-d', strtotime('-20 days')),
            'shelf_life_days' => 500,
            'location' => 'Mudigere, Chikkamagaluru',
            'district' => 'Chikkamagaluru',
            'state' => 'Karnataka',
            'pincode' => '577132',
            'status' => 'available',
            'images' => json_encode([
                'https://images.unsplash.com/photo-1509358271058-acd22cc93898?w=800&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1599940824399-b87987ceb72a?w=800&auto=format&fit=crop&q=80'
            ]),
            'featured' => 1,
            'views_count' => 290
        ],
        [
            'farmer_id' => 1,
            'title' => 'Vine-Ripened Roma Plum Tomatoes (Naturally Sweet)',
            'category' => 'Vegetables',
            'variety' => 'Roma Plum & Cherry Mix',
            'description' => 'Sun-kissed deep red tomatoes with thick firm flesh, low wateriness, high lycopene, and rich tangy taste. Ideal for sauces, curries, canning, salads, or retail supply.',
            'quantity' => 1200,
            'unit' => 'kg',
            'min_order_qty' => 20,
            'price_per_unit' => 32,
            'currency' => '₹',
            'is_negotiable' => 1,
            'farming_type' => '100% Organic',
            'harvest_date' => date('Y-m-d', strtotime('-1 days')),
            'shelf_life_days' => 10,
            'location' => 'Niphad, Nashik',
            'district' => 'Nashik',
            'state' => 'Maharashtra',
            'pincode' => '422303',
            'status' => 'available',
            'images' => json_encode([
                'https://images.unsplash.com/photo-1592924357228-91a4daadcfea?w=800&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1546094096-0df4bcaaa337?w=800&auto=format&fit=crop&q=80'
            ]),
            'featured' => 0,
            'views_count' => 215
        ],
        [
            'farmer_id' => 2,
            'title' => 'Sharbati Whole Wheat Grain (Bhalia Gold)',
            'category' => 'Grains',
            'variety' => 'Sharbati Premium Golden Wheat',
            'description' => 'Renowned as the golden grain of India, grown in rain-fed fertile soils. High protein, golden lustrous grain that yields exceptionally soft, fluffy, sweet rotis with higher water retention.',
            'quantity' => 3000,
            'unit' => 'kg',
            'min_order_qty' => 50,
            'price_per_unit' => 45,
            'currency' => '₹',
            'is_negotiable' => 1,
            'farming_type' => 'Conventional',
            'harvest_date' => date('Y-m-d', strtotime('-45 days')),
            'shelf_life_days' => 365,
            'location' => 'Khanna Mandi, Ludhiana',
            'district' => 'Ludhiana',
            'state' => 'Punjab',
            'pincode' => '141401',
            'status' => 'available',
            'images' => json_encode([
                'https://images.unsplash.com/photo-1574323347407-f5e1ad6d020b?w=800&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1501430654243-c934cec2e1c0?w=800&auto=format&fit=crop&q=80'
            ]),
            'featured' => 0,
            'views_count' => 380
        ],
        [
            'farmer_id' => 3,
            'title' => 'Fresh Tree-Ripened Alphonso Mangoes (Devgad Origin)',
            'category' => 'Fruits',
            'variety' => 'Ratnagiri / Devgad Hapus',
            'description' => 'Naturally ripened on grass beds without carbide chemicals. Saffron golden pulp, tender fiberless texture, world-celebrated aroma and sweet royal taste. Available in 1 dozen / 2 dozen premium gift boxes.',
            'quantity' => 400,
            'unit' => 'box',
            'min_order_qty' => 2,
            'price_per_unit' => 650,
            'currency' => '₹',
            'is_negotiable' => 1,
            'farming_type' => '100% Organic',
            'harvest_date' => date('Y-m-d', strtotime('-3 days')),
            'shelf_life_days' => 12,
            'location' => 'Devgad Coastal Belt, Sindhudurg',
            'district' => 'Sindhudurg',
            'state' => 'Maharashtra',
            'pincode' => '416613',
            'status' => 'available',
            'images' => json_encode([
                'https://images.unsplash.com/photo-1553279768-865429fa0078?w=800&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1601493700631-2b16ec4b4716?w=800&auto=format&fit=crop&q=80'
            ]),
            'featured' => 1,
            'views_count' => 740
        ],
        [
            'farmer_id' => 2,
            'title' => 'Organic Yellow Split Moong Dal (Unpolished)',
            'category' => 'Pulses',
            'variety' => 'Desi Small Grain Moong Dal',
            'description' => 'Stone-ground unpolished Moong Dal retaining the natural nutrient husk and germ layer. High in plant protein and dietary fibre, cooks quickly and digests easily. Zero additives or chemical polishing.',
            'quantity' => 1200,
            'unit' => 'kg',
            'min_order_qty' => 10,
            'price_per_unit' => 135,
            'currency' => '₹',
            'is_negotiable' => 1,
            'farming_type' => '100% Organic',
            'harvest_date' => date('Y-m-d', strtotime('-15 days')),
            'shelf_life_days' => 365,
            'location' => 'Jagraon, Punjab',
            'district' => 'Ludhiana',
            'state' => 'Punjab',
            'pincode' => '142026',
            'status' => 'available',
            'images' => json_encode([
                'https://images.unsplash.com/photo-1585994192701-f1a505c817ea?w=800&auto=format&fit=crop&q=80',
                'https://images.unsplash.com/photo-1515543237350-b3eea1ec8082?w=800&auto=format&fit=crop&q=80'
            ]),
            'featured' => 0,
            'views_count' => 195
        ]
    ];

    $insertListing = $db->prepare("
        INSERT INTO listings (farmer_id, title, category, variety, description, quantity, unit, min_order_qty, price_per_unit, currency, is_negotiable, farming_type, harvest_date, shelf_life_days, location, district, state, pincode, status, images, featured, views_count)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($listings as $l) {
        $insertListing->execute([
            $l['farmer_id'], $l['title'], $l['category'], $l['variety'], $l['description'],
            $l['quantity'], $l['unit'], $l['min_order_qty'], $l['price_per_unit'], $l['currency'],
            $l['is_negotiable'], $l['farming_type'], $l['harvest_date'], $l['shelf_life_days'],
            $l['location'], $l['district'], $l['state'], $l['pincode'], $l['status'],
            $l['images'], $l['featured'], $l['views_count']
        ]);
    }

    // 3. Seed an active Chat Conversation & Messages between Anita Sharma (buyer ID 4) and Rameshwar Patil (farmer ID 1)
    $convStmt = $db->prepare("
        INSERT INTO conversations (listing_id, farmer_id, buyer_id, last_message, last_message_at)
        VALUES (1, 1, 4, 'Yes Anita ji, we can arrange 300kg packed in 25kg mesh bags tomorrow morning!', CURRENT_TIMESTAMP)
    ");
    $convStmt->execute();
    $convId = $db->lastInsertId();

    $messages = [
        [
            'sender_id' => 4,
            'message' => 'Namaste Rameshwar ji, I saw your Nashik Red Onions listing on Farm-X. Are they cured and dry? We need 300 kg for our restaurant chain in Mumbai.',
            'type' => 'text',
            'created_at' => date('Y-m-d H:i:s', strtotime('-2 hours'))
        ],
        [
            'sender_id' => 1,
            'message' => 'Namaste Anita ji! Yes, 100% naturally cured under sunshine for 4 days. Zero moisture, solid neck, 50-60mm medium-large uniform size.',
            'type' => 'text',
            'created_at' => date('Y-m-d H:i:s', strtotime('-1 hour 45 minutes'))
        ],
        [
            'sender_id' => 4,
            'message' => 'Great. Your listed price is ₹28/kg. Can you do ₹26/kg if we take 300kg regularly every fortnight?',
            'type' => 'offer',
            'offer_data' => json_encode(['price' => 26, 'quantity' => 300, 'unit' => 'kg', 'status' => 'accepted']),
            'created_at' => date('Y-m-d H:i:s', strtotime('-1 hour 15 minutes'))
        ],
        [
            'sender_id' => 1,
            'message' => 'Yes Anita ji, we can arrange 300kg packed in 25kg mesh bags tomorrow morning! I accept ₹26/kg for the recurring schedule.',
            'type' => 'text',
            'created_at' => date('Y-m-d H:i:s', strtotime('-30 minutes'))
        ]
    ];

    $msgStmt = $db->prepare("
        INSERT INTO messages (conversation_id, sender_id, message, message_type, offer_data, is_read, created_at)
        VALUES (?, ?, ?, ?, ?, 1, ?)
    ");
    foreach ($messages as $m) {
        $msgStmt->execute([
            $convId, $m['sender_id'], $m['message'], $m['type'], $m['offer_data'] ?? null, $m['created_at']
        ]);
    }
}

// Initialize tables and demo data if not yet done
initializeDatabase($db);

// Helper session functions
function getCurrentUser($db) {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
}

function getCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfRequest() {
    if (php_sapi_name() === 'cli' || defined('FARMX_CLI_TEST')) {
        return true;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return true;
    }
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $requestToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (empty($sessionToken) || empty($requestToken) || !hash_equals($sessionToken, $requestToken)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Security token mismatch. Please refresh the page and try again.']);
        exit;
    }
    return true;
}

function isDemoModeEnabled() {
    return getenv('FARMX_DISABLE_DEMO') !== '1';
}
