<?php

namespace Tests\Feature;

use App\Models\BiometricEnrollmentSession;
use App\Models\BiometricLog;
use App\Models\Employee;
use App\Models\EmployeeDevice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileBiometricEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_employee_can_validate_and_complete_mobile_biometric_enrollment(): void
    {
        Carbon::setTestNow('2026-06-29 10:00:00');
        [$employee, $user] = $this->createPendingEmployeeUser();
        Sanctum::actingAs($user, ['mobile-attendance']);

        $session = BiometricEnrollmentSession::create([
            'employee_id' => $employee->id,
            'user_id' => $user->id,
            'token' => 'enroll-token-123',
            'biometric_type' => 'fingerprint',
            'device_code' => 'DEVICE-01',
            'status' => 'pending',
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->postJson('/api/mobile/biometric/enrollment/validate', [
            'enrollment_token' => $session->token,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.employee_id', $employee->id)
            ->assertJsonPath('data.biometric_type', 'fingerprint');

        $this->postJson('/api/mobile/biometric/register', [
            'enrollment_token' => $session->token,
            'biometric_verified' => true,
            'device_id' => 'phone-new-001',
            'device_name' => 'Samsung A15',
            'platform' => 'android',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.employee_id', $employee->id)
            ->assertJsonPath('data.biometric_template_code', 'EMP-FP-'.$employee->id);

        $employee->refresh();

        $this->assertSame('registered', $employee->biometric_status);
        $this->assertSame('EMP-FP-'.$employee->id, $employee->biometric_template_code);
        $this->assertSame('used', $session->refresh()->status);
        $this->assertTrue(EmployeeDevice::where('employee_id', $employee->id)
            ->where('device_id', 'phone-new-001')
            ->where('status', 'active')
            ->where('biometric_enabled', true)
            ->exists());
        $this->assertSame(1, BiometricLog::where('status', 'success')->count());

        $this->getJson('/api/mobile/biometric/status')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.biometric_status', 'registered')
            ->assertJsonPath('data.device.device_id', 'phone-new-001');
    }

    public function test_mobile_biometric_registration_rejects_wrong_employee_and_false_biometric(): void
    {
        Carbon::setTestNow('2026-06-29 10:00:00');
        [$employee, $user] = $this->createPendingEmployeeUser('one');
        [, $otherUser] = $this->createPendingEmployeeUser('two');
        Sanctum::actingAs($otherUser, ['mobile-attendance']);

        $session = BiometricEnrollmentSession::create([
            'employee_id' => $employee->id,
            'user_id' => $user->id,
            'token' => 'enroll-token-wrong-user',
            'biometric_type' => 'face_id',
            'device_code' => 'DEVICE-01',
            'status' => 'pending',
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->postJson('/api/mobile/biometric/enrollment/validate', [
            'enrollment_token' => $session->token,
        ])->assertForbidden()
            ->assertJsonPath('success', false);

        Sanctum::actingAs($user, ['mobile-attendance']);

        $this->postJson('/api/mobile/biometric/register', [
            'enrollment_token' => $session->token,
            'biometric_verified' => false,
        ])->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertSame('pending', $session->refresh()->status);
        $this->assertSame(1, BiometricLog::where('status', 'failed')->count());
    }

    private function createPendingEmployeeUser(string $suffix = ''): array
    {
        $suffix = $suffix ?: uniqid();
        $employee = Employee::create([
            'employee_no' => 'EMP-ENROLL-'.$suffix,
            'name' => 'Enrollment Employee '.$suffix,
            'department' => 'Operations',
            'position' => 'Executive',
            'email' => 'enroll.'.$suffix.'@example.test',
            'date_joined' => '2026-01-01',
            'status' => 'active',
            'biometric_type' => 'fingerprint',
            'biometric_template_code' => 'EMP-FP-PENDING-'.$suffix,
            'biometric_status' => 'pending',
            'device_code' => 'DEVICE-01',
        ]);

        $user = User::create([
            'name' => 'Enrollment User '.$suffix,
            'email' => 'enroll.user.'.$suffix.'@example.test',
            'password' => 'password123',
            'role' => 'employee',
            'status' => 'active',
            'employee_id' => $employee->id,
        ]);

        return [$employee, $user];
    }
}
