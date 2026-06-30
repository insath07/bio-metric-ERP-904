@extends('layouts.app')
@section('title', 'Employees')
@section('page_title', 'Employee Management')

@section('content')
<section class="panel-card">
    <div class="panel-header">
        <h2>Employees</h2>
        <a href="{{ route('employees.create') }}" class="primary-link">+ Add Employee</a>
    </div>
    <form method="GET" class="filter-bar">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search employee, department, position...">
        <button class="secondary-btn">Search</button>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>No</th><th>Name</th><th>Department</th><th>Position</th><th>Biometric</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($employees as $employee)
                <tr>
                    <td>{{ $employee->employee_no }}</td>
                    <td>{{ $employee->name }}<small>{{ $employee->email }}</small></td>
                    <td>{{ $employee->department }}</td>
                    <td>{{ $employee->position }}</td>
                    <td>
                        {{ $employee->biometric_type ?? $employee->biometricData->biometric_type ?? 'Not registered' }}
                        <small>{{ $employee->biometric_template_code ?? $employee->biometricData->biometric_template ?? '' }}</small>
                    </td>
                    <td><span class="status {{ $employee->status }}">{{ ucfirst($employee->status) }}</span></td>
                    <td class="actions">
                        <a href="{{ route('employees.show', $employee) }}">View</a>
                        <a href="{{ route('employees.biometric-enrollment', $employee) }}">QR</a>
                        <a href="{{ route('employees.edit', $employee) }}">Edit</a>
                        <form method="POST" action="{{ route('employees.destroy', $employee) }}" onsubmit="return confirm('Delete this employee?')">
                            @csrf @method('DELETE')
                            <button>Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">No employees found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $employees->links() }}
</section>
@endsection
