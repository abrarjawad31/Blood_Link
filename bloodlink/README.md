# BloodLink — Peer-to-Peer Blood Seeker & Donor Platform

**BloodLink** is a clean, procedural PHP 8.x + MySQL + Vanilla HTML/CSS/JS web application that connects blood seekers directly with verified, eligible peer blood donors — with **zero** external Composer or npm dependencies.

---

## Key Features
- **Strictly Peer-to-Peer:** No Hospital or Blood Bank portals.
- **Unified Account & Mode Switcher:** One account can post blood requests in **Seeker Mode** and switch to **Donor Mode** after completing the medical eligibility checklist.
- **ABO/Rh Compatibility Matrix:** Automatically filters compatible donors for seekers and compatible requests for donors (`includes/compatibility.php`).
- **90-Day Medical Cooldown:** Tracks `last_donation_date` and prevents over-donation (`COOLDOWN_DAYS = 90`).
- **Haversine Distance Tiering:** Ranks nearby matches into Tier 1 (`<= 5 km`) and Tier 2 (`<= 15 km`).
- **Privacy & Direct Chat:** Donor phone numbers stay masked until a donor accepts a request, unlocking live arrival status (`On the way` / `Arrived`) and 5-second polled chat.
- **Local `DEV_MODE` OTP:** Displays the 6-digit OTP on-screen and logs it to `uploads/otp_dev.log` so you can test locally on XAMPP without an SMS gateway.
- **Admin Moderation & Analytics:** Supply-demand breakdown, abuse/broker moderation queue, community blood drives, and regional shortage broadcasts.

---

## Step-by-Step XAMPP & phpMyAdmin Setup

1. **Place the Project Folder in XAMPP**
   - Copy or move the `bloodlink/` folder into `C:\xampp\htdocs\bloodlink\`.
   - Confirm the entry file exists at `C:\xampp\htdocs\bloodlink\public\index.php`.

2. **Start Apache & MySQL**
   - Open **XAMPP Control Panel**.
   - Click **Start** next to **Apache** and **MySQL**.

3. **Import the Database via phpMyAdmin**
   - Open your browser and go to `http://localhost/phpmyadmin`.
   - Click the **Import** tab at the top.
   - Click **Choose File** and select `C:\xampp\htdocs\bloodlink\database\bloodlink_schema.sql`.
   - Click **Import** (Go). This creates the `bloodlink` database (`utf8mb4_unicode_ci`), all 12 tables, and realistic sample seed data.

4. **Check Database Credentials (if needed)**
   - Default XAMPP settings (`root` with empty password) are pre-configured in `config/db.php`.
   - If your MySQL root user has a password, update `DB_PASS` in `config/db.php`.

5. **Open BloodLink in Your Browser**
   - Visit: `http://localhost/bloodlink/public/index.php`

---

## Demo Login Accounts (`DEV_MODE = true`)

On the login page (`public/auth/login.php`), enter any phone number or email below. The 6-digit OTP will appear directly on the `verify_otp.php` screen!

| Role | Name | Phone | Email | Notes |
| :--- | :--- | :--- | :--- | :--- |
| **Admin** | Admin Moderator | `01700000001` | `admin@bloodlink.local` | Access Analytics, Moderation, Drives, Broadcasts |
| **Seeker + Donor (O-)** | Ayesha Rahman | `01711000002` | `ayesha@bloodlink.local` | Eligible donor (last donated 130 days ago) |
| **Seeker + Donor (A+)** | Tanvir Hasan | `01711000003` | `tanvir@bloodlink.local` | Has an active `on_the_way` donation + chat |
| **Seeker + Donor (B+)** | Nusrat Jahan | `01711000004` | `nusrat@bloodlink.local` | In 90-day cooldown (donated 25 days ago) |
| **Seeker Only** | Rafiqul Islam | `01711000005` | `rafiq@bloodlink.local` | Has open SOS & matched requests |
