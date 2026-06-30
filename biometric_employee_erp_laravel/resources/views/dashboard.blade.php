@extends('layouts.app')
@section('title', 'Dashboard')
@section('page_title', 'ERP Dashboard')

@section('content')
<div class="stats-grid">
    <div class="stat-card"><span>Total Employees</span><strong>{{ $stats['employees'] }}</strong><small>Active workforce records</small></div>
    @if($stats['users'] !== null)
        <div class="stat-card"><span>User Accounts</span><strong>{{ $stats['users'] }}</strong><small>Role-based system access</small></div>
    @endif
    <div class="stat-card"><span>Today Present</span><strong>{{ $stats['today_present'] }}</strong><small>Biometric check-ins today</small></div>
    <div class="stat-card"><span>Pending Leaves</span><strong>{{ $stats['pending_leaves'] }}</strong><small>Waiting for HR decision</small></div>
    <div class="stat-card"><span>Monthly Hours</span><strong>{{ $stats['monthly_hours'] }}</strong><small>Total calculated work hours</small></div>
</div>

<div class="content-grid two">
    <section class="panel-card">
        <div class="panel-header"><h2>Recent Attendance</h2><a href="{{ route('attendance.index') }}">View all</a></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Employee</th><th>Date</th><th>In</th><th>Out</th><th>Status</th></tr></thead>
                <tbody>
                @forelse($recentAttendances as $row)
                    <tr>
                        <td>{{ $row->employee->name ?? '-' }}</td>
                        <td>{{ optional($row->attendance_date)->format('d M Y') }}</td>
                        <td>{{ optional($row->check_in_time)->format('H:i') ?? '-' }}</td>
                        <td>{{ optional($row->check_out_time)->format('H:i') ?? '-' }}</td>
                        <td><span class="status {{ $row->status }}">{{ ucfirst(str_replace('_',' ', $row->status)) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">No attendance records found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel-card">
        <div class="panel-header"><h2>Department Summary</h2></div>
        <div class="department-list">
            @forelse($departmentSummary as $dept)
                <div><span>{{ $dept->department }}</span><strong>{{ $dept->total }}</strong></div>
            @empty
                <p class="empty">No departments available.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
