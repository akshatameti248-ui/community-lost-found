# Community Lost & Found – Find It, Return It.

A complete, responsive, beginner-friendly **Community Lost & Found Information System** built using **HTML5, CSS3, JavaScript, PHP, and MySQL (XAMPP)** and structured cleanly for **Visual Studio Code**.

---

## Features Included

- **Landing Page (`index.php`)**: Hero section, search bar, live statistics (Total Lost, Total Found, Successfully Returned), recently reported lost/found cards, How It Works, and Why Choose Us.
- **Authentication (`register.php`, `login.php`, `logout.php`)**: Secure `password_hash()` / `password_verify()`, CSRF protection, session regeneration, and separate user & administrator access.
- **User Dashboard (`dashboard.php`, `my-reports.php`)**: Personal stats, quick actions, match notifications, incoming verification requests, status updates, and recovered item history.
- **Report Lost & Found (`report-lost.php`, `report-found.php`)**: All 10 standard categories, image upload with MIME/size validation & live preview, private identification clues, and automatic matching.
- **Browse & Search (`browse-items.php`)**: Search by keyword, Lost/Found type, category, location, date, status, and pagination.
- **Item Details & Secure Claiming (`item-details.php`)**: Hides personal phone/email publicly; claimants submit identifying verification details via `contact_requests`.
- **Smart Matching Engine (`includes/functions.php`)**: Compares item names, categories, locations, and dates to suggest potential matches in `item_matches`.
- **Administrator Portal (`admin/`)**: Separate admin login (`admin/login.php`), dashboard overview, item moderation/edit/delete, user management, claim verification, activity logs, and CSV/printable reports.

---

## Setup Instructions (XAMPP & Visual Studio Code)

### 1. Copy Project to XAMPP `htdocs`
Copy the `community-lost-found` folder into your XAMPP web root:
```text
C:\xampp\htdocs\community-lost-found
```
Open this folder in **Visual Studio Code** (`File -> Open Folder...`).

### 2. Start Apache & MySQL in XAMPP
1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **Apache**.
3. Click **Start** next to **MySQL**.

### 3. Import the MySQL Database
1. Open your browser and go to `http://localhost/phpmyadmin`.
2. Click **Import** in the top menu.
3. Click **Choose File** and select:
   `community-lost-found/database/community_lost_found.sql`
4. Click **Go / Import** at the bottom.
   - This creates the `community_lost_found` database with all tables (`users`, `items`, `item_images`, `contact_requests`, `item_matches`, `admin`, `activity_logs`, `contact_messages`) and sample data.

> **Database Configuration (`config/config.php`)**: Uses XAMPP defaults (`host: 127.0.0.1`, `user: root`, `password: ""`, `database: community_lost_found`). Update `config/config.php` if your MySQL has a custom port or password.

### 4. Run the Website
Open your browser and visit:
```text
http://localhost/community-lost-found/
```

---

## Demo Login Credentials

- **Member Login (`http://localhost/community-lost-found/login.php`)**
  - Email: `aarav@campus.edu`
  - Password: `Password@123`

- **Administrator Login (`http://localhost/community-lost-found/admin/login.php`)**
  - Username: `admin` (or `admin@lostandfound.local`)
  - Password: `Admin@123`
