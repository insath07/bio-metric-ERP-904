<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\BiometricData;
use App\Models\Employee;
use App\Models\EmployeeDevice;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmployee = Employee::updateOrCreate(['employee_no' => 'EMP-0001'], [
            'name' => 'System Admin',
            'department' => 'Administration',
            'position' => 'ERP Administrator',
            'email' => 'admin@erp.test',
            'phone' => '0770000001',
            'contact_details' => 'Main office',
            'date_joined' => now()->subYears(2),
        ]);

        $hrEmployee = Employee::updateOrCreate(['employee_no' => 'EMP-0002'], [
            'name' => 'HR Manager',
            'department' => 'Human Resources',
            'position' => 'HR Manager',
            'email' => 'hr@erp.test',
            'phone' => '0770000002',
            'contact_details' => 'HR office',
            'date_joined' => now()->subYear(),
        ]);

        $normalEmployee = Employee::updateOrCreate(['employee_no' => 'EMP-0003'], [
            'name' => 'Demo Employee',
            'department' => 'Operations',
            'position' => 'Executive',
            'email' => 'employee@erp.test',
            'phone' => '0770000003',
            'contact_details' => 'Operations unit',
            'date_joined' => now()->subMonths(8),
        ]);

        foreach ([
            [$adminEmployee, 'fingerprint', 'ADMIN-FP-1001', 'registered', now()],
            [$hrEmployee, 'face_id', 'HR-FACE-1002', 'registered', now()],
            [$normalEmployee, 'fingerprint', 'EMP-FP-1003', 'not_registered', null],
        ] as [$employee, $type, $template, $status, $registeredAt]) {
            BiometricData::updateOrCreate(['employee_id' => $employee->id], [
                'biometric_type' => $type,
                'biometric_template' => $template,
                'device_code' => 'DEVICE-01',
                'registered_at' => $registeredAt,
            ]);

            $employee->update([
                'biometric_type' => $type,
                'biometric_template_code' => $status === 'registered' ? $template : null,
                'biometric_status' => $status,
                'device_code' => 'DEVICE-01',
                'biometric_registered_at' => $registeredAt,
            ]);
        }

        $adminUser = User::updateOrCreate(['email' => 'admin@erp.test'], [
            'name' => 'System Admin',
            'password' => 'admin123',
            'role' => 'admin',
            'employee_id' => $adminEmployee->id,
            'status' => 'active',
        ]);

        $hrUser = User::updateOrCreate(['email' => 'hr@erp.test'], [
            'name' => 'HR Manager',
            'password' => 'hr123456',
            'role' => 'hr',
            'employee_id' => $hrEmployee->id,
            'status' => 'active',
        ]);

        $employeeUser = User::updateOrCreate(['email' => 'employee@erp.test'], [
            'name' => 'Demo Employee',
            'password' => 'emp123456',
            'role' => 'employee',
            'employee_id' => $normalEmployee->id,
            'status' => 'active',
        ]);

        EmployeeDevice::where('employee_id', $normalEmployee->id)
            ->update([
                'biometric_enabled' => false,
                'status' => 'removed',
                'updated_at' => now(),
            ]);

        $attendanceDate = Carbon::today()->subDay();
        $attendance = Attendance::where('employee_id', $normalEmployee->id)
            ->whereDate('attendance_date', $attendanceDate)
            ->first() ?? new Attendance([
                'employee_id' => $normalEmployee->id,
                'attendance_date' => $attendanceDate,
            ]);

        $attendance->fill([
            'check_in_time' => Carbon::today()->subDay()->setTime(8, 55),
            'check_out_time' => Carbon::today()->subDay()->setTime(17, 10),
            'working_minutes' => 495,
            'status' => 'present',
            'method' => 'fingerprint',
            'device_name' => 'DEVICE-01',
        ])->save();

        LeaveRequest::updateOrCreate([
            'employee_id' => $normalEmployee->id,
            'reason' => 'Demo medical appointment',
        ], [
            'leave_type' => 'Medical',
            'start_date' => now()->addDays(4),
            'end_date' => now()->addDays(5),
            'reason' => 'Demo medical appointment',
            'status' => 'pending',
        ]);
    }
}
