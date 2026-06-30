@extends('layouts.app')

@section('title', 'Login - Biometric Employee ERP')

@section('content')
<div class="login-page">
    <div class="login-card">
        <div class="login-logo">BE</div>
        <h1>Biometric Employee Attendance ERP</h1>
        <p>Secure role-based login for Admin, HR Manager, and Employee.</p>

        <form method="POST" action="{{ route('login.submit') }}" class="form-grid single">
            @csrf
            <label>Email Address
                <input type="email" name="email" value="{{ old('email', 'admin@erp.test') }}" required autofocus>
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <button class="primary-btn full-width">Login</button>
        </form>

        <div class="demo-accounts">
            <strong>Demo Logins</strong>
            <span>Admin: admin@erp.test / admin123</span>
            <span>HR: hr@erp.test / hr123456</span>
            <span>Employee: employee@erp.test / emp123456</span>
        </div>
    </div>
</div>
@endsection
