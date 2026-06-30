<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\BiometricLog;
use App\Models\Employee;
use App\Models\EmployeeDevice;
use App\Models\QrAttendanceSession;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MobileAttendanceController extends Controller
{
    public function validateQr(Request $request): JsonResponse
    {
        [$user, $employee, $guardResponse] = $this->mobileEmployee($request);

        if ($guardResponse) {
            return $guardResponse;
        }

        $validator = Validator::make($request->all(), [
            'qr_token' => ['required', 'string', 'max:128'],
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422, [
                'errors' => $validator->errors(),
            ]);
        }

        $session = QrAttendanceSession::where('token', $validator->validated()['qr_token'])->first();

        if ($failure = $this->qrFailure($session)) {
            return $this->error($failure['message'], $failure['status']);
        }

        return response()->json([
            'success' => true,
            'message' => 'QR attendance session is valid.',
            'qr_session_id' => $session->id,
            'attendance_type' => $session->attendance_type,
            'expires_at' => $session->expires_at->toIso8601String(),
            'data' => [
                'qr_session_id' => $session->id,
                'attendance_type' => $session->attendance_type,
                'expires_at' => $session->expires_at->toIso8601String(),
                'employee_id' => $employee->id,
                'employee_name' => $employee->name,
            ],
        ]);
    }

    public function mark(Request $request): JsonResponse
    {
        [$user, $employee, $guardResponse] = $this->mobileEmployee($request);

        if ($guardResponse) {
            return $guardResponse;
        }

        $validator = Validator::make($request->all(), [
            'qr_token' => ['required', 'string', 'max:128'],
            'biometric_verified' => ['required', 'boolean'],
            'device_id' => ['nullable', 'string', 'max:150'],
            'device_name' => ['nullable', 'string', 'max:150'],
            'platform' => ['nullable', 'string', 'max:50'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422, [
                'errors' => $validator->errors(),
            ]);
        }

        $data = $validator->validated();

        if (! $request->boolean('biometric_verified')) {
            $session = QrAttendanceSession::where('token', $data['qr_token'])->first();
            $this->writeBiometricLog(
                employee: $employee,
                user: $user,
                session: $session,
                attendance: null,
                request: $request,
                verified: false,
                status: 'failed',
                message: 'Mobile biometric verification failed.'
            );

            return $this->error('Mobile biometric verification is required before marking attendance.', 422);
        }

        $authorizedDevice = $this->activeAuthorizedDevice($employee, $data['device_id'] ?? null);

        if (! $authorizedDevice) {
            $session = QrAttendanceSession::where('token', $data['qr_token'])->first();
            $this->writeBiometricLog(
                employee: $employee,
                user: $user,
                session: $session,
                attendance: null,
                request: $request,
                verified: true,
                status: 'failed',
                message: 'Biometric authentication is not registered or device is not authorized.'
            );

            return $this->error('Biometric authentication is not registered or device is not authorized.', 403);
        }

        return DB::transaction(function () use ($authorizedDevice, $data, $employee, $request, $user): JsonResponse {
            $session = QrAttendanceSession::where('token', $data['qr_token'])
                ->lockForUpdate()
                ->first();

            if ($failure = $this->qrFailure($session)) {
                $this->writeBiometricLog(
                    employee: $employee,
                    user: $user,
                    session: $session,
                    attendance: null,
                    request: $request,
                    verified: true,
                    status: 'failed',
                    message: $failure['message']
                );

                return $this->error($failure['message'], $failure['status']);
            }

            $now = now();
            $date = $now->toDateString();
            $attendance = Attendance::where('employee_id', $employee->id)
                ->whereDate('attendance_date', $date)
                ->lockForUpdate()
                ->first();

            [$attendanceType, $failureMessage] = $this->resolveAttendanceType($session, $attendance);

            if ($failureMessage) {
                $this->writeBiometricLog(
                    employee: $employee,
                    user: $user,
                    session: $session,
                    attendance: $attendance,
                    request: $request,
                    verified: true,
                    status: 'failed',
                    message: $failureMessage
                );

                return $this->error($failureMessage, 409);
            }

            if ($attendanceType === 'check_in') {
                $attendance ??= new Attendance([
                    'employee_id' => $employee->id,
                    'attendance_date' => $date,
                ]);

                $attendance->fill([
                    'check_in_time' => $now,
                    'status' => $now->greaterThan(now()->setTime(9, 15)) ? 'late' : 'present',
                    'method' => 'mobile_qr_biometric',
                    'qr_session_id' => $session->id,
                    'biometric_verified' => true,
                    'device_id' => $data['device_id'] ?? null,
                    'device_name' => $data['device_name'] ?? null,
                    'platform' => $data['platform'] ?? null,
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'notes' => 'Marked by mobile QR biometric API.',
                ])->save();

                $message = 'Mobile biometric check-in recorded successfully.';
                $markedTime = $attendance->check_in_time;
                $workingHours = null;
            } else {
                $checkIn = $attendance->check_in_time;
                $minutes = (int) $checkIn->diffInMinutes($now);

                $attendance->update([
                    'check_out_time' => $now,
                    'working_minutes' => $minutes,
                    'status' => $attendance->status === 'late' ? 'late' : ($minutes < 240 ? 'half_day' : 'present'),
                    'method' => 'mobile_qr_biometric',
                    'qr_session_id' => $session->id,
                    'biometric_verified' => true,
                    'device_id' => $data['device_id'] ?? $attendance->device_id,
                    'device_name' => $data['device_name'] ?? $attendance->device_name,
                    'platform' => $data['platform'] ?? $attendance->platform,
                    'latitude' => $data['latitude'] ?? $attendance->latitude,
                    'longitude' => $data['longitude'] ?? $attendance->longitude,
                    'notes' => trim(($attendance->notes ? $attendance->notes."\n" : '').'Checked out by mobile QR biometric API.'),
                ]);

                $attendance->refresh();
                $message = 'Mobile biometric check-out recorded successfully.';
                $markedTime = $attendance->check_out_time;
                $workingHours = $attendance->working_hours;
            }

            $session->update([
                'status' => 'used',
                'used_by' => $employee->id,
                'used_at' => $now,
            ]);

            EmployeeDevice::whereKey($authorizedDevice->id)->update([
                'device_name' => $data['device_name'] ?? $authorizedDevice->device_name,
                'platform' => $data['platform'] ?? $authorizedDevice->platform,
                'last_used_at' => $now,
                'updated_at' => $now,
            ]);

            $this->writeBiometricLog(
                employee: $employee,
                user: $user,
                session: $session,
                attendance: $attendance,
                request: $request,
                verified: true,
                status: 'success',
                message: $message
            );

            $payload = [
                'attendance_type' => $attendanceType,
                'employee_name' => $employee->name,
                'date' => $date,
                'time' => $markedTime->format('H:i:s'),
                'working_hours' => $workingHours,
                'attendance_id' => $attendance->id,
            ];

            return response()->json([
                'success' => true,
                'message' => $message,
                ...$payload,
                'data' => $payload,
            ]);
        });
    }

    public function history(Request $request): JsonResponse
    {
        [$user, $employee, $guardResponse] = $this->mobileEmployee($request);

        if ($guardResponse) {
            return $guardResponse;
        }

        $history = Attendance::where('employee_id', $employee->id)
            ->latest('attendance_date')
            ->latest('id')
            ->limit(60)
            ->get()
            ->map(fn (Attendance $attendance): array => [
                'date' => $attendance->attendance_date?->toDateString(),
                'check_in_time' => $this->timeString($attendance->check_in_time),
                'check_out_time' => $this->timeString($attendance->check_out_time),
                'working_hours' => $attendance->working_hours,
                'status' => $attendance->status,
                'biometric_verified' => (bool) $attendance->biometric_verified,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Attendance history loaded successfully.',
            'data' => $history,
        ]);
    }

    private function mobileEmployee(Request $request): array
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return [null, null, $this->error('Unauthenticated.', 401)];
        }

        $user->load('employee');

        if ($user->role !== 'employee') {
            return [null, null, $this->error('Only employee users can use the mobile attendance API.', 403)];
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

    private function activeAuthorizedDevice(Employee $employee, ?string $deviceId): ?EmployeeDevice
    {
        if (($employee->biometric_status ?: 'not_registered') !== 'registered' || ! $deviceId) {
            return null;
        }

        return EmployeeDevice::where('employee_id', $employee->id)
            ->where('device_id', $deviceId)
            ->where('status', 'active')
            ->where('biometric_enabled', true)
            ->first();
    }

    private function qrFailure(?QrAttendanceSession $session): ?array
    {
        if (! $session) {
            return ['message' => 'Invalid QR token.', 'status' => 404];
        }

        if ($session->status === 'used' || $session->used_at || $session->used_by) {
            return ['message' => 'This QR token has already been used.', 'status' => 409];
        }

        if ($session->status === 'expired' || $session->expires_at->isPast()) {
            if ($session->status === 'active') {
                $session->update(['status' => 'expired']);
            }

            return ['message' => 'This QR token has expired.', 'status' => 410];
        }

        if ($session->status !== 'active') {
            return ['message' => 'This QR token is not active.', 'status' => 409];
        }

        return null;
    }

    private function resolveAttendanceType(QrAttendanceSession $session, ?Attendance $attendance): array
    {
        if ($session->attendance_type === 'check_in') {
            return $attendance?->check_in_time
                ? [null, 'Check-in is already recorded for today.']
                : ['check_in', null];
        }

        if ($session->attendance_type === 'check_out') {
            if (! $attendance?->check_in_time) {
                return [null, 'Check-in is required before check-out.'];
            }

            return $attendance->check_out_time
                ? [null, 'Check-out is already recorded for today.']
                : ['check_out', null];
        }

        if (! $attendance?->check_in_time) {
            return ['check_in', null];
        }

        if (! $attendance->check_out_time) {
            return ['check_out', null];
        }

        return [null, 'Attendance is already completed for today.'];
    }

    private function writeBiometricLog(
        Employee $employee,
        User $user,
        ?QrAttendanceSession $session,
        ?Attendance $attendance,
        Request $request,
        bool $verified,
        string $status,
        string $message,
    ): void {
        BiometricLog::create([
            'employee_id' => $employee->id,
            'user_id' => $user->id,
            'qr_session_id' => $session?->id,
            'attendance_id' => $attendance?->id,
            'biometric_verified' => $verified,
            'device_id' => $request->input('device_id'),
            'device_name' => $request->input('device_name'),
            'platform' => $request->input('platform'),
            'biometric_type' => $employee->biometric_type,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'latitude' => $request->input('latitude'),
            'longitude' => $request->input('longitude'),
            'status' => $status,
            'message' => $message,
        ]);
    }

    private function timeString(?CarbonInterface $value): ?string
    {
        return $value?->format('H:i:s');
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
