# Biometric Employee Attendance Management ERP System - Laravel 13

A Laravel + MySQL ERP project for employee attendance management with biometric verification simulation, leave management, reports, and role-based access for Admin, HR Manager, and Employee.

## Quick Start

```bash
composer install
cp .env.example .env
php artisan key:generate
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS medicore_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed
npm install
npm run build
php artisan serve --host=0.0.0.0 --port=8000
```

Open: `http://127.0.0.1:8000`

## Demo Login

| Role | Email | Password | Demo Biometric Code |
|---|---|---|---|
| Admin | admin@erp.test | admin123 | ADMIN-FP-1001 |
| HR Manager | hr@erp.test | hr123456 | HR-FACE-1002 |
| Employee | employee@erp.test | emp123456 | Generated after mobile enrollment |

The configured database is `medicore_erp`. Existing MediCore tables and users are preserved; this module only manages employee-linked ERP users. Do not run `migrate:fresh` on this shared database because it drops every table.

## Mobile App Connection

Run the ERP API on the LAN with:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Use these API base URLs in the Flutter app:

- Android emulator: `http://10.0.2.2:8000/api`
- Same computer/web/desktop/iOS simulator: `http://127.0.0.1:8000/api`
- Physical phone: `http://YOUR_COMPUTER_LAN_IP:8000/api`

For the demo mobile flow, log in as admin, open the Demo Employee biometric enrollment page, scan that QR from the mobile app using `employee@erp.test`, then scan `Attendance > QR Attendance`.

## Modules

- Authentication and role-based authorization
- Employee management
- Biometric data registration
- Attendance check-in/check-out
- Working hour calculation
- Leave request approval workflow
- Attendance reports and CSV export
- User and role administration
