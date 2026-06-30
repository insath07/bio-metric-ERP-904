<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BiometricData;
use App\Models\Employee;
use App\Models\EmployeeDevice;
use App\Models\LeaveRequest;
use App\Models\QrAttendanceSession;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ErpWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_active_user_can_login_and_inactive_user_cannot(): void
    {
        $active = $this->createUser('admin', password: 'secure-pass');

        $this->post('/login', [
            'email' => $active->email,
            'password' => 'secure-pass',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($active);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $inactive = $this->createUser('employee', status: 'inactive', password: 'secure-pass');

        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'secure-pass',
        ])->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_role_permissions_are_enforced(): void
    {
        $employee = $this->createUser('employee');
        $admin = $this->createUser('admin');

        $this->actingAs($employee)->get('/users')->assertForbidden();
        $this->actingAs($admin)->get('/users')->assertOk();
    }

    public function test_unlinked_shared_database_users_cannot_access_or_be_managed_by_this_module(): void
    {
        $sharedUser = User::create([
            'name' => 'Shared MediCore User',
            'email' => 'shared@example.test',
            'password' => 'password123',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->post('/login', [
            'email' => $sharedUser->email,
            'password' => 'password123',
        ])->assertRedirect('/');
        $this->assertGuest();

        $admin = $this->createUser('admin');
        $this->actingAs($admin)->delete('/users/'.$sharedUser->id)->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $sharedUser->id]);
    }

    public function test_admin_can_create_employee_with_biometric_and_login_account(): void
    {
        $admin = $this->createUser('admin');

        $response = $this->actingAs($admin)->post('/employees', [
            'employee_no' => 'EMP-1000',
            'name' => 'New Employee',
            'department' => 'Finance',
            'position' => 'Executive',
            'email' => 'new.employee@example.test',
            'phone' => '0771234567',
            'date_joined' => '2026-06-01',
            'status' => 'active',
            'biometric_type' => 'fingerprint',
            'biometric_template' => 'FP-EMP-1000',
            'device_code' => 'DEVICE-02',
            'create_user_account' => '1',
            'login_password' => 'employee123',
        ]);

        $employee = Employee::where('employee_no', 'EMP-1000')->firstOrFail();
        $user = User::where('employee_id', $employee->id)->firstOrFail();

        $response->assertRedirect(route('employees.biometric-enrollment', $employee));

        $this->assertDatabaseHas('biometric_data', [
            'employee_id' => $employee->id,
            'biometric_template' => 'FP-EMP-1000',
        ]);
        $this->assertSame('pending', $employee->biometric_status);
        $this->assertSame('fingerprint', $employee->biometric_type);
        $this->assertTrue(Hash::check('employee123', $user->password));

        $this->actingAs($admin)
            ->get(route('employees.biometric-enrollment', $employee))
            ->assertOk()
            ->assertSee('Please connect your biometric authentication using the employee mobile app.');
    }

    public function test_admin_can_reset_employee_biometric_registration(): void
    {
        $admin = $this->createUser('admin');
        [$employee, $employeeUser] = $this->createEmployeeUser();

        $employee->update([
            'biometric_type' => 'fingerprint',
            'biometric_template_code' => 'EMP-FP-'.$employee->id,
            'biometric_status' => 'registered',
            'device_code' => 'DEVICE-01',
            'biometric_registered_at' => now(),
        ]);

        EmployeeDevice::create([
            'employee_id' => $employee->id,
            'user_id' => $employeeUser->id,
            'device_code' => 'DEVICE-01',
            'device_id' => 'reset-phone-001',
            'device_name' => 'Reset Phone',
            'platform' => 'android',
            'biometric_type' => 'fingerprint',
            'biometric_enabled' => true,
            'status' => 'active',
            'registered_at' => now(),
            'last_used_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('employees.biometric-reset', $employee))
            ->assertRedirect(route('employees.biometric-enrollment', $employee));

        $employee->refresh();

        $this->assertSame('not_registered', $employee->biometric_status);
        $this->assertNull($employee->biometric_template_code);
        $this->assertFalse(EmployeeDevice::where('employee_id', $employee->id)
            ->where('status', 'active')
            ->where('biometric_enabled', true)
            ->exists());
    }

    public function test_biometric_mark_page_generates_mobile_qr_capture_session(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get('/attendance/mark?type=check_in')
            ->assertOk()
            ->assertSee('Mobile QR + Biometric Check-in / Check-out')
            ->assertDontSee('Biometric Template / Demo Code');

        $session = QrAttendanceSession::firstOrFail();

        $this->assertSame('check_in', $session->attendance_type);
        $this->assertSame('active', $session->status);
        $this->assertSame($admin->id, $session->created_by);
    }

    public function test_attendance_check_in_and_check_out_are_validated_and_calculated(): void
    {
        Carbon::setTestNow('2026-06-29 18:00:00');
        [$employee, $user] = $this->createEmployeeUser();

        $checkIn = [
            'action' => 'check_in',
            'attendance_date' => '2026-06-29',
            'attendance_time' => '08:55',
            'biometric_template' => 'FP-TEST-1001',
            'device_name' => 'DEVICE-01',
        ];

        $this->actingAs($user)->post('/attendance/record', $checkIn)
            ->assertRedirect('/attendance');

        $this->actingAs($user)->post('/attendance/record', [
            ...$checkIn,
            'action' => 'check_out',
            'attendance_time' => '17:00',
        ])->assertRedirect('/attendance');

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-29 00:00:00',
            'working_minutes' => 485,
            'status' => 'present',
        ]);

        $this->actingAs($user)->post('/attendance/record', [
            ...$checkIn,
            'action' => 'check_out',
            'attendance_time' => '17:30',
        ])->assertSessionHasErrors('action');
    }

    public function test_checkout_without_checkin_does_not_create_an_empty_attendance(): void
    {
        Carbon::setTestNow('2026-06-29 18:00:00');
        [$employee, $user] = $this->createEmployeeUser();

        $this->actingAs($user)->post('/attendance/record', [
            'action' => 'check_out',
            'attendance_date' => '2026-06-29',
            'attendance_time' => '17:00',
            'biometric_template' => 'FP-TEST-1001',
        ])->assertSessionHasErrors('action');

        $this->assertFalse(Attendance::where('employee_id', $employee->id)->exists());
    }

    public function test_web_attendance_rejects_employee_without_completed_mobile_biometric_registration(): void
    {
        Carbon::setTestNow('2026-06-29 08:55:00');
        $employee = Employee::create([
            'employee_no' => 'EMP-PENDING-BIO',
            'name' => 'Pending Biometric',
            'department' => 'Operations',
            'position' => 'Executive',
            'email' => 'pending.bio@example.test',
            'date_joined' => '2026-01-01',
            'status' => 'active',
            'biometric_type' => 'fingerprint',
            'biometric_template_code' => 'FP-PENDING-BIO',
            'biometric_status' => 'pending',
            'device_code' => 'DEVICE-01',
        ]);
        $user = $this->createUser('employee', employee: $employee);

        BiometricData::create([
            'employee_id' => $employee->id,
            'biometric_type' => 'fingerprint',
            'biometric_template' => 'FP-PENDING-BIO',
            'device_code' => 'DEVICE-01',
            'registered_at' => null,
        ]);

        $this->actingAs($user)->post('/attendance/record', [
            'action' => 'check_in',
            'attendance_date' => '2026-06-29',
            'attendance_time' => '08:55',
            'biometric_template' => 'FP-PENDING-BIO',
            'device_name' => 'DEVICE-01',
        ])->assertSessionHasErrors('biometric_template');

        $this->assertFalse(Attendance::where('employee_id', $employee->id)->exists());
    }

    public function test_overlapping_leave_requests_are_rejected(): void
    {
        Carbon::setTestNow('2026-06-29 10:00:00');
        [, $user] = $this->createEmployeeUser();

        $leave = [
            'leave_type' => 'Annual',
            'start_date' => '2026-07-05',
            'end_date' => '2026-07-07',
            'reason' => 'Family event',
        ];

        $this->actingAs($user)->post('/leaves', $leave)->assertRedirect('/leaves');
        $this->actingAs($user)->post('/leaves', $leave)->assertSessionHasErrors('start_date');

        $this->assertSame(1, LeaveRequest::count());
    }

    public function test_database_seeder_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, Employee::whereIn('employee_no', ['EMP-0001', 'EMP-0002', 'EMP-0003'])->count());
        $this->assertSame(3, User::whereIn('email', ['admin@erp.test', 'hr@erp.test', 'employee@erp.test'])->count());
        $this->assertSame(3, BiometricData::count());

        $mobileDemoEmployee = Employee::where('employee_no', 'EMP-0003')->firstOrFail();

        $this->assertSame('not_registered', $mobileDemoEmployee->biometric_status);
        $this->assertFalse(EmployeeDevice::where('employee_id', $mobileDemoEmployee->id)
            ->where('status', 'active')
            ->where('biometric_enabled', true)
            ->exists());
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
            'employee_no' => 'EMP-TEST-1001',
            'name' => 'Test Employee',
            'department' => 'Operations',
            'position' => 'Executive',
            'email' => 'test.employee@example.test',
            'date_joined' => '2026-01-01',
            'status' => 'active',
            'biometric_type' => 'fingerprint',
            'biometric_template_code' => 'FP-TEST-1001',
            'biometric_status' => 'registered',
            'device_code' => 'DEVICE-01',
            'biometric_registered_at' => now(),
        ]);

        BiometricData::create([
            'employee_id' => $employee->id,
            'biometric_type' => 'fingerprint',
            'biometric_template' => 'FP-TEST-1001',
            'device_code' => 'DEVICE-01',
            'registered_at' => now(),
        ]);

        $user = $this->createUser('employee', employee: $employee);

        EmployeeDevice::create([
            'employee_id' => $employee->id,
            'user_id' => $user->id,
            'device_code' => 'DEVICE-01',
            'device_id' => 'web-demo-device',
            'device_name' => 'DEVICE-01',
            'platform' => 'web-demo',
            'biometric_type' => 'fingerprint',
            'biometric_enabled' => true,
            'status' => 'active',
            'registered_at' => now(),
            'last_used_at' => now(),
        ]);

        return [$employee, $user];
    }
}
