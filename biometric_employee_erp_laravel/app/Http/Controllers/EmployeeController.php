<?php

namespace App\Http\Controllers;

use App\Models\BiometricData;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $employees = Employee::with('biometricData')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('employee_no', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%")
                        ->orWhere('position', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('employees.index', compact('employees'));
    }

    public function create()
    {
        return view('employees.create');
    }

    public function store(Request $request)
    {
        $data = $this->validatedEmployee($request);
        $biometric = $this->validatedBiometric($request);
        $account = $request->validate([
            'create_user_account' => ['nullable', 'boolean'],
            'login_password' => [
                'nullable',
                Rule::requiredIf($request->boolean('create_user_account')),
                Password::min(8),
            ],
        ]);

        $employee = DB::transaction(function () use ($account, $biometric, $data, $request): Employee {
            $employee = Employee::create($data);
            $deviceCode = $biometric['device_code'] ?? 'DEVICE-01';
            $templateCode = $this->templateCode(
                employeeId: $employee->id,
                biometricType: $biometric['biometric_type'],
                requestedCode: $biometric['biometric_template'] ?? null,
            );

            $employee->update([
                'biometric_type' => $biometric['biometric_type'],
                'biometric_template_code' => $templateCode,
                'biometric_status' => 'pending',
                'device_code' => $deviceCode,
                'biometric_registered_at' => null,
            ]);

            BiometricData::create([
                'employee_id' => $employee->id,
                'biometric_type' => $biometric['biometric_type'],
                'biometric_template' => $templateCode,
                'device_code' => $deviceCode,
                'registered_at' => null,
            ]);

            if ($request->boolean('create_user_account')) {
                User::create([
                    'name' => $employee->name,
                    'email' => $employee->email,
                    'password' => $account['login_password'],
                    'role' => 'employee',
                    'employee_id' => $employee->id,
                    'status' => 'active',
                ]);
            }

            return $employee;
        });

        return redirect()
            ->route('employees.biometric-enrollment', $employee)
            ->with('success', 'Employee saved. Please complete mobile biometric enrollment.');
    }

    public function show(Employee $employee)
    {
        $employee->load([
            'activeDevice',
            'biometricData',
            'attendances' => fn ($q) => $q->latest('attendance_date')->limit(10),
            'leaveRequests' => fn ($q) => $q->latest()->limit(5),
        ]);

        return view('employees.show', compact('employee'));
    }

    public function edit(Employee $employee)
    {
        $employee->load('biometricData');

        return view('employees.edit', compact('employee'));
    }

    public function update(Request $request, Employee $employee)
    {
        $data = $this->validatedEmployee($request, $employee->id);
        $biometric = $this->validatedBiometric($request, $employee->id);

        DB::transaction(function () use ($biometric, $data, $employee): void {
            $wasRegistered = $employee->biometric_status === 'registered';
            $biometricTypeChanged = $wasRegistered && $employee->biometric_type !== $biometric['biometric_type'];
            $biometricStatus = $biometricTypeChanged ? 'pending' : ($employee->biometric_status ?: 'pending');
            $templateCode = $this->templateCode(
                employeeId: $employee->id,
                biometricType: $biometric['biometric_type'],
                requestedCode: $biometric['biometric_template'] ?? null,
            );
            $deviceCode = $biometric['device_code'] ?? 'DEVICE-01';

            $employee->update($data);
            $employee->update([
                'biometric_type' => $biometric['biometric_type'],
                'biometric_template_code' => $templateCode,
                'biometric_status' => $biometricStatus,
                'device_code' => $deviceCode,
                'biometric_registered_at' => $biometricStatus === 'registered'
                    ? $employee->biometric_registered_at
                    : null,
            ]);

            $employee->biometricData()->updateOrCreate(
                ['employee_id' => $employee->id],
                [
                    'biometric_type' => $biometric['biometric_type'],
                    'biometric_template' => $templateCode,
                    'device_code' => $deviceCode,
                    'registered_at' => $biometricStatus === 'registered'
                        ? $employee->biometric_registered_at
                        : null,
                ]
            );

            $employee->user?->update([
                'name' => $employee->name,
                'email' => $employee->email,
                'status' => $employee->status,
            ]);
        });

        return redirect()->route('employees.index')->with('success', 'Employee updated successfully.');
    }

    public function destroy(Employee $employee)
    {
        DB::transaction(function () use ($employee): void {
            $employee->user?->delete();
            $employee->delete();
        });

        return redirect()->route('employees.index')->with('success', 'Employee deleted successfully.');
    }

    private function validatedEmployee(Request $request, ?int $employeeId = null): array
    {
        $linkedUserId = $employeeId
            ? User::where('employee_id', $employeeId)->value('id')
            : null;
        $emailRules = [
            'nullable',
            Rule::requiredIf($request->boolean('create_user_account') || filled($linkedUserId)),
            'email',
            'max:150',
            Rule::unique('employees', 'email')->ignore($employeeId),
        ];

        if ($request->boolean('create_user_account') || filled($linkedUserId)) {
            $emailRules[] = Rule::unique('users', 'email')->ignore($linkedUserId);
        }

        return $request->validate([
            'employee_no' => ['required', 'string', 'max:50', Rule::unique('employees', 'employee_no')->ignore($employeeId)],
            'name' => ['required', 'string', 'max:150'],
            'department' => ['required', 'string', 'max:100'],
            'position' => ['required', 'string', 'max:100'],
            'email' => $emailRules,
            'phone' => ['nullable', 'string', 'max:40'],
            'contact_details' => ['nullable', 'string', 'max:500'],
            'date_joined' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
    }

    private function validatedBiometric(Request $request, ?int $employeeId = null): array
    {
        return $request->validate([
            'biometric_type' => ['required', Rule::in(['fingerprint', 'face_id'])],
            'biometric_template' => ['nullable', 'string', 'min:4', 'max:100', Rule::unique('biometric_data', 'biometric_template')->ignore($employeeId, 'employee_id')],
            'device_code' => ['nullable', 'string', 'max:100'],
        ]);
    }

    private function templateCode(int $employeeId, string $biometricType, ?string $requestedCode = null): string
    {
        if (filled($requestedCode)) {
            return $requestedCode;
        }

        return $biometricType === 'face_id'
            ? 'EMP-FACE-'.$employeeId
            : 'EMP-FP-'.$employeeId;
    }
}
