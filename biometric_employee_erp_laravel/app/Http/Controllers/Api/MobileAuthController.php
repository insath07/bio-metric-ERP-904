<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class MobileAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first(), 422, [
                'errors' => $validator->errors(),
            ]);
        }

        $data = $validator->validated();
        $user = User::with(['employee.activeDevice'])->where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return $this->error('Invalid email or password.', 401);
        }

        if ($response = $this->rejectIfNotMobileEmployee($user)) {
            return $response;
        }

        $token = $user->createToken('mobile-attendance-'.$user->id, ['mobile-attendance'])->plainTextToken;
        $payload = [
            'token' => $token,
            'user' => $this->userPayload($user),
            'employee' => $this->employeePayload($user),
            'biometric_status' => $user->employee->biometric_status ?: 'not_registered',
            'device' => $this->devicePayload($user),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'user' => $payload['user'],
            'employee' => $payload['employee'],
            'biometric_status' => $payload['biometric_status'],
            'data' => $payload,
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $this->error('Unauthenticated.', 401);
        }

        $user->load(['employee.activeDevice']);

        if ($response = $this->rejectIfNotMobileEmployee($user)) {
            return $response;
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile loaded successfully.',
            'data' => [
                'user' => $this->userPayload($user),
                'employee' => $this->employeePayload($user),
                'biometric_status' => $user->employee->biometric_status ?: 'not_registered',
                'device' => $this->devicePayload($user),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Mobile logout successful.',
            'data' => [],
        ]);
    }

    private function rejectIfNotMobileEmployee(User $user): ?JsonResponse
    {
        if ($user->role !== 'employee') {
            return $this->error('Only employee users can use the mobile attendance API.', 403);
        }

        if ($user->status !== 'active') {
            return $this->error('Your account is inactive. Contact the administrator.', 403);
        }

        if (! $user->employee_id || ! $user->employee) {
            return $this->error('Your account is not linked to an employee profile.', 403);
        }

        if ($user->employee->status !== 'active') {
            return $this->error('Your employee profile is inactive. Contact HR.', 403);
        }

        return null;
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'employee_id' => $user->employee_id,
        ];
    }

    private function employeePayload(User $user): array
    {
        $employee = $user->employee;

        return [
            'id' => $employee->id,
            'employee_no' => $employee->employee_no,
            'name' => $employee->name,
            'department' => $employee->department,
            'position' => $employee->position,
            'email' => $employee->email,
            'phone' => $employee->phone,
            'status' => $employee->status,
            'biometric_status' => $employee->biometric_status ?: 'not_registered',
            'biometric_type' => $employee->biometric_type,
            'biometric_template_code' => $employee->biometric_template_code,
            'device_code' => $employee->device_code,
        ];
    }

    private function devicePayload(User $user): ?array
    {
        $device = $user->employee?->activeDevice;

        if (! $device) {
            return null;
        }

        return [
            'device_id' => $device->device_id,
            'device_name' => $device->device_name,
            'platform' => $device->platform,
            'status' => $device->status,
            'biometric_enabled' => (bool) $device->biometric_enabled,
            'registered_at' => $device->registered_at?->toIso8601String(),
            'last_used_at' => $device->last_used_at?->toIso8601String(),
        ];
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
