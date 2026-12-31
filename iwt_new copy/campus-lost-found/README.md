# CampusTrace — Dynamic Lost & Found Campus Board

A full-stack **Dynamic Lost & Found Campus Board** built exclusively with **HTML5, CSS3, Vanilla JavaScript, Core PHP, and MySQL**. Designed for college campuses to help students, faculty, and campus security recover lost items with privacy-first verification.

---

## Features Implemented

### 1. Public & Guest Experience
- **Landing Page (`index.php`)**: Hero search bar, Lost & Found reporting CTAs, live MySQL statistics, recently lost & found items, category quick-browse, How It Works, and dynamic campus testimonials.
- **Browse & Search (`lost-items.php`, `found-items.php`, `search.php`)**: Live MySQL search by keyword, category, campus location, recovery status, incident date range, sorting (`Latest First` / `Oldest First`), and pagination.
- **Item Details (`item-details.php`)**: Photo zoom lightbox, full item metadata, privacy-safe reporter details (never exposes personal phone/email publicly), Claim CTA, Private In-App Messaging, and Flag/Report Listing.
- **About & Contact (`about.php`, `contact.php`)**: Campus security desk info, interactive FAQ accordion, and Contact Us inquiry form stored in MySQL.

### 2. Student / Faculty Portal (`user/`)
- **Authentication (`register.php`, `login.php`, `logout.php`)**: Bcrypt password hashing (`password_hash` / `password_verify`), session regeneration, role-based access control, CSRF protection.
- **Report Items (`report-lost.php`, `report-found.php`)**: Validated forms with drag-and-drop photo upload (MIME + `getimagesize()` verified).
- **Dashboard (`user/dashboard.php`)**: Personal KPIs (Total Reports, Lost, Found, Active Claims, Recoveries), recent activity feed, and quick actions.
- **Manage Reports (`user/my-reports.php`, `user/edit-item.php`)**: Edit details/photos, mark items as Returned, or delete posts.
- **Claim & Recovery Workflow (`claim-item.php`, `user/my-claims.php`, `user/review-claims.php`)**: Submit ownership proof (+ optional proof photo), review incoming claims, approve/reject, unlock verified handover contact info only upon approval, and mark items Returned.
- **Inbox & Profile (`user/messages.php`, `user/profile.php`)**: Secure private messages, notification alerts, profile updates, avatar upload, and password change.

### 3. Administrator Console (`admin/`)
- **Dedicated Admin Login (`admin/login.php`)** & **Dashboard (`admin/dashboard.php`)**
- **Moderation (`admin/manage-items.php`, `admin/reported-posts.php`)**: Approve/reject listings, resolve flagged posts, mark returned, delete listings.
- **Claims Verification (`admin/manage-claims.php`)**: Inspect proof, approve/reject claims, complete item returns.
- **Directory & Configuration (`admin/users.php`, `admin/categories.php`, `admin/messages.php`, `admin/settings.php`)**: Manage users, roles, categories, support messages, and site-wide settings.

---

## XAMPP Installation & Setup Instructions

1. **Copy the Project Folder**
   - Place the `campus-lost-found` folder inside your XAMPP `htdocs` directory:
     - Windows: `C:\xampp\htdocs\campus-lost-found\`
     - macOS: `/Applications/XAMPP/xamppfiles/htdocs/campus-lost-found/`
     - Linux: `/opt/lampp/htdocs/campus-lost-found/`

2. **Start Apache and MySQL**
   - Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.

3. **Import the MySQL Database**
   - Open `http://localhost/phpmyadmin` in your browser.
   - Click **Import** -> **Choose File** -> select `campus-lost-found/database/database.sql`.
   - Click **Import / Go**.
   - This automatically creates the `campus_lost_found` database, all 10 tables, foreign keys, indexes, and sample seed records.

4. **Verify Database Credentials (Optional)**
   - Open `config/database.php`. By default it connects to `127.0.0.1` port `3306` with user `root` and empty password `""` (XAMPP default). Update if your local MySQL uses a custom password or port.

5. **Run the Website**
   - Visit: `http://localhost/campus-lost-found/`
   - Or run with PHP's built-in server inside `campus-lost-found/`:
     ```bash
     php -S localhost:8000
     ```
     Then open `http://localhost:8000/`.

---

## Sample Test Accounts

| Role | Email | Password | Portal |
|---|---|---|---|
| **Administrator** | `admin@campus.edu` | `Admin@123` | `admin/login.php` |
| **Student** | `aarav.sharma@campus.edu` | `User@123` | `login.php` |
| **Student** | `priya.patel@campus.edu` | `User@123` | `login.php` |
| **Student** | `rohan.verma@campus.edu` | `User@123` | `login.php` |
| **Faculty** | `ananya.mehta@campus.edu` | `User@123` | `login.php` |
| **Student** | `neha.gupta@campus.edu` | `User@123` | `login.php` |
