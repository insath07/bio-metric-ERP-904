@extends('layouts.app')
@section('title', 'Employee Details')
@section('page_title', 'Employee Details')
@section('content')
<div class="content-grid two">
    <section class="panel-card profile-card">
        <div class="avatar">{{ substr($employee->name,0,1) }}</div>
        <h2>{{ $employee->name }}</h2>
        <p>{{ $employee->employee_no }} / {{ $employee->department }}</p>
        <div class="info-list">
            <div><span>Position</span><strong>{{ $employee->position }}</strong></div>
            <div><span>Email</span><strong>{{ $employee->email ?? '-' }}</strong></div>
            <div><span>Phone</span><strong>{{ $employee->phone ?? '-' }}</strong></div>
            <div><span>Biometric</span><strong>{{ $employee->biometric_type ?? $employee->biometricData->biometric_type ?? '-' }}</strong></div>
            <div><span>Status</span><strong><span class="status {{ $employee->biometric_status ?? 'not_registered' }}">{{ str_replace('_', ' ', $employee->biometric_status ?? 'not registered') }}</span></strong></div>
            <div><span>Template</span><strong>{{ $employee->biometric_template_code ?? $employee->biometricData->biometric_template ?? '-' }}</strong></div>
            <div><span>Device</span><strong>{{ $employee->activeDevice->device_name ?? $employee->device_code ?? '-' }}</strong></div>
        </div>
        <div class="form-actions">
            <a class="primary-btn" href="{{ route('employees.biometric-enrollment', $employee) }}">Open Enrollment QR</a>
            <form method="POST" action="{{ route('employees.biometric-reset', $employee) }}" onsubmit="return confirm('Reset biometric registration for this employee?')">
                @csrf
                <button class="secondary-btn">Reset Biometric</button>
            </form>
        </div>
    </section>
    <section class="panel-card">
        <h2>Latest Attendance</h2>
        <div class="table-wrap">
            <table><thead><tr><th>Date</th><th>In</th><th>Out</th><th>Hours</th><th>Status</th></tr></thead><tbody>
            @forelse($employee->attendances as $row)
                <tr><td>{{ $row->attendance_date->format('d M Y') }}</td><td>{{ optional($row->check_in_time)->format('H:i') }}</td><td>{{ optional($row->check_out_time)->format('H:i') }}</td><td>{{ $row->working_hours }}</td><td><span class="status {{ $row->status }}">{{ $row->status }}</span></td></tr>
            @empty <tr><td colspan="5" class="empty">No attendance yet.</td></tr> @endforelse
            </tbody></table>
        </div>
    </section>
</div>
@endsection
