<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->user()->role;
        $employeeId = $request->user()->employee_id;
        $today = Carbon::today();

        $attendanceBase = Attendance::query();
        $leaveBase = LeaveRequest::query();

        if ($role === 'employee') {
            $attendanceBase->where('employee_id', $employeeId);
            $leaveBase->where('employee_id', $employeeId);
        }

        $stats = [
            'employees' => $role === 'employee' ? (int) filled($employeeId) : Employee::count(),
            'users' => $role === 'admin' ? User::whereNotNull('employee_id')->count() : null,
            'today_present' => (clone $attendanceBase)->whereDate('attendance_date', $today)->whereNotNull('check_in_time')->count(),
            'pending_leaves' => (clone $leaveBase)->where('status', 'pending')->count(),
            'monthly_hours' => round((clone $attendanceBase)
                ->whereMonth('attendance_date', now()->month)
                ->whereYear('attendance_date', now()->year)
                ->sum('working_minutes') / 60, 2),
        ];

        $recentAttendances = Attendance::with('employee')
            ->when($role === 'employee', fn ($q) => $q->where('employee_id', $employeeId))
            ->latest('attendance_date')
            ->latest('id')
            ->limit(7)
            ->get();

        $departmentSummary = Employee::select('department', DB::raw('count(*) as total'))
            ->when($role === 'employee', fn ($query) => $query->whereKey($employeeId))
            ->groupBy('department')
            ->orderBy('department')
            ->get();

        return view('dashboard', compact('stats', 'recentAttendances', 'departmentSummary'));
    }
}
