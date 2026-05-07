# Hotel Reservation Setup (XAMPP + MySQL + Optional MS Access ODBC)

## 1) Start XAMPP services
- Open XAMPP Control Panel.
- Start **Apache** and **MySQL**.

## 2) Create database and tables
- Open phpMyAdmin: <http://localhost/phpmyadmin>
- Click **SQL** tab and run the contents of `database.sql`.
- This creates:
  - `floors`
  - `room_types`
  - `rooms`
  - `amenities`
  - `payment_methods`
  - `reservations`
  - `reservation_amenities`
  - `payments`

## 3) Configure PHP DB connection
- `config.php` already uses default XAMPP credentials:
  - host: `127.0.0.1`
  - db: `hotel_reservation`
  - user: `root`
  - password: *(empty)*

If your MySQL password is not empty, update `DB_PASS` in `config.php`.

## 4) Run the system
- Visit: <http://localhost/hotel_reservation/index.php>
- Click **Book a Room Now** to open the rooms and amenities page.
- For direct booking form: <http://localhost/hotel_reservation/booking.php>
- For admin dashboard: <http://localhost/hotel_reservation/admin.php>
- For login page: <http://localhost/hotel_reservation/login.php>
- For customer register: <http://localhost/hotel_reservation/customer_register.php>
- For customer login: <http://localhost/hotel_reservation/customer_login.php>
- For customer dashboard: <http://localhost/hotel_reservation/customer_dashboard.php>

## 4.1) Default login accounts
- Admin: `admin@naturecrown.com` / `Admin@12345`
- Staff: `staff@naturecrown.com` / `Admin@12345`

## 4.2) Room photo uploads
- Upload folder: `uploads/rooms`
- Make sure Apache/PHP has write permission to this folder.

## 4.3) New admin controls
- Admin dashboard can now update reservation status (`pending`, `confirmed`, `cancelled`).
- Room availability is auto-synced when status changes.
- Booking page now has a monthly calendar view with occupied room indicators.

## 4.4) Real-use booking management
- Customer dashboard supports **Request Cancel** action.
- Admin can review cancellation requests and update reservation status with notes.
- Booking total amount is auto-computed from room rate x number of nights.

## 6) After new updates
- Re-run `database.sql` to add new columns:
  - `reservations.cancellation_requested`
  - `reservations.admin_note`

## 7) Production hardening updates
- New tables:
  - `login_attempts` (rate limit for login brute-force protection)
  - `audit_logs` (admin/customer activity history)
- Login lockout:
  - 5 failed attempts per email + IP in 15 minutes
- Config via environment variables (optional):
  - `APP_DB_HOST`
  - `APP_DB_NAME`
  - `APP_DB_USER`
  - `APP_DB_PASS`
  - `APP_DB_CHARSET`

## 8) Password reset
- New pages:
  - `forgot_password.php`
  - `reset_password.php`
- New table:
  - `password_resets`
- For now, reset link is shown in-browser for local testing.
- For production, connect this to SMTP email delivery.

## 9) Operations
- Run `backup_db.bat` for manual database backups.
- Review `GO_LIVE_CHECKLIST.md` before launch.

## 5) Optional: MS Access + ODBC setup (if you still need Access)
This project currently runs on MySQL (recommended for XAMPP production use).

If you want to connect MS Access:
1. Open **ODBC Data Sources (64-bit)** in Windows.
2. Under **System DSN** click **Add**.
3. Choose **Microsoft Access Driver (*.mdb, *.accdb)**.
4. Set DSN name, then select your `.accdb` file.
5. In PHP, use `PDO("odbc:DSN=YourDSNName")` for Access-only scripts.

Note: Access is best for small/local datasets. MySQL is better for online multi-user booking.

