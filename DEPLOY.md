# Upload Expense Tracker Online (Use on Phone)

Follow these steps to put your app on **InfinityFree** so you can use it from your phone anywhere.

---

## 1. Create an InfinityFree account (or use a new one)

1. Go to **https://www.infinityfree.com/**
2. Click **Sign Up** and create a free account (email + password).
3. Log in and **Create Account** (hosting account) if prompted. Choose a domain like **yoursite.epizy.com** (free subdomain).
4. Note your **cPanel login**:  
   - **https://cpanel.infinityfree.com/**  
   - Username and password from the welcome email or dashboard.

---

## 2. Create the MySQL database on InfinityFree

1. Log in to **cPanel**: https://cpanel.infinityfree.com/
2. Open **MySQL Databases** (or **Remote MySQL** / **MySQL** section).
3. **Create a new database** (e.g. `epiz_123456_expense`). Note the **full database name**.
4. **Create a MySQL user** and set a strong password. Note **username** and **password**.
5. **Add the user to the database** with **ALL PRIVILEGES**.
6. Note the **MySQL host** (often `sqlXXX.epizy.com` or shown in cPanel). If it says “localhost”, use that.

You should have:
- **DB_HOST** (e.g. `sql123.epizy.com` or `localhost`)
- **DB_USER** (e.g. `epiz_123456_myuser`)
- **DB_PASS** (the password you set)
- **DB_NAME** (e.g. `epiz_123456_expense`)

---

## 3. Prepare files on your computer

1. **Install Composer dependencies** (so email works online):
   - Open Command Prompt or PowerShell in the project folder:
     ```bash
     cd c:\xampp\htdocs\expense-tracker
     composer install
     ```
   - This creates a `vendor` folder. You must upload it too.

2. **Copy production config** (optional but helpful):
   - Copy `config.production.example` to a temporary name.
   - Fill in the **DB_HOST**, **DB_USER**, **DB_PASS**, **DB_NAME** from step 2.
   - You’ll paste this into `config.php` on the server in step 5.

---

## 4. Upload files to InfinityFree

1. In cPanel, open **File Manager**.
2. Go to **htdocs** (this is the public folder for your site).
3. Delete the default file (e.g. `default.php`) if you don’t need it.
4. **Upload** all project files and folders:
   - Upload **all** `.php` files: `index.php`, `add-expense.php`, `categories.php`, `reports.php`, `settings.php`, `goals.php`, `setup.php`, `config.php`, `mail_helper.php`
   - Upload `database.sql`
   - Upload the **vendor** folder (entire folder from `composer install`)
   - Upload `composer.json` and `composer.lock`
   - You don’t need to upload `README.md`, `DEPLOY.md`, or `config.production.example` for the app to run (only for your reference).

Make sure the structure on the server looks like:
```
htdocs/
├── index.php
├── add-expense.php
├── categories.php
├── reports.php
├── settings.php
├── goals.php
├── setup.php
├── config.php
├── mail_helper.php
├── database.sql
├── composer.json
├── composer.lock
└── vendor/
    └── (many files)
```

---

## 5. Set database credentials on the server

1. In File Manager, open **htdocs** and find **config.php**.
2. **Edit** `config.php` (right‑click → Edit).
3. Replace the database lines with your InfinityFree MySQL details:
   ```php
   define('DB_HOST', 'sqlXXX.epizy.com');   // or the host cPanel showed
   define('DB_USER', 'epiz_XXXXXX_user');   // your MySQL username
   define('DB_PASS', 'your_mysql_password');
   define('DB_NAME', 'epiz_XXXXXX_expense'); // your database name
   ```
4. **Optional (emails):** Set `MAIL_FROM_EMAIL`, `MAIL_SMTP_USER`, and `MAIL_SMTP_PASS` (Gmail App Password) if you want notifications. Otherwise leave as is or set `MAIL_ENABLED` to `false`.
5. Save the file.

---

## 6. Import the database

1. In cPanel, open **phpMyAdmin**.
2. Select your **database** (e.g. `epiz_123456_expense`).
3. Go to the **Import** tab.
4. Choose file: **database.sql** from your computer (the same file from the project).
5. Click **Go** / **Import**. Wait until it says import successful.

---

## 7. Open the site and test

1. In InfinityFree, find your **site URL** (e.g. `https://yoursite.epizy.com`).
2. Open it in your browser:  
   `https://yoursite.epizy.com`
3. You should see either:
   - **Setup page** (name, salary) → fill it and continue, or  
   - **Dashboard** if the default user already has data.
4. Click around: Add Expense, Categories, Reports, Settings. If everything loads, the app is working online.

---

## 8. Use it on your phone

1. On your phone, open the **browser** (Chrome, Safari, etc.).
2. Go to your site: **https://yoursite.epizy.com**
3. **Optional – Add to Home Screen (app-like icon):**
   - **Android (Chrome):** Menu (⋮) → “Add to Home screen” or “Install app”.
   - **iPhone (Safari):** Share → “Add to Home Screen”.  
   Then open the app from the new icon.

Bookmark or use the Home Screen icon so you can open the expense tracker quickly on your phone.

---

## Troubleshooting

| Problem | What to do |
|--------|------------|
| **Blank page or 500 error** | Check that `config.php` has the correct DB host, user, password, and database name. Check File Manager for any PHP error logs. |
| **Database connection failed** | Re-check DB_HOST, DB_USER, DB_PASS, DB_NAME. In cPanel, confirm the user is added to the database with All Privileges. |
| **Setup page keeps showing** | Make sure you imported `database.sql` and that the `users` table has at least one row (id=1) with `monthly_salary` set after you submit the setup form. |
| **Emails not sending** | Ensure you uploaded the `vendor` folder and set `MAIL_SMTP_PASS` (Gmail App Password) in `config.php`. Some free hosts block SMTP; if it still fails, the app will work but without email. |

---

**Your app URL:** `https://_________.epizy.com` (fill in your subdomain from the InfinityFree dashboard.)
