# 🚀 ProFreeHost Deployment Guide (VoltKart)

Follow these exact steps to deploy **VoltKart** on **ProFreeHost** (free shared PHP + MySQL hosting) with zero Node.js build steps and zero SMTP/email API costs.

---

## Step 1: Create Your Database on ProFreeHost
1. Sign in to **ProFreeHost** → open your site's **Control Panel (vPanel)**.
2. Go to **MySQL Databases**.
3. Create a database named `voltkart` (ProFreeHost automatically prefixes it, e.g. `epiz_12345678_voltkart`).
4. Note down these 4 values shown on the same screen:
   - **MySQL Hostname** (e.g., `sql304.epizy.com` or `sqlXXX.ezyro.com`)
   - **Database Name** (e.g., `epiz_12345678_voltkart`)
   - **Username** (e.g., `epiz_12345678`)
   - **Password** (your vPanel account password)

---

## Step 2: Import `database.sql` in phpMyAdmin
1. Inside vPanel, click **phpMyAdmin**.
2. Click your newly created database (`epiz_12345678_voltkart`) in the left sidebar.
3. Click the **Import** tab at the top.
4. Choose `database.sql` from this repository and click **Go**.
   - `database.sql` intentionally omits `CREATE DATABASE` / `USE` so ProFreeHost imports it smoothly with zero privilege errors!
5. Confirm you see 10 tables: `users`, `categories`, `products`, `product_images`, `cart_items`, `orders`, `order_items`, `order_status_history`, `returns`, `reviews`.

---

## Step 3: Set Up Google Sign-In (Firebase Authentication)
1. Go to [Firebase Console](https://console.firebase.google.com/) → **Create a project** (free Spark plan).
2. Navigate to **Authentication → Get Started → Sign-in method → Google → Enable** and save.
3. Under **Authentication → Settings → Authorized domains**, click **Add domain** and add your ProFreeHost domain (e.g., `voltkart.unaux.com` or `voltkart.ezyro.com`).
4. Go to **Project Settings → Your apps → Web (`</>`)** → register an app and copy:
   - `apiKey`
   - `authDomain`
   - `projectId`
   - `appId`

---

## Step 4: Configure `config/config.php`
Open `config/config.php` and paste your MySQL credentials and Firebase keys:

```php
define('DB_HOST', 'sqlXXX.epizy.com');
define('DB_NAME', 'epiz_12345678_voltkart');
define('DB_USER', 'epiz_12345678');
define('DB_PASS', 'YOUR_VPANEL_PASSWORD');

define('FIREBASE_API_KEY', 'AIzaSy...');
define('FIREBASE_AUTH_DOMAIN', 'your-project.firebaseapp.com');
define('FIREBASE_PROJECT_ID', 'your-project-id');
define('FIREBASE_APP_ID', '1:123456:web:abcdef');
```

> **Note:** As soon as you replace `YOUR_FIREBASE_API_KEY`, `DEMO_MODE` automatically turns `false` and live Google OAuth sign-in becomes active!
>
> **Why `VERIFY_FIREBASE_TOKEN` defaults to `false`:** ProFreeHost's free tier restricts outbound cURL requests from PHP. Keep it `false` on ProFreeHost free hosting; set it to `true` if you later migrate to paid hosting/VPS with outbound HTTPS enabled.

---

## Step 5: Upload Files to `htdocs/`
1. Connect via **FileZilla** (using FTP credentials from vPanel) or open ProFreeHost's **Online File Manager**.
2. Open the **`htdocs/`** folder (delete the default `index2.html` if present).
3. Upload **all files and folders** from this repository directly inside `htdocs/`:
   - `index.php`, `products.php`, `product.php`, `cart.php`, `checkout.php`, `orders.php`, `invoice.php`, `login.php`, `logout.php`, `.htaccess`
   - `admin/`, `api/`, `assets/`, `config/`, `delivery/`, `includes/`
   - *(Optional: skip uploading `database.sql` after importing it for extra tidiness — `.htaccess` already blocks web access to it.)*

---

## Step 6: Promote Your Google Account to Admin / Delivery Partner
1. Visit your live site URL and click **Sign In → Continue with Google**.
2. Open **phpMyAdmin → `users` table**.
3. Click **Edit** on your row and change `role` from `customer` to:
   - `admin` → unlocks `/admin/index.php`
   - `delivery` → unlocks `/delivery/index.php`
4. Or promote additional accounts anytime right inside **Admin Dashboard → Users & Roles**!

---

## Zero-Cost Delivery OTP Demo Flow
1. Student places an order on the storefront (UPI / Card / COD test mode).
2. Admin opens **Admin Dashboard → Orders & OTP**, selects a **Delivery Partner**, changes status to **`Out for Delivery`**, and clicks **Save**.
   - VoltKart automatically generates a random **4-digit OTP** stored in MySQL (`orders.delivery_otp`) — zero SMTP/SMS API needed!
3. Student opens **My Orders** (`orders.php`) and immediately sees the glowing **4-digit Delivery OTP PIN** banner.
4. Delivery Partner opens **Delivery Portal** (`delivery/index.php`), enters that exact 4-digit PIN, and clicks **Verify & Deliver**.
   - Order flips to **`Delivered`** (and marks COD orders as `Paid`) with full timeline audit history!
