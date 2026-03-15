# ☕ Nearbytes — Modern Cafe Tracker Platform

<p align="center">
  <b>Discover Cafes • Manage Listings • Moderate Reviews</b><br>
  Built with PHP, MySQL & a Dark Glass UI.
</p>

---

## 🚀 Overview

**Nearbytes** is a full-stack cafe discovery platform where:

* Customers explore cafes, menus, reviews & photos
* Owners manage their cafe listings
* Admins moderate the entire ecosystem

This project simulates a **real-world product workflow** with role-based dashboards, moderation tools, messaging, and notifications.

---

## ✨ Key Features

### 👤 Customer

✔ Browse cafes by locality
✔ View menus, photos & ratings
✔ Leave reviews
✔ Report inappropriate content
✔ Receive admin notifications

### 🧑‍💼 Cafe Owner

✔ Submit cafes (Admin Approval System)
✔ Edit cafe info & menu items
✔ Reply to reviews (WhatsApp-style UI)
✔ Upload cafe photos

### 🛡️ Admin Panel

✔ Verify / Reject cafes
✔ Hide or delete reviews
✔ Moderate photos
✔ Inbox system (Contact Form messages)
✔ Send replies → User Notifications

---

## 🎨 UI Design

* 🌑 Dark Theme (Black + Deep Blue)
* 💬 WhatsApp-style owner replies
* 🖼 Google Reviews-style photo popup
* ✨ Glassmorphism cards
* ⚡ Smooth hover & modal animations

---

## 🧱 Tech Stack

### Backend

* PHP 8+
* MySQL (PDO)
* Session Authentication

### Frontend

* HTML5
* CSS3 (Custom Dark UI)
* Vanilla JavaScript

### Server

* Apache (XAMPP / Localhost)

---

## 📂 Project Structure

```
Cafe-Tracker/
│
├── admin_dashboard.php
├── owner_dashboard.php
├── cafe_detail.php
├── home.php
├── contact.php
│
├── auth_helpers.php
├── functions.php
├── db.php
│
├── styles.css
└── README.md
```

---

## 🗄️ Database Schema

Main tables used:

| Table          | Purpose                      |
| -------------- | ---------------------------- |
| users          | Roles (customer/owner/admin) |
| cafes          | Cafe listings                |
| menu_items     | Menu system                  |
| reviews        | Customer reviews             |
| review_replies | Owner replies                |
| cafe_photos    | Image gallery                |
| photo_reports  | Photo moderation             |
| review_reports | Review moderation            |
| admin_messages | Contact form inbox           |
| notifications  | Admin → User alerts          |

---

## 🔐 Roles System

```
customer → browse + review
owner    → manage cafes
admin    → moderate platform
```

Handled using:

```
auth_helpers.php
```

---

## ⚙️ Installation Guide

### 1️⃣ Move Project

Place folder inside:

```
xampp/htdocs/Cafe-Tracker
```

---

### 2️⃣ Import Database

Open phpMyAdmin → Import SQL tables.

---

### 3️⃣ Configure DB

Edit:

```
config.php
```

```php
define("DB_HOST","localhost");
define("DB_NAME","nearbytes");
define("DB_USER","root");
define("DB_PASS","");
```

---

### 4️⃣ Run Server

Start Apache + MySQL.

Open:

```
http://localhost/Cafe-Tracker/
```

---

## 📬 Admin Messaging System

Contact form → saves messages in:

```
admin_messages
```

Admin reply → creates:

```
notifications
```

Users see alerts inside dashboard.

---

## 🖼 Photo Lightbox

Cafe images open in fullscreen modal:

* Dark overlay
* Click outside to close
* Smooth zoom animation
* Similar to Google Reviews UI

---

## 🛡️ Security Features

* CSRF validation
* Role-based access control
* Prepared SQL statements
* Session authentication
* Admin moderation workflow

---

## 🧠 Future Improvements

* 🔔 Real-time notifications
* 📍 Auto map location picker
* 🔎 Advanced search filters
* 📱 Mobile-first UI
* 🌐 PWA support

---

## 📸 Screenshots (Add yours)

```
/screenshots/home.png
/screenshots/cafe_detail.png
/screenshots/admin_dashboard.png
```

---

## 👨‍💻 Author

**Project:** Nearbytes Cafe Tracker
Built for learning, portfolio & real-world system design practice.

---

## ⭐ If you like this project

Give it a star ⭐ on GitHub — it helps!

---

## 📜 License

Educational Project — Free to modify.
