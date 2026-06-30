<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BiometricData;
use App\Models\BiometricEnrollmentSession;
use App\Models\BiometricLog;
use App\Models\Employee;
use App\Models\EmployeeDevice;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MobileBiometricController extends Controller
{
    public function validateEnrollment(Request $request): JsonResponse
    {
        [$user, $employee, $guardResponse] = $this->mobileEmployee($request);

        if ($guardResponse) {
            return $guardResponse;
        }

        $validator = Validator::make($request->all(), [
            'enrollment_token' => ['required', 'string', 'max:128'],
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422, [
                'errors' => $validator->errors(),
            ]);
        }

        $session = BiometricEnrollmentSession::where('token', $validator->validated()['enrollment_token'])->first();

        if ($failure = $this->enrollmentFailure($session, $employee)) {
            return $this->error($failure['message'], $failure['status']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Enrollment QR validated. Please verify fingerprint or Face ID.',
            'data' => [
                'employee_id' => $employee->id,
                'employee_name' => $employee->name,
                'biometric_type' => $session->biometric_type,
                'device_code' => $session->device_code,
            ],
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        [$user, $employee, $guardResponse] = $this->mobileEmployee($request);

        if ($guardResponse) {
            return $guardResponse;
        }

        $validator = Validator::make($request->all(), [
            'enrollment_token' => ['required', 'string', 'max:128'],
            'biometric_verified' => ['required', 'boolean'],
            'device_id' => ['nullable', 'string', 'max:150'],
            'device_name' => ['nullable', 'string', 'max:150'],
            'platform' => ['nullable', 'string', 'max:50'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            if (! $request->boolean('biometric_verified')) {
                return;
            }

            foreach (['device_id', 'device_name', 'platform'] as $field) {
                if (! $request->filled($field)) {
                    $validator->errors()->add($field, str_replace('_', ' ', ucfirst($field)).' is required after biometric verification.');
                }
            }
        });

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422, [
                'errors' => $validator->errors(),
            ]);
        }

        $data = $validator->validated();
        $session = BiometricEnrollmentSession::where('token', $data['enrollment_token'])->first();

        if (! $request->boolean('biometric_verified')) {
            $this->writeLog(
                employee: $employee,
                user: $user,
                session: $session,
                request: $request,
                verified: false,
                status: 'failed',
                message: 'Mobile biometric verification failed during enrollment.'
            );

            return $this->error('Mobile biometric verification is required before registration.', 422);
        }

        return DB::transaction(function () use ($data, $employee, $request, $user): JsonResponse {
            $employee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            $session = BiometricEnrollmentSession::where('token', $data['enrollment_token'])
                ->lockForUpdate()
                ->first();

            if ($failure = $this->enrollmentFailure($session, $employee)) {
                $this->writeLog(
                    employee: $employee,
                    user: $user,
                    session: $session,
                    request: $request,
                    verified: true,
                    status: 'failed',
                    message: $failure['message']
                );

                return $this->error($failure['message'], $failure['status']);
            }

            $now = now();
            $templateCode = $this->templateCode($employee->id, $session->biometric_type);

            EmployeeDevice::where('employee_id', $employee->id)
                ->where('device_id', '!=', $data['device_id'])
                ->update([
                    'biometric_enabled' => false,
                    'status' => 'removed',
                    'updated_at' => $now,
                ]);

            $device = EmployeeDevice::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'device_id' => $data['device_id'],
                ],
                [
                    'user_id' => $user->id,
                    'device_code' => $session->device_code,
                    'device_name' => $data['device_name'],
                    'platform' => $data['platform'],
                    'biometric_type' => $session->biometric_type,
                    'biometric_enabled' => true,
                    'status' => 'active',
                    'registered_at' => $now,
                    'last_used_at' => $now,
                ]
            );

            $employee->update([
                'biometric_type' => $session->biometric_type,
                'biometric_template_code' => $templateCode,
                'biometric_status' => 'registered',
                'device_code' => $session->device_code,
                'biometric_registered_at' => $now,
            ]);

            BiometricData::updateOrCreate(
                ['employee_id' => $employee->id],
                [
                    'biometric_type' => $session->biometric_type,
                    'biometric_template' => $templateCode,
                    'device_code' => $session->device_code,
                    'registered_at' => $now,
                ]
            );

            $session->update([
                'status' => 'used',
                'used_at' => $now,
                'user_id' => $user->id,
            ]);

            $this->writeLog(
                employee: $employee,
                user: $user,
                session: $session,
                request: $request,
                verified: true,
                status: 'success',
                message: 'Biometric authentication connected successfully.'
            );

            $payload = [
                'employee_id' => $employee->id,
                'employee_name' => $employee->name,
                'biometric_type' => $session->biometric_type,
                'biometric_template_code' => $templateCode,
                'device_name' => $device->device_name,
                'registered_at' => $now->toIso8601String(),
            ];

            return response()->json([
                'success' => true,
                'message' => 'Biometric authentication connected successfully.',
                'data' => $payload,
            ]);
        });
    }

    public function status(Request $request): JsonResponse
    {
        [$user, $employee, $guardResponse] = $this->mobileEmployee($request);

        if ($guardResponse) {
            return $guardResponse;
        }

        $employee->loadMissing('activeDevice');
        $device = $employee->activeDevice;

        return response()->json([
            'success' => true,
            'message' => 'Biometric status loaded successfully.',
            'data' => [
                'biometric_status' => $employee->biometric_status ?: 'not_registered',
                'biometric_type' => $employee->biometric_type,
                'biometric_template_code' => $employee->biometric_template_code,
                'device' => $device ? [
                    'device_id' => $device->device_id,
                    'device_name' => $device->device_name,
                    'platform' => $device->platform,
                    'status' => $device->status,
                ] : null,
            ],
        ]);
    }

    private function mobileEmployee(Request $request): array
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return [null, null, $this->error('Unauthenticated.', 401)];
        }

        $user->load(['employee.activeDevice']);

        if ($user->role !== 'employee') {
            return [null, null, $this->error('Only employee users can use the mobile biometric API.', 403)];
        }

        if ($user->status !== 'active') {
            return [null, null, $this->error('Your account is inactive. Contact the administrator.', 403)];
        }

        if (! $user->employee_id || ! $user->employee) {
            return [null, null, $this->error('Your account is not linked to an employee profile.', 403)];
        }

        if ($user->employee->status !== 'active') {
            return [null, null, $this->error('Your employee profile is inactive. Contact HR.', 403)];
        }

        return [$user, $user->employee, null];
    }

    private function enrollmentFailure(?BiometricEnrollmentSession $session, Employee $employee): ?array
    {
        if (! $session) {
            return ['message' => 'Invalid enrollment token.', 'status' => 404];
        }

        if ((int) $session->employee_id !== (int) $employee->id) {
            return ['message' => 'Enrollment QR does not belong to this employee account.', 'status' => 403];
        }

        if ($session->status === 'used' || $session->used_at) {
            return ['message' => 'This enrollment QR has already been used.', 'status' => 409];
        }

        if ($session->status === 'expired' || $session->expires_at->isPast()) {
            if ($session->status === 'pending') {
                $session->update(['status' => 'expired']);
            }

            return ['message' => 'This enrollment QR has expired.', 'status' => 410];
        }

        if ($session->status !== 'pending') {
            return ['message' => 'This enrollment QR is not active.', 'status' => 409];
        }

        $activeDevice = EmployeeDevice::where('employee_id', $employee->id)
            ->where('status', 'active')
            ->where('biometric_enabled', true)
            ->first();

        if ($employee->biometric_status === 'registered' && $activeDevice) {
            return ['message' => 'This employee is already registered with an active biometric device. Ask HR/Admin to reset registration first.', 'status' => 409];
        }

        return null;
    }

    private function writeLog(
        Employee $employee,
        User $user,
        ?BiometricEnrollmentSession $session,
        Request $request,
        bool $verified,
        string $status,
        string $message,
    ): void {
        BiometricLog::create([
            'employee_id' => $employee->id,
            'user_id' => $user->id,
            'enrollment_session_id' => $session?->id,
            'device_id' => $request->input('device_id'),
            'device_name' => $request->input('device_name'),
            'platform' => $request->input('platform'),
            'biometric_type' => $session?->biometric_type ?? $employee->biometric_type,
            'biometric_verified' => $verified,
            'status' => $status,
            'message' => $message,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }

    private function templateCode(int $employeeId, string $biometricType): string
    {
        return $biometricType === 'face_id'
            ? 'EMP-FACE-'.$employeeId
            : 'EMP-FP-'.$employeeId;
    }

    private function error(string $message, int $status, array $extra = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            ...$extra,
        ], $status);
    }
}
