# 🚀 InfiniteGrow Club — Setup Guide

## Step 1: Start XAMPP

1. Open **XAMPP Control Panel**
2. Click **Start** on both:
   - ✅ **Apache**
   - ✅ **MySQL**
3. Both should show green "Running"

---

## Step 2: Import the Database

1. Open your browser → go to: **http://localhost/phpmyadmin**
2. Click **"New"** in the left sidebar
3. Database name: `infinitegrow` → click **Create**
4. Click **Import** tab (top bar)
5. Click **Choose File** → navigate to:
   `c:\xampp\htdocs\Infinitegrow\sql\infinitegrow.sql`
6. Click **Go** (bottom of page)
7. ✅ You should see "Import has been successfully finished"

---

## Step 3: Verify Database Credentials

Open: `c:\xampp\htdocs\Infinitegrow\includes\db.php`

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'infinitegrow');
define('DB_USER', 'root');   // default XAMPP
define('DB_PASS', '');       // default XAMPP = empty
```

If your MySQL has a password, update `DB_PASS`.

---

## Step 4: Open the Site

| URL | Purpose |
|---|---|
| http://localhost/Infinitegrow/ | Landing Page |
| http://localhost/Infinitegrow/register.php | Register new user |
| http://localhost/Infinitegrow/login.php | User Login |
| http://localhost/Infinitegrow/admin/ | Admin Login |

---

## Step 5: Admin Login

| Field | Value |
|---|---|
| Username | `admin` |
| Password | `Admin@123` |

> ⚠️ **Change this password immediately** after first login via Admin → Settings

---

## Step 6: First-Time Admin Setup (Important!)

After logging into admin panel:

1. Go to **Admin → Settings**
2. Set your **UPI ID** (e.g., `yourname@paytm`)
3. **Upload your UPI QR Code** image
4. Set site name, commission % if needed
5. Click **Save**

---

## Step 7: Create the First Investor (Root User)

The first user has a special case — they need to be registered **without a referral code** (since no one is above them). 

**Option A (Manual DB insert):**
```sql
INSERT INTO users (username, email, mobile, password_hash, plain_password, referral_code, status)
VALUES ('founder', 'founder@gmail.com', '9999999999', 
  '$2y$12$KHGumbqloFtWgJzpW9v3j.xDgnro5XgKqZFpzGMArY1tFdKKpsMe2',
  'Admin@123', 'IG-MASTER', 'active');
```
This creates user `founder` with referral code `IG-MASTER` and password `Admin@123`.

**Then all other users** register using `IG-MASTER` as the referral code (or codes of users already in the tree).

---

## 📂 File Structure Summary

```
Infinitegrow/
├── index.php          ← Public landing page
├── register.php       ← User registration
├── login.php          ← User login
├── logout.php
│
├── user/
│   ├── dashboard.php  ← Main user panel
│   ├── deposit.php    ← Make deposit (UPI/bank)
│   ├── my_tree.php    ← Binary tree view (D3.js)
│   ├── wallet.php     ← Wallet & withdrawals
│   ├── transactions.php
│   ├── profile.php
│   └── partials/sidebar.php
│
├── admin/
│   ├── index.php      ← Admin login
│   ├── dashboard.php  ← Admin overview
│   ├── users.php      ← All users management
│   ├── deposits.php   ← ⭐ Approve/reject deposits
│   ├── commissions.php
│   ├── withdrawals.php
│   ├── tree_view.php
│   ├── settings.php
│   └── partials/sidebar.php
│
├── includes/
│   ├── db.php
│   ├── auth.php
│   ├── functions.php
│   ├── binary_engine.php  ← ⭐ Core commission logic
│   └── mailer.php
│
├── api/
│   ├── check_referral.php
│   └── get_tree.php
│
├── assets/
│   ├── css/main.css, user.css, admin.css
│   └── uploads/       ← Screenshots & QR codes go here
│
└── sql/infinitegrow.sql
```

---

## ⚙️ cPanel Deployment (Production)

1. **Upload** all files to your domain's `public_html` or a subdirectory
2. **Create MySQL DB** in cPanel → MySQL Databases
3. **Import** `sql/infinitegrow.sql` via phpMyAdmin
4. **Update** `includes/db.php` with cPanel DB credentials:
   ```php
   define('DB_USER', 'cpanelusername_dbuser');
   define('DB_PASS', 'your_db_password');
   define('DB_NAME', 'cpanelusername_infinitegrow');
   ```
5. **Update** `BASE_URL` in `includes/functions.php`:
   ```php
   define('BASE_URL', 'https://yourdomain.com');
   ```
6. **Create** `assets/uploads/` folder and set permissions to `755`

---

## 🔑 How Commission Works (Quick Reference)

| Event | Who Gets Paid | How Much |
|---|---|---|
| User B deposits ₹1,000 using A's referral | **A gets** 8% of ₹1,000 = **₹80** instantly |  |
| Left leg total matches right leg total | **Parent gets** 8% of matched amount | Carry-forward remainder |

> **Key:** Admin must **Approve** a deposit for commissions to fire. Pending deposits do NOT trigger commissions.
