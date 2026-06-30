<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BiometricData;
use App\Models\BiometricLog;
use App\Models\Employee;
use App\Models\EmployeeDevice;
use App\Models\QrAttendanceSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileQrAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_only_employee_users_can_login_to_mobile_api(): void
    {
        [, $employeeUser] = $this->createEmployeeUser();
        $adminUser = $this->createUser('admin');

        $this->postJson('/api/mobile/login', [
            'email' => $employeeUser->email,
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['token', 'user', 'employee', 'data' => ['token', 'user', 'employee']]);

        $this->postJson('/api/mobile/login', [
            'email' => $adminUser->email,
            'password' => 'password123',
        ])->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_mobile_employee_can_validate_qr_mark_attendance_and_read_history(): void
    {
        Carbon::setTestNow('2026-06-29 08:55:00');
        [$employee, $user] = $this->createEmployeeUser();
        Sanctum::actingAs($user, ['mobile-attendance']);

        $qr = QrAttendanceSession::create([
            'token' => 'qr-token-check-in',
            'attendance_type' => 'auto',
            'expires_at' => now()->addSeconds(60),
            'status' => 'active',
        ]);

        $this->postJson('/api/attendance/qr/validate', [
            'qr_token' => $qr->token,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('qr_session_id', $qr->id)
            ->assertJsonPath('attendance_type', 'auto');

        $this->postJson('/api/attendance/mark', [
            'qr_token' => $qr->token,
            'biometric_verified' => true,
            'device_id' => 'phone-001',
            'device_name' => 'Pixel Test',
            'platform' => 'android',
            'latitude' => 6.927079,
            'longitude' => 79.861244,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('attendance_type', 'check_in')
            ->assertJsonPath('employee_name', $employee->name);

        $attendance = Attendance::where('employee_id', $employee->id)->firstOrFail();

        $this->assertTrue($attendance->biometric_verified);
        $this->assertSame('mobile_qr_biometric', $attendance->method);
        $this->assertSame('phone-001', $attendance->device_id);
        $this->assertSame('used', $qr->refresh()->status);
        $this->assertSame(1, BiometricLog::where('status', 'success')->count());

        $this->getJson('/api/attendance/history')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.biometric_verified', true);
    }

    public function test_mobile_attendance_rejects_false_biometric_and_used_qr(): void
    {
        Carbon::setTestNow('2026-06-29 08:55:00');
        [, $user] = $this->createEmployeeUser();
        Sanctum::actingAs($user, ['mobile-attendance']);

        $qr = QrAttendanceSession::create([
            'token' => 'qr-token-false-bio',
            'attendance_type' => 'auto',
            'expires_at' => now()->addSeconds(60),
            'status' => 'active',
        ]);

        $this->postJson('/api/attendance/mark', [
            'qr_token' => $qr->token,
            'biometric_verified' => false,
        ])->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertSame('active', $qr->refresh()->status);
        $this->assertSame(1, BiometricLog::where('status', 'failed')->count());

        $this->postJson('/api/attendance/mark', [
            'qr_token' => $qr->token,
            'biometric_verified' => true,
            'device_id' => 'phone-001',
        ])->assertOk();

        $this->postJson('/api/attendance/mark', [
            'qr_token' => $qr->token,
            'biometric_verified' => true,
            'device_id' => 'phone-001',
        ])->assertStatus(409)
            ->assertJsonPath('success', false);
    }

    public function test_expired_qr_is_rejected_and_marked_expired(): void
    {
        Carbon::setTestNow('2026-06-29 09:00:00');
        [, $user] = $this->createEmployeeUser();
        Sanctum::actingAs($user, ['mobile-attendance']);

        $qr = QrAttendanceSession::create([
            'token' => 'qr-token-expired',
            'attendance_type' => 'auto',
            'expires_at' => now()->subSecond(),
            'status' => 'active',
        ]);

        $this->postJson('/api/attendance/qr/validate', [
            'qr_token' => $qr->token,
        ])->assertStatus(410)
            ->assertJsonPath('success', false);

        $this->assertSame('expired', $qr->refresh()->status);
    }

    private function createUser(
        string $role,
        string $status = 'active',
        string $password = 'password123',
        ?Employee $employee = null,
    ): User {
        $suffix = uniqid();
        $employee ??= Employee::create([
            'employee_no' => 'EMP-'.$suffix,
            'name' => ucfirst($role).' Employee',
            'department' => 'Testing',
            'position' => 'Tester',
            'email' => 'employee.'.$suffix.'@example.test',
            'status' => 'active',
        ]);

        return User::create([
            'name' => ucfirst($role).' User',
            'email' => $role.'.'.$suffix.'@example.test',
            'password' => $password,
            'role' => $role,
            'status' => $status,
            'employee_id' => $employee?->id,
        ]);
    }

    private function createEmployeeUser(): array
    {
        $employee = Employee::create([
            'employee_no' => 'EMP-MOBILE-'.uniqid(),
            'name' => 'Mobile Employee',
            'department' => 'Operations',
            'position' => 'Executive',
            'email' => 'mobile.employee.'.uniqid().'@example.test',
            'date_joined' => '2026-01-01',
            'status' => 'active',
            'biometric_type' => 'fingerprint',
            'biometric_template_code' => 'EMP-FP-MOBILE',
            'biometric_status' => 'registered',
            'device_code' => 'DEVICE-01',
            'biometric_registered_at' => now(),
        ]);

        BiometricData::create([
            'employee_id' => $employee->id,
            'biometric_type' => 'fingerprint',
            'biometric_template' => 'EMP-FP-MOBILE-'.$employee->id,
            'device_code' => 'DEVICE-01',
            'registered_at' => now(),
        ]);

        $user = $this->createUser('employee', employee: $employee);

        EmployeeDevice::create([
            'employee_id' => $employee->id,
            'user_id' => $user->id,
            'device_code' => 'DEVICE-01',
            'device_id' => 'phone-001',
            'device_name' => 'Pixel Test',
            'platform' => 'android',
            'biometric_type' => 'fingerprint',
            'biometric_enabled' => true,
            'status' => 'active',
            'registered_at' => now(),
            'last_used_at' => now(),
        ]);

        return [$employee, $user];
    }
}
