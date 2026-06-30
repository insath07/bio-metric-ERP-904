<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->user()->role;
        $employeeId = $request->user()->employee_id;

        $query = Attendance::with('employee')
            ->when($role === 'employee', fn ($q) => $q->where('employee_id', $employeeId))
            ->when($request->employee_id && $role !== 'employee', fn ($q) => $q->where('employee_id', $request->employee_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->from, fn ($q) => $q->whereDate('attendance_date', '>=', $request->from))
            ->when($request->to, fn ($q) => $q->whereDate('attendance_date', '<=', $request->to));

        $attendances = (clone $query)->latest('attendance_date')->paginate(20)->withQueryString();
        $summary = [
            'records' => (clone $query)->count(),
            'total_hours' => round((clone $query)->sum('working_minutes') / 60, 2),
            'late_count' => (clone $query)->where('status', 'late')->count(),
            'half_day_count' => (clone $query)->where('status', 'half_day')->count(),
            'leave_count' => LeaveRequest::when($role === 'employee', fn ($q) => $q->where('employee_id', $employeeId))->where('status', 'approved')->count(),
        ];

        $employees = $role === 'employee'
            ? Employee::where('id', $employeeId)->get()
            : Employee::where('status', 'active')->orderBy('name')->get();

        return view('reports.index', compact('attendances', 'summary', 'employees'));
    }

    public function exportCsv(Request $request)
    {
        $role = $request->user()->role;
        $employeeId = $request->user()->employee_id;

        $records = Attendance::with('employee')
            ->when($role === 'employee', fn ($q) => $q->where('employee_id', $employeeId))
            ->when($request->employee_id && $role !== 'employee', fn ($q) => $q->where('employee_id', $request->employee_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->from, fn ($q) => $q->whereDate('attendance_date', '>=', $request->from))
            ->when($request->to, fn ($q) => $q->whereDate('attendance_date', '<=', $request->to))
            ->orderBy('attendance_date')
            ->get();

        $filename = 'attendance_report_'.now()->format('Ymd_His').'.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($records) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Employee No', 'Employee Name', 'Date', 'Check In', 'Check Out', 'Working Hours', 'Status', 'Method', 'Device']);

            foreach ($records as $record) {
                fputcsv($file, [
                    $record->employee->employee_no ?? '',
                    $record->employee->name ?? '',
                    optional($record->attendance_date)->format('Y-m-d'),
                    optional($record->check_in_time)->format('H:i'),
                    optional($record->check_out_time)->format('H:i'),
                    $record->working_hours,
                    ucfirst(str_replace('_', ' ', $record->status)),
                    $record->method,
                    $record->device_name,
                ]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }
}
