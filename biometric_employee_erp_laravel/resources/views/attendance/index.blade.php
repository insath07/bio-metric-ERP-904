@extends('layouts.app')
@section('title', 'Attendance Records')
@section('page_title', 'Attendance Management')
@section('content')
<section class="panel-card">
    <div class="panel-header"><h2>Attendance Records</h2><a class="primary-link" href="{{ route('attendance.mark') }}">+ Mark Attendance</a></div>
    <form method="GET" class="filter-bar">
        @if(auth()->user()->role !== 'employee')
            <select name="employee_id"><option value="">All Employees</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected(request('employee_id') == $employee->id)>{{ $employee->name }}</option>@endforeach</select>
        @endif
        <input type="date" name="from" value="{{ request('from') }}">
        <input type="date" name="to" value="{{ request('to') }}">
        <button class="secondary-btn">Filter</button>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Employee</th><th>Date</th><th>Check In</th><th>Check Out</th><th>Working Hours</th><th>Status</th><th>Device</th></tr></thead>
            <tbody>
            @forelse($attendances as $row)
                <tr>
                    <td>{{ $row->employee->name ?? '-' }}<small>{{ $row->employee->employee_no ?? '' }}</small></td>
                    <td>{{ optional($row->attendance_date)->format('d M Y') }}</td>
                    <td>{{ optional($row->check_in_time)->format('H:i') ?? '-' }}</td>
                    <td>{{ optional($row->check_out_time)->format('H:i') ?? '-' }}</td>
                    <td>{{ $row->working_hours }}</td>
                    <td><span class="status {{ $row->status }}">{{ ucfirst(str_replace('_',' ', $row->status)) }}</span></td>
                    <td>{{ $row->device_name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">No attendance records found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $attendances->links() }}
</section>
@endsection
