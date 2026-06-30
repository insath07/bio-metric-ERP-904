<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $__env->yieldContent('title', 'Biometric Employee ERP'); ?></title>
    <?php if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'))): ?>
        <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    <?php else: ?>
        <link rel="stylesheet" href="<?php echo e(asset('css/app.css')); ?>">
        <script src="<?php echo e(asset('js/app.js')); ?>" defer></script>
    <?php endif; ?>
</head>
<body>
<div class="app-shell">
    <?php if(auth()->guard()->check()): ?>
        <aside class="sidebar">
            <div class="brand-block">
                <div class="brand-icon">BE</div>
                <div>
                    <h2>Bio ERP</h2>
                    <p>Attendance Suite</p>
                </div>
            </div>
            <nav class="side-nav">
                <a href="<?php echo e(route('dashboard')); ?>" class="<?php echo e(request()->routeIs('dashboard') ? 'active' : ''); ?>">Dashboard</a>
                <?php if(in_array(auth()->user()->role, ['admin','hr'], true)): ?>
                    <a href="<?php echo e(route('employees.index')); ?>" class="<?php echo e(request()->routeIs('employees.*') ? 'active' : ''); ?>">Employees</a>
                <?php endif; ?>
                <a href="<?php echo e(route('attendance.mark')); ?>" class="<?php echo e(request()->routeIs('attendance.mark') ? 'active' : ''); ?>">Biometric Mark</a>
                <?php if(in_array(auth()->user()->role, ['admin','hr'], true)): ?>
                    <a href="<?php echo e(route('attendance.qr')); ?>" class="<?php echo e(request()->routeIs('attendance.qr*') ? 'active' : ''); ?>">QR Attendance</a>
                <?php endif; ?>
                <a href="<?php echo e(route('attendance.index')); ?>" class="<?php echo e(request()->routeIs('attendance.index') ? 'active' : ''); ?>">Attendance</a>
                <a href="<?php echo e(route('leaves.index')); ?>" class="<?php echo e(request()->routeIs('leaves.*') ? 'active' : ''); ?>">Leaves</a>
                <a href="<?php echo e(route('reports.index')); ?>" class="<?php echo e(request()->routeIs('reports.*') ? 'active' : ''); ?>">Reports</a>
                <?php if(auth()->user()->role === 'admin'): ?>
                    <a href="<?php echo e(route('users.index')); ?>" class="<?php echo e(request()->routeIs('users.*') ? 'active' : ''); ?>">Users & Roles</a>
                <?php endif; ?>
            </nav>
            <div class="sidebar-footer">
                <span class="role-badge"><?php echo e(strtoupper(auth()->user()->role)); ?></span>
                <form method="POST" action="<?php echo e(route('logout')); ?>">
                    <?php echo csrf_field(); ?>
                    <button class="logout-btn">Logout</button>
                </form>
            </div>
        </aside>
    <?php endif; ?>

    <main class="main-panel <?php echo e(auth()->check() ? '' : 'full'); ?>">
        <?php if(auth()->guard()->check()): ?>
            <header class="topbar">
                <div>
                    <h1><?php echo $__env->yieldContent('page_title', 'Dashboard'); ?></h1>
                    <p>Welcome, <?php echo e(auth()->user()->name); ?> · <?php echo e(now()->format('d M Y, h:i A')); ?></p>
                </div>
                <div class="topbar-card">Sri Lanka Timezone</div>
            </header>
        <?php endif; ?>

        <?php if(session('success')): ?>
            <div class="alert success"><?php echo e(session('success')); ?></div>
        <?php endif; ?>
        <?php if(session('error')): ?>
            <div class="alert danger"><?php echo e(session('error')); ?></div>
        <?php endif; ?>
        <?php if($errors->any()): ?>
            <div class="alert danger">
                <strong>Please fix these errors:</strong>
                <ul>
                    <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php echo $__env->yieldContent('content'); ?>
    </main>
</div>
</body>
</html>
<?php /**PATH D:\biometric_employee_erp-904\biometric_employee_erp_laravel\resources\views/layouts/app.blade.php ENDPATH**/ ?>