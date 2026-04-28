

#  HostelHunt – Complete Hostel Management System

##  Overview

HostelHunt is a full-featured web-based platform designed to connect students with verified hostel accommodations across Pakistan. It provides a complete ecosystem for **searching, booking, managing, and reviewing hostels**, with dedicated dashboards for:

*  Students
*  Hostel Owners
*  Administrators

The system simplifies hostel discovery while ensuring **security, transparency, and ease of management**.

---

##  Key Features

###  For Students

*  Search and browse verified hostels
*  Add hostels to wishlist
*  Book hostel visits
*  Make payments (Easypaisa / JazzCash)
*  Submit ratings and reviews
*  File complaints
*  Find roommates
*  Get notifications

---

###  For Hostel Owners

*  Add and manage hostels
*  Manage rooms and pricing
*  Manage staff
*  Handle bookings
*  Verify payments
*  Respond to complaints
*  View analytics

---

###  For Administrators

*  Approve hostels
*  Verify owners
*  Manage users
*  Manage safety scores
*  View analytics
*  Send announcements
*  Configure system

---

##  Technology Stack

| Layer    | Technology            |
| -------- | --------------------- |
| Backend  | PHP (Native)          |
| Database | MySQL                 |
| Frontend | HTML, CSS, JavaScript |
| Styling  | Custom CSS            |
| Icons    | Font Awesome, Lucide  |
| Maps     | Google Maps API       |
| Fonts    | Google Fonts          |

---

##  Project Structure

```
HostelHunt/
│
├── index.php
├── about_us.php
├── contact_us.php
├── hostel-listing.php
├── login.php
├── signup.php
├── logout.php
├── db_connection.php
├── security.php
│
├── admin_dashboard.php
├── owner_dashboard.php
├── student_dashboard.php
│
├── style.css
├── responsive.css
│
├── hostel_hunt_database_updated.sql
│
├── images/
└── uploads/
    ├── verification/
    ├── hostels/
    ├── rooms/
    └── staff/
```

---

##  Database Overview

Main tables used in the system:

* `users` – All users
* `student_details` – Student info
* `owner_details` – Owner info
* `hostels` – Hostel listings
* `rooms` – Room data
* `bookings` – Booking records
* `payments` – Transactions
* `reviews` – Feedback
* `complaints` – Issues reported
* `wishlist` – Saved hostels
* `area_safety` – Safety scores
* `admins` – Admin accounts

---

##  Installation Guide

### 1 Setup Server

* Install **XAMPP**
* Start **Apache** and **MySQL**

---

### 2️ Add Project

Copy project folder to:

```
C:\xampp\htdocs\HostelHunt\
```

---

### 3️ Create Database

* Open: `http://localhost/phpmyadmin`
* Create database:

  ```
  hostel_hunt_db
  ```

---

### 4️ Import Database

* Go to **Import tab**
* Select file:

  ```
  hostel_hunt_database_updated.sql
  ```

---

### 5️ Configure Database

```php
$host = 'localhost';
$dbname = 'hostel_hunt_db';
$username = 'root';
$password = '';
```

---

### 6️ Create Upload Folders

```
/uploads/verification/
/uploads/hostels/
/uploads/rooms/
/uploads/staff/
```

---

### 7️ Run Project

Open browser:

```
http://localhost/HostelHunt/
```

---

##  Default Login

### Admin

* Email: `admin@hostelhunt.com`
* Password: `admin123`

---

##  Security Features

*  Password hashing (BCRYPT)
*  SQL Injection protection
*  Input sanitization
*  Session security
*  XSS protection
*  CSRF protection

---

##  Responsive Design

| Device  | Layout          |
| ------- | --------------- |
| Desktop | Full layout     |
| Tablet  | Responsive grid |
| Mobile  | Stacked layout  |

---

##  System Workflows

### Student Flow

```
Sign Up → Browse → Wishlist → Book → Pay → Review
```

### Owner Flow

```
Register → Verify → Add Hostel → Manage Bookings → Handle Payments
```

### Admin Flow

```
Login → Verify Users → Manage Platform → Monitor Activity
```

---
##  Features at a Glance
- Role-based dashboards (Student, Owner, Admin)
- Secure authentication system
- Real-time hostel booking system
- Payment integration (Easypaisa / JazzCash)

##  Troubleshooting

| Issue              | Solution                 |
| ------------------ | ------------------------ |
| Database error     | Check db credentials     |
| Images not loading | Verify paths             |
| Upload error       | Check folder permissions |
| Map not working    | Add valid API key        |

---

##  Contact

*  [support@hostelhunt.com](mailto:asmmi098@gmail.com)
*  [admin@hostelhunt.com](mailto:ayshakhan5818@gmail.com)

---

##  Contributors

* Asma Sheikh
* Ayesha Khan


---

##  License

This project is developed for **educational purposes (Samester Project)**.

---

##  Version

**v1.0.0 – Initial Release (2026)**

---

##  Tagline

**HostelHunt — Find your perfect stay with ease.**

---
