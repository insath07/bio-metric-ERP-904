<?php

namespace App\Http\Controllers;

use App\Models\BiometricData;
use App\Models\BiometricEnrollmentSession;
use App\Models\BiometricLog;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BiometricEnrollmentController extends Controller
{
    public function show(Request $request, Employee $employee)
    {
        $employee->load(['activeDevice', 'biometricData', 'user']);
        $this->expirePendingSessions($employee);

        $session = null;

        if ($employee->biometric_status !== 'registered' || ! $employee->activeDevice) {
            $session = $this->createEnrollmentSession($request, $employee);
            $employee->refresh()->load(['activeDevice', 'biometricData', 'user']);
        }

        $qrPayload = $session ? json_encode([
            'type' => 'biometric_enrollment',
            'token' => $session->token,
        ], JSON_THROW_ON_ERROR) : null;

        return view('employees.biometric-enrollment', compact('employee', 'qrPayload', 'session'));
    }

    public function status(Employee $employee, string $token): JsonResponse
    {
        $session = BiometricEnrollmentSession::where('employee_id', $employee->id)
            ->where('token', $token)
            ->first();

        if (! $session) {
            return response()->json([
                'success' => false,
                'message' => 'Enrollment session not found.',
            ], 404);
        }

        if ($session->status === 'pending' && $session->expires_at->isPast()) {
            $session->update(['status' => 'expired']);
            $session->refresh();
        }

        $employee->refresh()->load('activeDevice');
        $device = $employee->activeDevice;

        return response()->json([
            'success' => true,
            'message' => $session->status === 'used'
                ? 'Biometric Authentication Connected Successfully'
                : 'Enrollment status loaded.',
            'status' => $session->status,
            'employee_name' => $employee->name,
            'biometric_status' => $employee->biometric_status ?: 'not_registered',
            'biometric_template_code' => $employee->biometric_template_code,
            'device_name' => $device?->device_name,
            'registered_at' => $employee->biometric_registered_at?->toDateTimeString(),
            'data' => [
                'status' => $session->status,
                'employee_name' => $employee->name,
                'biometric_type' => $employee->biometric_type,
                'biometric_status' => $employee->biometric_status ?: 'not_registered',
                'biometric_template_code' => $employee->biometric_template_code,
                'device_name' => $device?->device_name,
                'registered_at' => $employee->biometric_registered_at?->toDateTimeString(),
                'expires_at' => $session->expires_at->toIso8601String(),
            ],
        ]);
    }

    public function reset(Request $request, Employee $employee)
    {
        DB::transaction(function () use ($employee, $request): void {
            $employee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();

            $employee->devices()
                ->where('status', 'active')
                ->update([
                    'biometric_enabled' => false,
                    'status' => 'removed',
                    'updated_at' => now(),
                ]);

            $employee->biometricEnrollmentSessions()
                ->where('status', 'pending')
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => now(),
                ]);

            $employee->update([
                'biometric_status' => 'not_registered',
                'biometric_template_code' => null,
                'biometric_registered_at' => null,
            ]);

            $employee->biometricData?->update([
                'registered_at' => null,
            ]);

            BiometricLog::create([
                'employee_id' => $employee->id,
                'user_id' => $request->user()->id,
                'biometric_type' => $employee->biometric_type,
                'biometric_verified' => false,
                'status' => 'success',
                'message' => 'Biometric registration reset by HR/Admin.',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()
            ->route('employees.biometric-enrollment', $employee)
            ->with('success', 'Biometric registration reset. Generate a new mobile enrollment QR.');
    }

    private function createEnrollmentSession(Request $request, Employee $employee): BiometricEnrollmentSession
    {
        return DB::transaction(function () use ($employee, $request): BiometricEnrollmentSession {
            $employee = Employee::with(['biometricData', 'user'])
                ->whereKey($employee->id)
                ->lockForUpdate()
                ->firstOrFail();

            $employee->biometricEnrollmentSessions()
                ->where('status', 'pending')
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => now(),
                ]);

            $biometricType = $employee->biometric_type
                ?: $employee->biometricData?->biometric_type
                ?: 'fingerprint';
            $deviceCode = $employee->device_code
                ?: $employee->biometricData?->device_code
                ?: 'DEVICE-01';
            $templateCode = $employee->biometric_template_code
                ?: $this->templateCode($employee->id, $biometricType);

            $employee->update([
                'biometric_type' => $biometricType,
                'biometric_template_code' => $templateCode,
                'biometric_status' => 'pending',
                'device_code' => $deviceCode,
                'biometric_registered_at' => null,
            ]);

            BiometricData::updateOrCreate(
                ['employee_id' => $employee->id],
                [
                    'biometric_type' => $biometricType,
                    'biometric_template' => $templateCode,
                    'device_code' => $deviceCode,
                    'registered_at' => null,
                ]
            );

            return BiometricEnrollmentSession::create([
                'employee_id' => $employee->id,
                'user_id' => $employee->user?->id,
                'token' => $this->uniqueToken(),
                'biometric_type' => $biometricType,
                'device_code' => $deviceCode,
                'status' => 'pending',
                'expires_at' => now()->addMinutes(10),
                'created_by' => $request->user()->id,
            ]);
        });
    }

    private function expirePendingSessions(Employee $employee): void
    {
        $employee->biometricEnrollmentSessions()
            ->where('status', 'pending')
            ->where('expires_at', '<=', now())
            ->update([
                'status' => 'expired',
                'updated_at' => now(),
            ]);
    }

    private function templateCode(int $employeeId, string $biometricType): string
    {
        return $biometricType === 'face_id'
            ? 'EMP-FACE-'.$employeeId
            : 'EMP-FP-'.$employeeId;
    }

    private function uniqueToken(): string
    {
        do {
            $token = Str::random(64);
        } while (BiometricEnrollmentSession::where('token', $token)->exists());

        return $token;
    }
}
