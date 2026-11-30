# FoodPacks WordPress Website

This repository contains the complete WordPress application for **FoodPacks**, featuring WooCommerce, Woodmart theme, and custom packaging printing / pricing calculators.

---

## 🚀 Deployment Instructions (Hostinger hPanel)

### 1. File Deployment via Git
1. Log into your **Hostinger hPanel**.
2. Navigate to **Advanced** > **Git**.
3. Create a new Git repository deployment:
   - **Repository:** `https://github.com/kavi199812/foodpack.git`
   - **Branch:** `main`
   - **Install Path:** `public_html` (make sure `public_html` is empty before deploying)
4. Click **Deploy**.

---

### 2. Database Setup
1. In Hostinger hPanel, go to **Databases** > **Management**.
2. Create a new MySQL database and user. Note down:
   - Database Name (e.g. `u123456789_foodpacks`)
   - Database User (e.g. `u123456789_user`)
   - Database Password
3. Open **phpMyAdmin** for that database.
4. Import your exported database file (`foodpacks_database.sql`).
5. In phpMyAdmin, go to the `wp_options` table and update:
   - `siteurl`: Change from `http://localhost/foodpacks` to your live domain (e.g. `https://yourdomain.com`).
   - `home`: Change from `http://localhost/foodpacks` to your live domain.

---

### 3. Configure `wp-config.php`
1. In Hostinger **File Manager**, create or open `wp-config.php` in `public_html/`.
2. Update your database connection details:
   ```php
   define( 'DB_NAME', 'your_hostinger_db_name' );
   define( 'DB_USER', 'your_hostinger_db_user' );
   define( 'DB_PASSWORD', 'your_hostinger_db_password' );
   define( 'DB_HOST', 'localhost' );
   ```
3. Set your table prefix (default is `wp_`):
   ```php
   $table_prefix = 'wp_';
   ```

---

## 🔒 Security Notes
- `wp-config.php` and `*.sql` database backups are excluded from this repository via `.gitignore` to protect sensitive credentials and data.
