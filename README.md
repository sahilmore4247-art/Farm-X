# Farm-X 🌾 Direct Farm-to-Buyer Yield & Crop Marketplace

**Farm-X** is an interactive, modern agricultural web platform connecting farmers directly with individual buyers, restaurants, and bulk purchasers. Farmers can list their crops, harvest yields, fruits, and vegetables with photos, stock quantities, and expected prices. Buyers can browse, filter, inspect freshness, make custom price offers, and **chat directly with farmers in real-time** to secure perfect grains, vegetables, and fruits.

---

## 🌟 Key Features & Updates

### 🛡️ Admin Portal (`admin.php`):
- **Central Oversight Dashboard**:
  - Real-time KPIs: Pending Crop Approvals, Active Live Yields, Registered Farmers, and Registered Buyers.
- **Crop Yield Approval System**:
  - Review all farmer crop submissions (variety, harvest date, photo, expected price, organic method).
  - 1-Click **Approve Crop** (immediately makes it live on the public marketplace).
  - 1-Click **Reject Crop with Reason Note** (farmers receive instant feedback to correct details).
  - Permanent crop deletion / moderation.
- **Farmer Data Verification**:
  - Review and verify farmer identity, farm credentials, and APMC mandi locality.
- **Buyer Management (Individual vs Bulk)**:
  - Verify individual household consumers vs bulk commercial wholesalers (GST / company name).

### 🛒 Individual Buyer vs Bulk Wholesaler Channels:
- **Individual Household Buyers**:
  - Small order sizes (5kg - 25kg) for household fresh kitchens.
  - Direct communication with growers regarding pesticides and harvest dates.
- **Bulk Commercial Wholesalers & Mandi Traders**:
  - Multi-Quintal & Metric Ton procurement with company / business names and GSTIN tracking.
  - In-app formal quotation and bulk price negotiation.

### 📱 Strict 10-Digit Mobile Validation:
- Registration strictly enforces exact **10-digit Indian mobile numbers** (`[6-9]\d{9}`).
- Rejects numbers under or over 10 digits (including 5-digit inputs) with live UI character counter and backend validation.

### 🎨 Revamped Modern Homepage (`index.php`):
- **High-Impact 2-Column Hero**:
  - Direct harvest search pill, trust badges, and live platform statistics.
  - Interactive **Live Harvest Spotlight Card** with glowing price pill, harvest freshness timeline, and farmer profile.
- **APMC Mandi Daily Live Price Ticker**:
  - Running ribbon with indicative daily market rates for Basmati Rice, Sharbati Wheat, Nashik Onions, Devgad Mangoes, and spices with daily percentage trends.
- **Dual Buyer Segment Showcase**:
  - Visual breakdown comparing advantages for retail consumers vs commercial bulk buyers.
- **Visual Harvest Category Grid**:
  - Interactive photography cards for Grains, Vegetables, Fruits, Pulses, and Spices.
- **Live Marketplace Explorer**:
  - Shows only **admin-approved** crops with real-time live search, category pills, and farming method filters.

---

## 🚀 How to Run in XAMPP

### Option 1: Via XAMPP Apache
1. Open your **XAMPP Control Panel**.
2. Click **Start** on **Apache**.
3. Open your browser and navigate to:
   ```
   http://localhost/Farm-X
   ```

### Option 2: Via PHP Built-in Server
From PowerShell or Command Prompt inside `c:\xampp\htdocs\Farm-X`:
```powershell
php -S localhost:8000
```
Then visit `http://localhost:8000` in your browser.

---

## ⚡ Instant 1-Click Demo Accounts

Farm-X includes a floating top demo bar for 1-click account switching without typing credentials:
- **🛡️ Super Admin**: `admin@farmx.com` | Password: `admin123`
- **🌾 Demo Farmer**: `Rameshwar Patil` (Patil Organic Agro Farms, Nashik)
- **🛒 Individual Buyer**: `Anita Sharma` (Mumbai Kitchens)
- **🏢 Bulk Wholesaler**: `Vikram Singhania` (Singhania Wholesale Mart, Delhi)

---

## 📁 Project Architecture

```
Farm-X/
├── admin.php            # Comprehensive Admin Portal (Yield & User Approvals)
├── api/
│   ├── admin.php        # Admin approval, rejection, and verification API
│   ├── auth.php         # Authentication & strict 10-digit phone validator
│   ├── chat.php         # Real-time messages & in-chat offer negotiation API
│   ├── favorites.php    # Toggle crop bookmarks API
│   ├── listings.php     # Create, status-toggle, & crop approval API
│   └── offers.php       # Formal quotation & negotiation API
├── assets/
│   ├── css/
│   │   └── style.css    # Modern UI styling, hero showcase, mandi ticker
│   └── js/
│       └── app.js       # Live search, chat engine, modals, calculator
├── data/
│   └── farmx.sqlite     # Auto-migrating SQLite database
├── includes/
│   ├── header.php       # Nav, demo switcher, unread message badges, admin link
│   └── footer.php       # Farmer helpline, quick links, footer
├── uploads/             # Farmer uploaded crop photos
├── config.php           # Database schema, dynamic migrations & sample data
├── index.php            # Redesigned marketplace & live produce catalog
├── listing-detail.php   # Detailed crop page with live price calculator
├── chat.php             # Full-featured real-time buyer-farmer messenger
├── farmer-dashboard.php # Farmer stock management & crop approval badges
├── buyer-dashboard.php  # Buyer saved crops, individual vs bulk profiles
├── farmers.php          # Verified farmers directory
├── login.php            # Login with 1-click demo buttons
├── register.php         # Farmer & Individual/Bulk Buyer registration
└── database.sql         # Optional MySQL schema for phpMyAdmin
```
