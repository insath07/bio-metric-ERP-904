<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\BiometricData;
use App\Models\Employee;
use App\Models\QrAttendanceSession;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->user()->role;
        $employeeId = $request->user()->employee_id;

        $attendances = Attendance::with('employee')
            ->when($role === 'employee', fn ($q) => $q->where('employee_id', $employeeId))
            ->when($request->employee_id && $role !== 'employee', fn ($q) => $q->where('employee_id', $request->employee_id))
            ->when($request->from, fn ($q) => $q->whereDate('attendance_date', '>=', $request->from))
            ->when($request->to, fn ($q) => $q->whereDate('attendance_date', '<=', $request->to))
            ->latest('attendance_date')
            ->paginate(15)
            ->withQueryString();

        $employees = $role === 'employee'
            ? Employee::where('id', $employeeId)->get()
            : Employee::where('status', 'active')->orderBy('name')->get();

        return view('attendance.index', compact('attendances', 'employees'));
    }

    public function mark(Request $request)
    {
        QrAttendanceSession::where('status', 'active')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);

        $type = $request->query('type', 'auto');

        if (! in_array($type, ['check_in', 'check_out', 'auto'], true)) {
            $type = 'auto';
        }

        $session = QrAttendanceSession::create([
            'token' => $this->uniqueQrToken(),
            'attendance_type' => $type,
            'expires_at' => now()->addSeconds(60),
            'status' => 'active',
            'created_by' => $request->user()->id,
        ]);

        return view('attendance.mark', compact('session', 'type'));
    }

    public function record(Request $request)
    {
        $role = $request->user()->role;

        $rules = [
            'action' => ['required', Rule::in(['check_in', 'check_out'])],
            'attendance_date' => ['required', 'date', 'before_or_equal:today'],
            'attendance_time' => ['required', 'date_format:H:i'],
            'biometric_template' => ['required', 'string', 'min:4', 'max:100'],
            'device_name' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];

        if ($role !== 'employee') {
            $rules['employee_id'] = [
                'required',
                Rule::exists('employees', 'id')->where('status', 'active'),
            ];
        }

        $data = $request->validate($rules);
        $employeeId = $role === 'employee' ? $request->user()->employee_id : (int) $data['employee_id'];

        if (! $employeeId) {
            throw ValidationException::withMessages([
                'employee_id' => 'Your account is not linked to an employee profile. Contact the administrator.',
            ]);
        }

        $employee = Employee::with('activeDevice')->find($employeeId);

        if (! $employee
            || $employee->biometric_status !== 'registered'
            || ! $employee->biometric_registered_at
            || ! $employee->activeDevice) {
            throw ValidationException::withMessages([
                'biometric_template' => 'Biometric authentication is not registered or device is not authorized.',
            ]);
        }

        $biometric = BiometricData::where('employee_id', $employeeId)
            ->where('biometric_template', $data['biometric_template'])
            ->whereNotNull('registered_at')
            ->first();

        if (! $biometric) {
            throw ValidationException::withMessages([
                'biometric_template' => 'Biometric verification failed. Use the registered fingerprint or face ID template.',
            ]);
        }

        $date = Carbon::parse($data['attendance_date'])->toDateString();
        $time = Carbon::parse($date.' '.$data['attendance_time']);

        if ($time->isFuture()) {
            throw ValidationException::withMessages([
                'attendance_time' => 'Attendance cannot be recorded for a future date or time.',
            ]);
        }

        return DB::transaction(function () use ($biometric, $data, $date, $employeeId, $time) {
            $attendance = Attendance::where('employee_id', $employeeId)
                ->whereDate('attendance_date', $date)
                ->lockForUpdate()
                ->first();

            if ($data['action'] === 'check_in') {
                if ($attendance?->check_in_time) {
                    throw ValidationException::withMessages([
                        'action' => 'Check-in is already recorded for this date.',
                    ]);
                }

                $attendance ??= new Attendance([
                    'employee_id' => $employeeId,
                    'attendance_date' => $date,
                ]);

                $attendance->fill([
                    'check_in_time' => $time,
                    'status' => $time->greaterThan(Carbon::parse($date.' 09:15')) ? 'late' : 'present',
                    'method' => $biometric->biometric_type,
                    'device_name' => $data['device_name'] ?? 'Demo Device',
                    'notes' => $data['notes'] ?? null,
                ])->save();

                return redirect()->route('attendance.index')->with('success', 'Biometric check-in recorded successfully.');
            }

            if (! $attendance?->check_in_time) {
                throw ValidationException::withMessages([
                    'action' => 'Check-in is required before check-out.',
                ]);
            }

            if ($attendance->check_out_time) {
                throw ValidationException::withMessages([
                    'action' => 'Check-out is already recorded for this date.',
                ]);
            }

            $checkIn = Carbon::parse($attendance->check_in_time);

            if ($time->lessThanOrEqualTo($checkIn)) {
                throw ValidationException::withMessages([
                    'attendance_time' => 'Check-out time must be later than the recorded check-in time.',
                ]);
            }

            $minutes = $checkIn->diffInMinutes($time);
            $status = $attendance->status === 'late' ? 'late' : ($minutes < 240 ? 'half_day' : 'present');

            $attendance->update([
                'check_out_time' => $time,
                'working_minutes' => $minutes,
                'status' => $status,
                'device_name' => $data['device_name'] ?? $attendance->device_name,
                'notes' => trim(($attendance->notes ? $attendance->notes."\n" : '').($data['notes'] ?? '')) ?: null,
            ]);

            return redirect()->route('attendance.index')->with('success', 'Biometric check-out recorded and working hours calculated.');
        });
    }

    private function uniqueQrToken(): string
    {
        do {
            $token = Str::random(64);
        } while (QrAttendanceSession::where('token', $token)->exists());

        return $token;
    }
}
