<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LeaveController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->user()->role;
        $employeeId = $request->user()->employee_id;

        $leaves = LeaveRequest::with(['employee', 'reviewer'])
            ->when($role === 'employee', fn ($q) => $q->where('employee_id', $employeeId))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('leaves.index', compact('leaves'));
    }

    public function create(Request $request)
    {
        $employees = $request->user()->role === 'employee'
            ? Employee::whereKey($request->user()->employee_id)->get()
            : Employee::where('status', 'active')->orderBy('name')->get();

        return view('leaves.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $role = $request->user()->role;
        $rules = [
            'leave_type' => ['required', Rule::in(['Annual', 'Medical', 'Casual', 'Emergency', 'Other'])],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];

        if ($role !== 'employee') {
            $rules['employee_id'] = [
                'required',
                Rule::exists('employees', 'id')->where('status', 'active'),
            ];
        }

        $data = $request->validate($rules);
        $data['employee_id'] = $role === 'employee' ? $request->user()->employee_id : $data['employee_id'];

        if (! $data['employee_id']) {
            throw ValidationException::withMessages([
                'employee_id' => 'Your account is not linked to an employee profile. Contact the administrator.',
            ]);
        }

        $overlaps = LeaveRequest::where('employee_id', $data['employee_id'])
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $data['end_date'])
            ->whereDate('end_date', '>=', $data['start_date'])
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages([
                'start_date' => 'A pending or approved leave request already overlaps these dates.',
            ]);
        }

        $data['status'] = 'pending';

        LeaveRequest::create($data);

        return redirect()->route('leaves.index')->with('success', 'Leave request submitted successfully.');
    }

    public function review(Request $request, LeaveRequest $leave)
    {
        if ($leave->status !== 'pending') {
            return back()->with('error', 'Only pending leave requests can be reviewed.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $leave->update([
            'status' => $data['status'],
            'review_note' => $data['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => Carbon::now(),
        ]);

        return redirect()->route('leaves.index')->with('success', 'Leave request '.$data['status'].'.');
    }
}
