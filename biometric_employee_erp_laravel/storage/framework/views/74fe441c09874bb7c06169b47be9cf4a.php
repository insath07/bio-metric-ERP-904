<?php $__env->startSection('title', 'Login - Biometric Employee ERP'); ?>

<?php $__env->startSection('content'); ?>
<div class="login-page">
    <div class="login-card">
        <div class="login-logo">BE</div>
        <h1>Biometric Employee Attendance ERP</h1>
        <p>Secure role-based login for Admin, HR Manager, and Employee.</p>

        <form method="POST" action="<?php echo e(route('login.submit')); ?>" class="form-grid single">
            <?php echo csrf_field(); ?>
            <label>Email Address
                <input type="email" name="email" value="<?php echo e(old('email', 'admin@erp.test')); ?>" required autofocus>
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
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\biometric_employee_erp-904\biometric_employee_erp_laravel\resources\views/auth/login.blade.php ENDPATH**/ ?>