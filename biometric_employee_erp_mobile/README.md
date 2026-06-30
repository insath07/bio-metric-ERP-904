# Bio ERP Mobile

Flutter mobile app for the Laravel Biometric Employee ERP. The app connects to the ERP API, lets an employee enroll phone biometric authentication, scans ERP QR attendance, and records check-in/check-out through Laravel Sanctum.

## 1. Start the Laravel ERP API

From the Laravel project:

```powershell
cd ..\biometric_employee_erp_laravel
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=0.0.0.0 --port=8000
```

Open the ERP in a browser:

```text
http://127.0.0.1:8000
```

Demo web logins:

```text
Admin:    admin@erp.test / admin123
HR:       hr@erp.test / hr123456
Employee: employee@erp.test / emp123456
```

## 2. Choose the mobile API URL

The API URL must point to Laravel's `/api` path.

Android emulator:

```text
http://10.0.2.2:8000/api
```

Flutter web, Windows/macOS/Linux desktop, or iOS simulator:

```text
http://127.0.0.1:8000/api
```

Physical Android/iPhone on the same WiFi:

```text
http://YOUR_COMPUTER_LAN_IP:8000/api
```

On Windows, find the LAN IP with:

```powershell
ipconfig
```

Use the IPv4 address from your active WiFi/Ethernet adapter. Do not use `127.0.0.1` on a real phone because that points to the phone itself.

## 3. Run the Flutter app

From this mobile project:

```powershell
flutter pub get
flutter run
```

For a physical phone, pass the ERP API URL at build/run time:

```powershell
flutter run --dart-define=API_BASE_URL=http://YOUR_COMPUTER_LAN_IP:8000/api
```

You can also edit the ERP API URL directly on the login screen. The app accepts either `http://IP:8000` or `http://IP:8000/api` and normalizes it to `/api`.

## 4. Demo mobile flow

1. Log in to the ERP web app as admin.
2. Open `Employees`, select `Demo Employee`, then open `Biometric Enrollment`.
3. Log in to the mobile app as `employee@erp.test` / `emp123456`.
4. Tap `Scan Enrollment QR`, scan the ERP enrollment QR, and confirm fingerprint/Face ID on the phone.
5. In ERP web, open `Attendance > QR Attendance`.
6. In the mobile app, tap `Scan Attendance QR`, scan the attendance QR, and confirm phone biometric authentication.

After enrollment, the real phone becomes the authorized employee device. Attendance from another phone will be rejected until HR/Admin resets biometric registration.

## Troubleshooting

If login fails from a real phone, make sure the phone and computer are on the same WiFi, Laravel is running with `--host=0.0.0.0`, and Windows Firewall allows port `8000`.

If QR scanning opens but attendance is rejected, complete biometric enrollment first from the employee enrollment page.

If Android emulator cannot connect, use `http://10.0.2.2:8000/api`, not `127.0.0.1`.
