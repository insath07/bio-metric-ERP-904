@extends('layouts.app')
@section('title', 'Users & Roles')
@section('page_title', 'System Administration')
@section('content')
<div class="content-grid two">
    <section class="panel-card">
        <h2>Create User Account</h2>
        <form method="POST" action="{{ route('users.store') }}" class="form-grid single">
            @csrf
            <label>Name<input type="text" name="name" required></label>
            <label>Email<input type="email" name="email" required></label>
            <label>Password<input type="password" name="password" minlength="8" required></label>
            <label>Confirm Password<input type="password" name="password_confirmation" minlength="8" required></label>
            <label>Role<select name="role" required><option value="employee">Employee</option><option value="hr">HR Manager</option><option value="admin">Admin</option></select></label>
            <label>Link Employee<select name="employee_id" required><option value="">Select Employee</option>@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->employee_no }} - {{ $employee->name }}</option>@endforeach</select></label>
            <label>Status<select name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></label>
            <button class="primary-btn">Create User</button>
        </form>
    </section>
    <section class="panel-card">
        <h2>User Accounts</h2>
        <div class="table-wrap compact">
            <table><thead><tr><th>User</th><th>Role</th><th>Status</th><th>Delete</th></tr></thead><tbody>
                @foreach($users as $user)
                    <tr><td>{{ $user->name }}<small>{{ $user->email }}</small></td><td>{{ strtoupper($user->role) }}</td><td><span class="status {{ $user->status }}">{{ $user->status }}</span></td><td><form method="POST" action="{{ route('users.destroy',$user) }}" onsubmit="return confirm('Delete user?')">@csrf @method('DELETE')<button class="mini reject">Delete</button></form></td></tr>
                @endforeach
            </tbody></table>
        </div>
        {{ $users->links() }}
    </section>
</div>
@endsection
