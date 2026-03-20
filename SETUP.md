# PAN Card Services — Complete Setup & Deployment Guide

> **For: Hosting Client / Server Administrator**
> Last Updated: March 2026

---

## Requirements (Server ke liye)

| Requirement | Minimum Version |
|-------------|----------------|
| PHP | 8.0 or higher |
| MySQL / MariaDB | 5.7 / 10.3 or higher |
| Apache / Nginx | Any recent version |
| cURL Extension | Enabled |
| PDO + PDO_MySQL | Enabled |
| OpenSSL Extension | Enabled |
| Fileinfo Extension | Enabled |

---

## Step 1 — .env File Configure Karo

Project root mein `.env` file kholо aur niche di gayi values apni fill karo:

```env
# ── Database ─────────────────────────────────────────────────
DB_HOST=localhost
DB_USER=pan_user              # Apna DB username
DB_PASS=YourStrongPassword123!  # Apna DB password
DB_NAME=pancards_db

# ── Admin Credentials ────────────────────────────────────────
# Yeh admin panel login ke liye hain
ADMIN_NAME=Your Name
ADMIN_EMAIL=youremail@yourdomain.com
ADMIN_PASSWORD=YourAdminPassword@123

# ── App Settings ─────────────────────────────────────────────
APP_ENV=production                         # ZAROOR "production" hi rakhna
APP_URL=https://yourdomain.com             # Apna actual domain (https ke saath)

# ── PAN API ───────────────────────────────────
# Yeh values IEIL / NSDL Agent Portal se milti hain
PAN_API_URL=https://www.ieiletds.com/Auth/Authorizer.aspx
PAN_API_VERIFY_SSL=true                    # Production pe hamesha true
PAN_API_AUTH_CODE_URL=https://emsapi.ieiletds.com/api/v1/Auth/GetAuthCode
PAN_API_PORTAL_URL=https://www.ieiletds.com/Auth/Authorizer.aspx
PAN_API_CALLBACK_URL=https://yourdomain.com/pan_api_callback.php
PAN_API_CLIENT_ID=YOUR_CLIENT_ID           # IEIL portal se milega
PAN_API_CLIENT_PASSWORD=YOUR_CLIENT_PASS   # IEIL portal se milega
PAN_API_CLIENT_ID_STEP2=YOUR_CLIENT_ID_2   # IEIL portal se milega
PAN_API_ENCRYPTION_KEY=YOUR_ENC_KEY        # IEIL portal se milega
PAN_API_AUTHKEY=14024001
PAN_API_CALLBACK_DECRYPT_KEY=YOUR_DECRYPT_KEY  # IEIL portal se milega
PAN_API_AGENT_ID=YOUR_AGENT_ID             # IEIL portal se milega
PAN_API_SUBAGENT_ID=YOUR_SUBAGENT_ID       # IEIL portal se milega
PAN_API_SCOPE=3

# ── Payment Gateway (Razorpay) ───────────────────────────────
# Razorpay Dashboard → Settings → API Keys → LIVE keys copy karo
PAYMENT_GW_KEY=rzp_live_XXXXXXXXXXXXXXXXXX  # Live Key ID
PAYMENT_GW_SECRET=YOUR_LIVE_KEY_SECRET      # Live Key Secret
PAYMENT_GW_MODE=live                        # ZAROOR "live" rakhna
PAYMENT_FEE=107
```

> **Note:** `.env` file kisi ko share mat karo. Yeh sensitive credentials hain.

---

## Step 2 — Admin Account Create Karo

`.env` mein jo `ADMIN_EMAIL` aur `ADMIN_PASSWORD` set kiya hai — wo **automatically** use hoga jab pehli baar admin **login** karta hai? Nahi — pehle ek baar database mein insert karna hoga.

**phpMyAdmin → pancards_db → SQL tab mein yeh run karo:**

```sql
INSERT INTO users (name, email, password, role, status)
VALUES (
  'Your Admin Name',
  'youremail@yourdomain.com',
  '$2y$10$REPLACE_WITH_HASHED_PASSWORD',
  'admin',
  'active'
);
```

**Password hash generate karne ke liye** — server pe ek temporary file banao:

1. `generate_hash.php` naam ki file apne server ki root mein banao:
```php
<?php
echo password_hash('YourAdminPassword@123', PASSWORD_DEFAULT);
```
2. Browser mein visit karo: `https://yourdomain.com/generate_hash.php`
3. Output copy karo (yahi hash SQL mein daalna hai)
4. **Turant `generate_hash.php` delete karo!**

---

## Step 3 — File Permissions Set Karo

SSH ya cPanel File Manager se:

```bash
# Storage folder mein uploads hote hain — write permission chahiye
chmod 755 storage/
chmod 755 storage/uploads/
```

Ya cPanel → File Manager → `storage/uploads/` → Permissions → `755`

---

## Step 4 — Razorpay Live Keys Kahan se Milenge

1. [razorpay.com](https://razorpay.com) pe login karo
2. **Settings** → **API Keys** pe jao
3. **Generate Live Mode API Key** pe click karo
4. **Key ID** → `.env` mein `PAYMENT_GW_KEY` mein daalo
5. **Key Secret** → `.env` mein `PAYMENT_GW_SECRET` mein daalo

> **Important:** Secret key sirf ek baar dikhti hai — turant copy karo!

---

## Step 5 — Verify Karo (Test karo)

Setup ke baad yeh check karo:

| Check | URL |
|-------|-----|
| Homepage load hoti hai | `https://yourdomain.com/` |
| Admin login kaam karta hai | `https://yourdomain.com/login.php` |
| Application track hoti hai | `https://yourdomain.com/track.php` |

---

## Step 6 — Security Checklist (Must Do)

- [ ] `.env` file ka direct browser access block karo — Apache ke liye `.htaccess` mein add karo:

```apache
# .htaccess (project root mein)
<Files ".env">
    Order allow,deny
    Deny from all
</Files>
```

- [ ] Yeh test files **DELETE** kar do (agar abhi bhi hain):
  - `public/test_db.php`
  - `public/setup_admin.php`
  - `public/delete_users.php`
  - `public/pan_api_mock_gateway.php`
  - `generate_hash.php` (Step 2 ke baad)

- [ ] HTTPS (SSL) enable karo — cPanel mein **Let's Encrypt** free SSL milta hai
- [ ] Database password strong rakho (letters + numbers + symbols)

---

## Folder Structure Overview

```
pancard-project/
├── .env                  ← Sari credentials yahan hain (server pe hi rakho)
├── .htaccess             ← Apache rules
├── database.sql          ← Database import ke liye
├── config/
│   └── database.php      ← .env read karta hai — change mat karo
├── public/               ← Main user-facing pages
│   ├── index.php         ← Homepage
│   ├── login.php         ← Admin/Operator login
│   ├── new-pan-application.php
│   ├── pan-correction.php
│   └── track.php
├── admin/                ← Admin panel
├── operator/             ← Operator panel
├── app/                  ← Backend models & services
├── templates/            ← PAN form templates
└── storage/
    └── uploads/          ← User uploaded documents (write permission chahiye)
```

---

