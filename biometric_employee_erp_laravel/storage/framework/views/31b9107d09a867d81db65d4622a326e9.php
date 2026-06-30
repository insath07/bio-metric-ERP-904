<?php $__env->startSection('title', 'Dashboard'); ?>
<?php $__env->startSection('page_title', 'ERP Dashboard'); ?>

<?php $__env->startSection('content'); ?>
<div class="stats-grid">
    <div class="stat-card"><span>Total Employees</span><strong><?php echo e($stats['employees']); ?></strong><small>Active workforce records</small></div>
    <?php if($stats['users'] !== null): ?>
        <div class="stat-card"><span>User Accounts</span><strong><?php echo e($stats['users']); ?></strong><small>Role-based system access</small></div>
    <?php endif; ?>
    <div class="stat-card"><span>Today Present</span><strong><?php echo e($stats['today_present']); ?></strong><small>Biometric check-ins today</small></div>
    <div class="stat-card"><span>Pending Leaves</span><strong><?php echo e($stats['pending_leaves']); ?></strong><small>Waiting for HR decision</small></div>
    <div class="stat-card"><span>Monthly Hours</span><strong><?php echo e($stats['monthly_hours']); ?></strong><small>Total calculated work hours</small></div>
</div>

<div class="content-grid two">
    <section class="panel-card">
        <div class="panel-header"><h2>Recent Attendance</h2><a href="<?php echo e(route('attendance.index')); ?>">View all</a></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Employee</th><th>Date</th><th>In</th><th>Out</th><th>Status</th></tr></thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $recentAttendances; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($row->employee->name ?? '-'); ?></td>
                        <td><?php echo e(optional($row->attendance_date)->format('d M Y')); ?></td>
                        <td><?php echo e(optional($row->check_in_time)->format('H:i') ?? '-'); ?></td>
                        <td><?php echo e(optional($row->check_out_time)->format('H:i') ?? '-'); ?></td>
                        <td><span class="status <?php echo e($row->status); ?>"><?php echo e(ucfirst(str_replace('_',' ', $row->status))); ?></span></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="5" class="empty">No attendance records found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel-card">
        <div class="panel-header"><h2>Department Summary</h2></div>
        <div class="department-list">
            <?php $__empty_1 = true; $__currentLoopData = $departmentSummary; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dept): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div><span><?php echo e($dept->department); ?></span><strong><?php echo e($dept->total); ?></strong></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="empty">No departments available.</p>
            <?php endif; ?>
        </div>
    </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\biometric_employee_erp-904\biometric_employee_erp_laravel\resources\views/dashboard.blade.php ENDPATH**/ ?>