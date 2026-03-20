# PAN Card Services Web Application

This web application provides an automated multi-step platform to apply for various PAN card services (New PAN, Correction, Duplicate, Minors, Entity accounts, etc.), complete with Razorpay payment gateway integration, document uploads, and an administrative dashboard to manage user applications.

## Prerequisites
To host and run this web application from scratch, you will need the following installed:
1. **PHP:** version 8.0 or newer.
2. **Web Server:** Apache (commonly used via XAMPP/WAMP on Windows or native Apache on Linux) or Nginx.
3. **Database Engine:** MySQL or MariaDB.
4. **Composer** (Optional but recommended for robust dependency management, though the current app appears natively built).

*(If you are running this locally on a Windows machine, installing [XAMPP](https://www.apachefriends.org/index.html) will provide Apache, MySQL, and PHP together in one package.)*

---

## 🚀 Setup Instructions (A to Z)

### 1. Download and Extract the Project
- Once you clone or extract the project zip, place the folder (`pancard-project`) in your web server's public directory. 
  - For XAMPP: Place it inside `C:\xampp\htdocs\pancard-project`
  - For WAMP: Place it inside `C:\wamp64\www\pancard-project`

### 2. Configure the Environment File (`.env`)
The project relies on a `.env` file to manage sensitive API keys and database credentials securely.
Look for the `.env` file in the root folder. If it does not exist, create a new file named `.env` and configure the following parameters:

```env
# ── Database ─────────────────────────────────────────────────
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=pancards_db

# ── Admin Credentials ────────────────────────────────────────
ADMIN_NAME=System Admin
ADMIN_EMAIL=sachinacz15@gmail.com
ADMIN_PASSWORD=Sachin@12

# ── App Settings ─────────────────────────────────────────────
APP_ENV=development
APP_URL=http://localhost/pancard-project

# ── Payment Gateway (Razorpay) ────────────────────────────────
PAYMENT_GW_KEY=rzp_test_SLefB2cS88aiqr
PAYMENT_GW_SECRET=etTPFWjxm9vS4IrxPDkQsNlA
PAYMENT_GW_MODE=sandbox
PAYMENT_FEE=107
```

**Customization Notes:**
- **Database (`DB_PASS` / `DB_USER`):** Adjust these according to your local or live MySQL server credentials (usually `root` and an empty password in local XAMPP environments).
- **App URL (`APP_URL`):** If you are hosting on a live domain, change this to your domain (e.g., `https://my-pan-services.com`).
- **Payment Gateway (`PAYMENT_GW_KEY` / `PAYMENT_GW_SECRET`):** Replace these with your live Razorpay credentials when launching for production. The keys above are test keys.

### 3. Setup the Database
The project includes a robust administrative panel. The database needs to be initialized.

1. Open your browser and go to `http://localhost/phpmyadmin` (assuming XAMPP).
2. Create a new empty database named `pancards_db` (or whatever you named `DB_NAME` in the `.env` file).
3. The platform features an auto-installer file for the Admin user and necessary tables.
   Open your browser and navigate to:
   ```
   http://localhost/pancard-project/public/setup_admin.php
   ```
   *(This script will automatically detect the empty database and create the required structure, as well as the initial Admin login based on the `ADMIN_EMAIL` and `ADMIN_PASSWORD` you provided in the `.env` file).*

### 4. Running the Project
Once the database is set up, the application is ready to use!

- **User Portal (Landing & Application Form):** Navigate to:
  ```
  http://localhost/pancard-project/public/index.php
  ```
  Users will be able to start the application, select different PAN Card services, view the dynamic pricing breakdown, upload documents, and complete payments securely.

- **Admin/Operator Dashboard:** Navigate to:
  ```
  http://localhost/pancard-project/admin/login.php
  ```
  Log in using the credentials defined in your `.env` file (`sachinacz15@gmail.com` / `Sachin@12`). Here you can monitor, approve, process, and update the tracking status of user pan applications.

---

## 🔒 Security & Deployment Notes

Before taking this site to production on a live server, ensure the following steps are handled:

1. **Storage/Uploads Directory Permissions:** 
   The application allows users to upload documents (ID proofs, Aadhaar, Signatures). Make sure that your server gives **Write Permissions** (`chmod 755` or `775`) to the `storage/uploads/` directory inside your project. Without this, the file uploads during the 8-step application wizard will fail.
   
2. **Move away from `development`:**
   In your `.env` file, change `APP_ENV=development` to `APP_ENV=production`. This will hide verbose PHP error messages from the end-users so sensitive server directories aren't exposed.

3. **Secure the `.env` file:** 
   If uploading to a live Linux/Apache server, ensure the `.env` file is protected tightly globally. Often, this requires adding an `.htaccess` rule blocking direct `.env` web access:
   ```apache
   <Files ".env">
       Order allow,deny
       Deny from all
   </Files>
   ```

4. **HTTPS:**
   PAN Card applications contain highly sensitive personal data. Always make sure your production domain has an SSL/TLS Certificate installed and forces HTTPS routing so that uploads and details stay encrypted.

5. **Live Payment Gateway:**
   Change the `PAYMENT_GW_MODE` in the `.env` file to `production` and update `PAYMENT_GW_KEY` and `PAYMENT_GW_SECRET` to your actual live keys so that you receive real customer payouts. Note: Fee calculation handles base pricing up to Rs. 499 natively logic configured in `wizard.js` and `razorpay_order.php`.
