# 🏨 LuxeStay — Hotel Booking Chatbot (v2.0)

A full-featured, industry-grade hotel booking chatbot built with PHP, MySQL, and JavaScript.
Designed to run on XAMPP (Apache + MySQL).

---

## 📁 Project Structure

```
luxestay/
├── index.php            ← Main chatbot page (requires login)
├── bookings.php         ← User: view all bookings
├── hotels.php           ← User: browse hotels
├── profile.php          ← User: edit profile & change password
├── invoice.php          ← Printable booking invoice
├── setup.php            ← ONE-TIME: creates & seeds the database
│
├── auth/
│   ├── login.php        ← Login & registration page
│   └── logout.php       ← Logout handler
│
├── api/
│   ├── chat.php         ← Chatbot state-machine API
│   ├── rooms.php        ← Room availability API
│   └── bookings.php     ← Booking cancel API
│
├── admin/
│   ├── dashboard.php    ← Admin overview & stats
│   ├── hotels.php       ← Manage hotels (activate/deactivate)
│   ├── rooms.php        ← Manage room status per hotel
│   ├── bookings.php     ← View & cancel all bookings
│   └── users.php        ← View all users
│
├── includes/
│   └── config.php       ← DB config, session helpers, utilities
│
└── static/
    ├── css/style.css    ← Main stylesheet
    └── js/script.js     ← Chatbot frontend JS
```

---

## 🚀 Setup Instructions

### Step 1 — Requirements
- XAMPP installed (Apache + MySQL)
- PHP 8.0 or higher
- A modern web browser

### Step 2 — Install
1. Copy the `luxestay/` folder into your XAMPP `htdocs/` directory:
   ```
   C:\xampp\htdocs\luxestay\     (Windows)
   /opt/lampp/htdocs/luxestay/   (Linux)
   /Applications/XAMPP/htdocs/luxestay/  (Mac)
   ```

2. Start XAMPP — ensure **Apache** and **MySQL** are both running.

### Step 3 — Database Setup
Open your browser and go to:
```
http://localhost/luxestay/setup.php
```
This will:
- Create the `luxestay` MySQL database
- Create all tables (users, hotels, room_types, rooms, bookings, room_allocations, chat_sessions)
- Seed 12 real hotels across Mumbai, Delhi, Bengaluru, Goa, Surat, Dubai
- Seed 26 rooms per hotel (Standard, Deluxe, Suite, Family types)
- Create test user accounts

### Step 4 — Launch
```
http://localhost/luxestay/
```
You'll be redirected to the login page.

---

## 🔐 Test Credentials

| Role  | Email                    | Password   |
|-------|--------------------------|------------|
| Admin | admin@luxestay.com       | Admin@123  |
| User  | rahul@example.com        | User@123   |
| User  | priya@example.com        | User@123   |

---

## 🗄️ Database Schema

### Tables
| Table              | Purpose                                        |
|--------------------|------------------------------------------------|
| `users`            | Registered users with roles (user/admin)       |
| `hotels`           | 12 hotel properties with full details          |
| `room_types`       | 4 types per hotel: Standard, Deluxe, Suite, Family |
| `rooms`            | Individual rooms with floor, number, status    |
| `bookings`         | Confirmed reservations with pricing & GST      |
| `room_allocations` | Date-by-date room lock (prevents double booking)|
| `chat_sessions`    | Chatbot session state (stored in DB/session)   |

### Room Status Values
- `available`   — Ready for booking
- `occupied`    — Currently booked
- `maintenance` — Under maintenance
- `reserved`    — Held for special use

---

## ✨ Features

### Chatbot
- Step-by-step booking flow: City → Check-in → Check-out → Guests → Room Type → Budget → Results → Confirm
- Real-time room availability check (prevents double booking)
- Hotel cards with images, ratings, amenities, available room count
- Room type cards with bed type, area, price, availability indicator
- Booking summary with GST calculation (18%)
- Booking confirmation with reference number

### User Portal
- Register / Login with bcrypt password hashing
- View all bookings with status, invoice link
- Cancel upcoming bookings (frees room for others)
- Print/download invoice (GST breakdown)
- Edit profile, change password

### Admin Panel
- Dashboard with KPIs: hotels, rooms, occupancy, revenue, bookings today
- Room distribution bar charts per hotel
- Manage room status (available / occupied / maintenance / reserved)
- Toggle hotel active/inactive status
- View and cancel any booking
- User management table

### Room Management
- Visual room grid grouped by floor
- Color-coded status: green (available), red (occupied), yellow (maintenance)
- Admin can update any room's status from the UI
- Live room availability panel in chatbot sidebar

---

## 🏨 Hotels Included

| City       | Hotels                                                      |
|------------|-------------------------------------------------------------|
| Mumbai     | Taj Mahal Palace (5★), Trident Mumbai (5★), Hotel Suba Palace (3★) |
| Delhi      | The Imperial (5★), Leela Palace (5★), Hotel Bloomrooms (3★) |
| Bengaluru  | The Oberoi (5★), Lemon Tree Electronic City (3★)            |
| Goa        | Grand Hyatt (5★), The LaLiT Golf & Spa (5★)                 |
| Surat      | Lords Inn (4★)                                              |
| Dubai      | Burj Al Arab Jumeirah (5★)                                  |

---

## 💡 Troubleshooting

**"Database connection failed"**
→ Make sure MySQL is running in XAMPP Control Panel.
→ Run `setup.php` first before using the app.

**"Class not found" / PHP errors**
→ Make sure PHP 8.0+ is installed. Check XAMPP PHP version.

**Blank page / 500 error**
→ Enable error display: in `includes/config.php`, add at top:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

**Cannot login after setup**
→ Make sure you ran `setup.php` successfully.
→ Use credentials: rahul@example.com / User@123

---

## 📞 Support
This project was built for educational and portfolio use.
Built with ❤️ using PHP 8, MySQL, Vanilla JS, and CSS custom properties.
