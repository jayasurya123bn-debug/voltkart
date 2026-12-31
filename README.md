# ⚡ VoltKart — ECE & EEE Engineering E-Commerce Platform

A sleek, Flipkart-style e-commerce web application built specifically for **ECE & EEE engineering students** to shop for electronic components, sensors, tools, and project kits.

Designed to run natively on **ProFreeHost (PHP 8+ & MySQL)** with **zero Node.js build steps**, **zero MongoDB**, and **zero paid SMTP/SMS APIs**.

---

## ✨ Key Features

- **Classy Dark Tech UI** — Obsidian-slate glassmorphism cards, electric cyan accents, crisp typography (`Inter` + `JetBrains Mono`), and mobile-first responsive layout.
- **Google Sign-In Only (Firebase Auth)** — Client-side Firebase Authentication (Google Provider, modular SDK v10) synced with PHP Sessions & MySQL `users` table. Includes automatic **Lab Preview Demo Mode** (1-click Student / Delivery / Admin sign-in) until Firebase keys are configured.
- **Role-Based Access Control** — `customer` (Student), `delivery` (Delivery Partner), and `admin` (Admin), managed directly in MySQL or inside the Admin UI.
- **8 ECE/EEE Categories & 16 Realistic Seeded Products** — Microcontrollers (Arduino, ESP32, STM32, Raspberry Pi), Sensors (Ultrasonic, IR, Temp, Gas), Motors & Drivers, Breadboards, Jumper Wires, Multimeters, Soldering Kits, and Passive Components.
- **Studio Product Imagery + Dynamic Blueprint SVGs** — 13 optimized studio product renders + dynamic product-specific technical SVGs (`api/angle_svg.php`) guaranteeing zero broken links offline or on shared hosting.
- **Smart Live AJAX Search** — Real-time `fetch()` dropdown calling `api/search.php` with thumbnails, stock badges, and pricing, plus full catalog filtering by category, price, availability, and sort order.
- **Flipkart-Style Product Details Page** — Swipeable/clickable **5-angle Image Slider** (Top View, Bottom View, Side Profile, Pinout Diagram, In-Context Usage) with keyboard navigation and zoom lightbox, Technical Specifications table, quick pinout cards, and verified student reviews.
- **Cart, Coupons & Mock Checkout** — Guest `localStorage` cart seamlessly merges into MySQL upon sign-in. Student coupon **`ECE10`** gives 10% off. Free shipping above ₹499. Mock **UPI**, **Card**, and **Cash on Delivery** checkout modes.
- **Real-Time Order Timeline & In-App 4-Digit Delivery OTP** — `Order Placed → Confirmed → Packed → Out for Delivery → Delivered` timeline with timestamps. Marking an order `Out for Delivery` automatically generates a random 4-digit OTP in MySQL and displays it inside the student's **My Orders** page (zero email/SMS API cost).
- **Delivery Partner Portal** — Assigned orders with student address, clickable phone number, package summary, COD amount check, and 4-box auto-advancing **OTP PIN verifier** with brute-force attempt guard (max 5 tries).
- **Return & Replacement Portal** — Students submit damage/DOA/missing-part requests directly from delivered orders and track live status updates and admin notes.
- **Admin Dashboard** — Add/edit/delete products (with 5 multi-angle image URLs + JSON specs), manage stock, update order status & assign delivery partners, auto-generate/regenerate OTPs, moderate return requests, and assign user roles.
- **Printable Tax Invoice** — Clean printable/PDF-ready invoice view at `invoice.php?order=...`.

---

## 📁 Folder Structure (Upload Directly to `htdocs/`)

```text
voltkart/
├── .htaccess                     # Security headers & config/SQL protection
├── index.php                     # Storefront home page
├── products.php                  # Filterable catalog page
├── product.php                   # Flipkart-style PDP + 5-angle slider + specs + reviews
├── cart.php                      # Shopping cart (guest & MySQL synced)
├── checkout.php                  # Address + Mock UPI / Card / COD checkout
├── orders.php                    # My Orders, timeline, in-app 4-digit OTP & Returns portal
├── invoice.php                   # Printable tax invoice
├── login.php                     # Firebase Google Sign-In + Lab Demo Mode
├── logout.php                    # Session logout
├── admin/
│   └── index.php                 # Admin Dashboard
├── delivery/
│   └── index.php                 # Delivery Partner Portal (4-digit OTP check)
├── api/
│   ├── auth.php                  # Google Sign-In sync + guest cart merge
│   ├── search.php                # Live AJAX search API
│   ├── cart.php                  # Cart CRUD & hydration API
│   ├── reviews.php               # Product reviews API
│   ├── returns.php               # Return/replacement submission API
│   ├── delivery_verify.php       # 4-digit OTP verification endpoint
│   ├── admin_actions.php         # Admin CRUD & OTP generation endpoint
│   └── angle_svg.php             # Dynamic PCB / Side / Pinout / Schematic SVG generator
├── config/
│   ├── config.php                # App, MySQL & Firebase configuration
│   └── db.php                    # Secure PDO MySQL singleton
├── includes/
│   ├── functions.php             # CSRF, auth guards, escaping, icons & totals
│   ├── header.php                # Sticky header & live search
│   ├── footer.php                # Footer, toasts & runtime config
│   └── product_card.php          # Reusable product card partial
├── assets/
│   ├── css/style.css             # Complete custom dark-tech CSS design system
│   ├── js/                       # app.js, slider.js, cart.js, delivery.js, admin.js
│   └── images/products/          # Optimized studio renders & vector artwork
├── database.sql                  # Full MySQL schema + 16 seeded ECE/EEE products
└── DEPLOYMENT_PROFREEHOST.md     # Step-by-step ProFreeHost setup guide
```

---

## ⚡ Quick Start (Local PHP / XAMPP / Laragon)

1. Import `database.sql` into a local MySQL database named `voltkart`.
2. Update `config/config.php` with your local credentials (`localhost`, `voltkart`, `root`, `''`).
3. Start PHP built-in server or open in XAMPP:
   ```bash
   php -S localhost:8080
   ```
4. Open `http://localhost:8080` and click **Sign In** — use the **Lab Preview Demo Mode** buttons to test Student, Delivery Partner (seeded active order `VK-2026-1001`, OTP **`4829`**), and Admin instantly!

For live hosting, follow **[DEPLOYMENT_PROFREEHOST.md](DEPLOYMENT_PROFREEHOST.md)**.

---

## 🔒 Security Highlights

- 100% **PDO Prepared Statements** across every SQL query (`ATTR_EMULATE_PREPARES => false`).
- **CSRF protection** on all mutating `POST` requests and JSON APIs.
- **Strict output escaping** (`htmlspecialchars(..., ENT_QUOTES | ENT_HTML5, 'UTF-8')`).
- **Transactional checkout** with row-level stock locking (`FOR UPDATE`).
- **Hardened session cookies** (`HttpOnly`, `SameSite=Lax`, `session_regenerate_id(true)` on login).
- **OTP brute-force guard** (constant-time `hash_equals` check, max 5 failed attempts before Admin must regenerate).
- **`.htaccess`** blocks direct HTTP access to `config.php`, `db.php`, and `database.sql`.
