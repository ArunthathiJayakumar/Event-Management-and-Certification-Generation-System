# Event Management System + Automated Certificate Generation (PHP + MySQL)

## Tech
- **Backend**: PHP 8+ (PDO, Sessions)
- **Frontend**: HTML, CSS, JavaScript (vanilla)
- **DB**: MySQL / MariaDB
- **PDF**: `setasign/fpdf`
- **QR**: `chillerlan/php-qrcode`

## Setup (Windows: XAMPP/WAMP/Laragon)
1. Put this project in your web server directory or configure a vhost.
   - Recommended: set **document root** to `public/`
2. Create a database (example: `event_cert_sys`)
3. Import SQL:
   - Run `database/schema.sql`
   - (Optional) Run `database/seed.sql` (after you created default users)
4. Install PHP dependencies (Composer required):
   - `composer install`
5. Configure DB in `app/config.php`
6. Open in browser:
   - `http://localhost/` (or your vhost)
7. (Recommended) Create default demo users + sample event:
   - Open `setup.php` once: `http://localhost/setup.php`
   - After it finishes, **delete `public/setup.php`**

## Default users (created by setup.php)
- **Admin**: `admin@example.com` / `Admin@12345`
- **Organizer**: `org@example.com` / `Org@12345`
- **Participant**: `p1@example.com` / `User@12345`

## Main flows
- **Admin**: create events, assign organizer(s)
- **Participant**: register for events, download certificate after result is declared
- **Organizer**: approve registrations, mark attendance, declare results
- **Verification**: QR opens `verify.php?cert=<CERT_UID>` (public)


