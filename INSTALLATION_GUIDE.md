# 🏦 FinTrack - Personal Finance Tracker
## Complete Installation Guide

---

# 📋 Table of Contents
1. [System Requirements](#1-system-requirements)
2. [Download the Project Files](#2-download-the-project-files)
3. [Install XAMPP (PHP + MySQL)](#3-install-xampp-php--mysql)
4. [Set Up the Database](#4-set-up-the-database)
5. [Configure the Application](#5-configure-the-application)
6. [Run the Application](#6-run-the-application)
7. [Using the Application](#7-using-the-application)
8. [Troubleshooting](#8-troubleshooting)

---

# 1. System Requirements

Before you begin, make sure your computer meets these requirements:

| Requirement | Minimum |
|-------------|---------|
| Operating System | Windows 10/11, macOS, or Linux |
| RAM | 4 GB |
| Disk Space | 2 GB free |
| Browser | Chrome, Firefox, Edge, or Safari |

---

# 2. Download the Project Files

## Option A: From ZIP File
1. You should have received a ZIP file named `Expense_tracker.zip`
2. **Right-click** on the ZIP file
3. Select **"Extract All..."** or **"Extract Here"**
4. Choose a location (recommended: `C:\xampp\htdocs\` on Windows)
5. Click **Extract**

## Option B: Manual Copy
1. Copy the entire `Expense_tracker` folder
2. Paste it in your web server's document root:
   - **Windows**: `C:\xampp\htdocs\`
   - **macOS**: `/Applications/XAMPP/htdocs/`
   - **Linux**: `/opt/lampp/htdocs/`

---

# 3. Install XAMPP (PHP + MySQL)

XAMPP is a free software package that includes everything you need:
- ✅ Apache (Web Server)
- ✅ PHP (Programming Language)
- ✅ MySQL (Database)
- ✅ phpMyAdmin (Database Manager)

## Step 3.1: Download XAMPP

1. Open your web browser
2. Go to: **https://www.apachefriends.org/download.html**
3. Click the download button for your operating system:
   - **Windows**: Download the Windows version
   - **macOS**: Download the macOS version

![Download XAMPP](https://www.apachefriends.org/images/xampp-logo-ac950edf.svg)

## Step 3.2: Install XAMPP (Windows)

1. **Double-click** the downloaded file (e.g., `xampp-windows-x64-8.2.12-0-VS16-installer.exe`)
2. If asked "Do you want to allow this app to make changes?", click **Yes**
3. Click **Next** on the welcome screen
4. **Select Components** - Make sure these are checked:
   - ☑️ Apache
   - ☑️ MySQL
   - ☑️ PHP
   - ☑️ phpMyAdmin
5. Click **Next**
6. Choose installation folder (default: `C:\xampp`) - Click **Next**
7. Click **Next** again
8. Click **Next** to start installation
9. Wait for installation to complete (may take 5-10 minutes)
10. Click **Finish**

## Step 3.3: Install XAMPP (macOS)

1. **Double-click** the downloaded `.dmg` file
2. Drag the **XAMPP** folder to your **Applications** folder
3. Open **Applications** → **XAMPP** → **manager-osx**
4. Click **Start** for Apache and MySQL

## Step 3.4: Start XAMPP Services

### On Windows:
1. Open **XAMPP Control Panel** (Start Menu → XAMPP → XAMPP Control Panel)
2. Click **Start** next to **Apache**
3. Click **Start** next to **MySQL**
4. Both should show green "Running" status

![XAMPP Control Panel](https://i.imgur.com/xampp-panel.png)

### On macOS:
1. Open **Applications** → **XAMPP** → **manager-osx**
2. Go to **Manage Servers** tab
3. Select **Apache Web Server** and click **Start**
4. Select **MySQL Database** and click **Start**

---

# 4. Set Up the Database

Now we'll create the database and import the tables.

## Step 4.1: Open phpMyAdmin

1. Open your web browser
2. Go to: **http://localhost/phpmyadmin**
3. The phpMyAdmin page should open

## Step 4.2: Create the Database

1. Click on **"New"** in the left sidebar
2. In the "Database name" field, type: `expense_tracker`
3. Select **"utf8mb4_general_ci"** from the dropdown
4. Click **Create**

![Create Database](https://i.imgur.com/create-db.png)

## Step 4.3: Import the Database Schema

1. Click on **"expense_tracker"** in the left sidebar
2. Click on the **"Import"** tab at the top
3. Click **"Choose File"** or **"Browse"**
4. Navigate to your project folder:
   - Windows: `C:\xampp\htdocs\Expense_tracker\sql\`
   - macOS: `/Applications/XAMPP/htdocs/Expense_tracker/sql/`
5. Select the file: **`schema.sql`**
6. Scroll down and click **"Import"** (or "Go")
7. Wait for the success message: "Import has been successfully finished"

## Step 4.4: Verify the Tables

After import, you should see these tables in the left sidebar:
- ✅ budgets
- ✅ categories
- ✅ transactions
- ✅ users
- ✅ v_budget_analysis
- ✅ v_monthly_trends
- ✅ v_transaction_summary

---

# 5. Configure the Application

Now we need to tell the application how to connect to your database.

## Step 5.1: Open the Configuration File

1. Open the project folder in **File Explorer** (Windows) or **Finder** (macOS)
2. Navigate to: `Expense_tracker` → `config`
3. Find the file: **`database.php`**
4. **Right-click** on it and select **"Open with"** → **"Notepad"** (Windows) or **"TextEdit"** (macOS)

## Step 5.2: Update the Database Settings

Find these lines at the top of the file:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'expense_tracker');
```

### Default Settings (Usually Work):
| Setting | Value | Description |
|---------|-------|-------------|
| DB_HOST | `localhost` | Keep as is |
| DB_USER | `root` | Keep as is |
| DB_PASS | `''` | Empty password (default for XAMPP) |
| DB_NAME | `expense_tracker` | Keep as is |

### If You Have a MySQL Password:
If you set a password for MySQL, change line 9:
```php
define('DB_PASS', 'your_password_here');
```

## Step 5.3: Save the File
1. Press **Ctrl + S** (Windows) or **Cmd + S** (macOS)
2. Close the text editor

---

# 6. Run the Application

## Step 6.1: Make Sure XAMPP is Running

1. Open XAMPP Control Panel
2. Verify that both **Apache** and **MySQL** show "Running" (green)

## Step 6.2: Copy Project to XAMPP

If you haven't already, copy the `Expense_tracker` folder to:
- **Windows**: `C:\xampp\htdocs\`
- **macOS**: `/Applications/XAMPP/htdocs/`

Your folder structure should look like:
```
htdocs/
└── Expense_tracker/
    ├── api/
    ├── assets/
    ├── config/
    ├── includes/
    ├── models/
    ├── sql/
    ├── index.php
    ├── login.php
    ├── register.php
    └── ...
```

## Step 6.3: Open the Application

1. Open your web browser
2. Type in the address bar: **http://localhost/Expense_tracker**
3. Press **Enter**
4. 🎉 The application should open!

---

# 7. Using the Application

## First Time Setup

### Step 1: Create an Account
1. Open: **http://localhost/Expense_tracker/register.php**
2. Fill in your details:
   - Full Name
   - Username
   - Email Address
   - Password (minimum 6 characters)
   - Confirm Password
3. Check the "I agree to the Terms of Service" box
4. Click **Create Account**

### Step 2: Login
1. Go to: **http://localhost/Expense_tracker/login.php**
2. Enter your email and password
3. Click **Sign In**

## Main Features

| Feature | How to Access | Description |
|---------|---------------|-------------|
| **Dashboard** | Click "Dashboard" in sidebar | View your financial overview |
| **Add Transaction** | Click "+ Add Transaction" button | Record income or expenses |
| **Transactions** | Click "Transactions" in sidebar | View all your transactions |
| **Budgets** | Click "Budgets" in sidebar | Set and track spending limits |
| **Categories** | Click "Categories" in sidebar | Manage expense categories |
| **Reports** | Click "Reports" in sidebar | View charts and export data |

---

# 8. Troubleshooting

## Common Problems and Solutions

### Problem 1: "Connection failed" error

**Cause**: Database connection is not configured correctly.

**Solution**:
1. Make sure MySQL is running in XAMPP
2. Check `config/database.php` settings
3. Verify the database name is `expense_tracker`
4. Try leaving the password empty: `define('DB_PASS', '');`

### Problem 2: Page shows PHP code instead of the website

**Cause**: Apache/PHP is not running.

**Solution**:
1. Open XAMPP Control Panel
2. Click **Start** next to Apache
3. Refresh the browser page

### Problem 3: "The site can't be reached"

**Cause**: XAMPP services are not running.

**Solution**:
1. Open XAMPP Control Panel
2. Start both Apache and MySQL
3. Try: http://localhost/Expense_tracker

### Problem 4: "Access denied for user 'root'"

**Cause**: MySQL password is incorrect.

**Solution**:
1. Open phpMyAdmin: http://localhost/phpmyadmin
2. If it asks for password, note what password works
3. Update `config/database.php` with that password

### Problem 5: Tables are missing

**Cause**: Database schema was not imported.

**Solution**:
1. Open phpMyAdmin
2. Click on `expense_tracker` database
3. Go to "Import" tab
4. Import the `sql/schema.sql` file again

### Problem 6: Port 80 is already in use

**Cause**: Another program (like Skype or IIS) is using port 80.

**Solution**:
1. In XAMPP Control Panel, click **Config** next to Apache
2. Select **Apache (httpd.conf)**
3. Find `Listen 80` and change to `Listen 8080`
4. Find `ServerName localhost:80` and change to `ServerName localhost:8080`
5. Save and restart Apache
6. Access the app at: http://localhost:8080/Expense_tracker

---

# 📞 Need Help?

If you encounter any issues not covered in this guide:

1. **Check XAMPP FAQ**: https://www.apachefriends.org/faq.html
2. **Restart your computer** and try again
3. **Contact the developer** with:
   - Screenshot of the error
   - Steps you followed
   - Your operating system (Windows/Mac)

---

# ✅ Quick Reference Card

## Start the Application (Daily Use)

1. **Start XAMPP**
   - Windows: Open XAMPP Control Panel from Start Menu
   - Mac: Open Applications → XAMPP → manager-osx

2. **Start Services**
   - Click Start on Apache
   - Click Start on MySQL

3. **Open the App**
   - Go to: http://localhost/Expense_tracker
   - Login with your account

## Stop the Application

1. In XAMPP Control Panel:
   - Click Stop on Apache
   - Click Stop on MySQL
2. Close XAMPP Control Panel

---

**FinTrack v1.0** | Personal Finance & Expense Tracker
© 2024 | Built with PHP, MySQL, and Bootstrap
