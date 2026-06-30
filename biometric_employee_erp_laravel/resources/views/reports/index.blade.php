@extends('layouts.app')
@section('title', 'Reports')
@section('page_title', 'Reports & Analytics')
@section('content')
<div class="stats-grid">
    <div class="stat-card"><span>Records</span><strong>{{ $summary['records'] }}</strong><small>Filtered attendance rows</small></div>
    <div class="stat-card"><span>Total Hours</span><strong>{{ $summary['total_hours'] }}</strong><small>Calculated working hours</small></div>
    <div class="stat-card"><span>Late</span><strong>{{ $summary['late_count'] }}</strong><small>Late arrival count</small></div>
    <div class="stat-card"><span>Half Day</span><strong>{{ $summary['half_day_count'] }}</strong><small>Low working hour count</small></div>
    <div class="stat-card"><span>Approved Leaves</span><strong>{{ $summary['leave_count'] }}</strong><small>Approved leave requests</small></div>
</div>

<section class="panel-card">
    <div class="panel-header"><h2>Attendance Report</h2><div class="report-actions"><a href="{{ route('reports.exportCsv', request()->query()) }}" class="primary-link">Export CSV</a><button onclick="window.print()" class="secondary-btn">Print / Save PDF</button></div></div>
    <form method="GET" class="filter-bar">
        @if(auth()->user()->role !== 'employee')
            <select name="employee_id"><option value="">All Employees</option>@foreach($employees as $employee)<option value="{{ $employee->id }}" @selected(request('employee_id') == $employee->id)>{{ $employee->name }}</option>@endforeach</select>
        @endif
        <select name="status"><option value="">All Status</option>@foreach(['present','late','half_day','absent'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_',' ', $s)) }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ request('from') }}">
        <input type="date" name="to" value="{{ request('to') }}">
        <button class="secondary-btn">Generate</button>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Employee No</th><th>Name</th><th>Date</th><th>In</th><th>Out</th><th>Hours</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($attendances as $row)
                <tr><td>{{ $row->employee->employee_no ?? '' }}</td><td>{{ $row->employee->name ?? '' }}</td><td>{{ $row->attendance_date->format('Y-m-d') }}</td><td>{{ optional($row->check_in_time)->format('H:i') }}</td><td>{{ optional($row->check_out_time)->format('H:i') }}</td><td>{{ $row->working_hours }}</td><td><span class="status {{ $row->status }}">{{ ucfirst(str_replace('_',' ', $row->status)) }}</span></td></tr>
            @empty <tr><td colspan="7" class="empty">No report data found.</td></tr> @endforelse
            </tbody>
        </table>
    </div>
    {{ $attendances->links() }}
</section>
@endsection
