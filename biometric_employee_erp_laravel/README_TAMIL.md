# Biometric Employee Attendance Management ERP System - Laravel 13 Version

இந்த project CIT210 Enterprise Software Development tutorial proposal அடிப்படையில் Laravel framework-ல் செய்யப்பட்ட ERP system.

## Main Modules

- User Authentication: Admin, HR Manager, Employee login
- Role Based Access Control
- Employee Management: add, edit, delete, view employee
- Biometric Data Registration: fingerprint / face ID demo template
- Biometric Attendance Capture: check-in, check-out, duplicate attendance prevention
- Working Hours Auto Calculation
- Leave Management: apply, approve, reject
- Reports: attendance report, monthly working hours, late/half-day report, CSV export, print/save PDF
- System Administration: users and roles management

## Requirements

- PHP 8.3 or higher
- Composer
- MySQL / MariaDB
- XAMPP or Laravel Herd/Laragon
- VS Code

## XAMPP + CMD Full Setup Steps

### 1. Extract project

Extract this folder to:

```cmd
C:\xampp\htdocs\biometric_employee_erp_laravel
```

### 2. Open terminal

```cmd
cd C:\xampp\htdocs\biometric_employee_erp_laravel
```

### 3. Install Laravel dependencies

```cmd
composer install
```

### 4. Create .env file

```cmd
copy .env.example .env
```

### 5. Generate app key

```cmd
php artisan key:generate
```

### 6. Create database

Open phpMyAdmin and create database:

```text
medicore_erp
```

or CMD:

```cmd
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS medicore_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 7. Update .env database details

Default XAMPP root without password:

```env
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=medicore_erp
DB_USERNAME=root
DB_PASSWORD=
```

### 8. Run migration and seed demo data

```cmd
php artisan migrate --seed
```

### 9. Start Laravel server

```cmd
php artisan serve
```

### 10. Open browser

```text
http://127.0.0.1:8000
```

## Login Details

### Admin

```text
Email: admin@erp.test
Password: admin123
Biometric Code: ADMIN-FP-1001
```

### HR Manager

```text
Email: hr@erp.test
Password: hr123456
Biometric Code: HR-FACE-1002
```

### Employee

```text
Email: employee@erp.test
Password: emp123456
Biometric Code: EMP-FP-1003
```

## Important Biometric Note

Real fingerprint / face ID device connect செய்ய vendor SDK, driver, API integration தேவை. இந்த Laravel version university demo-க்கு suitable ஆக biometric template simulation use செய்கிறது. அதாவது real device இல்லாம fingerprint/face ID code மூலம் attendance flow test செய்யலாம்.

## Useful Commands

```cmd
php artisan migrate --seed
php artisan route:list
php artisan cache:clear
php artisan config:clear
php artisan serve
```

## Project Structure

```text
app/Http/Controllers    -> ERP controllers
app/Models              -> User, Employee, BiometricData, Attendance, LeaveRequest
database/migrations     -> MySQL table structure
database/seeders        -> demo login and sample data
resources/views         -> Blade UI pages
public/css/app.css      -> project design
routes/web.php          -> web routes
```

> முக்கியம்: `medicore_erp` shared database-ல் existing pharmacy/finance tables உள்ளதால் `php artisan migrate:fresh` பயன்படுத்த வேண்டாம். அது எல்லா tables-ஐயும் delete செய்யும். சாதாரணமாக `php artisan migrate --seed` மட்டும் பயன்படுத்தவும்.
