<?php $__env->startSection('title', 'Reports'); ?>
<?php $__env->startSection('page_title', 'Reports & Analytics'); ?>
<?php $__env->startSection('content'); ?>
<div class="stats-grid">
    <div class="stat-card"><span>Records</span><strong><?php echo e($summary['records']); ?></strong><small>Filtered attendance rows</small></div>
    <div class="stat-card"><span>Total Hours</span><strong><?php echo e($summary['total_hours']); ?></strong><small>Calculated working hours</small></div>
    <div class="stat-card"><span>Late</span><strong><?php echo e($summary['late_count']); ?></strong><small>Late arrival count</small></div>
    <div class="stat-card"><span>Half Day</span><strong><?php echo e($summary['half_day_count']); ?></strong><small>Low working hour count</small></div>
    <div class="stat-card"><span>Approved Leaves</span><strong><?php echo e($summary['leave_count']); ?></strong><small>Approved leave requests</small></div>
</div>

<section class="panel-card">
    <div class="panel-header"><h2>Attendance Report</h2><div class="report-actions"><a href="<?php echo e(route('reports.exportCsv', request()->query())); ?>" class="primary-link">Export CSV</a><button onclick="window.print()" class="secondary-btn">Print / Save PDF</button></div></div>
    <form method="GET" class="filter-bar">
        <?php if(auth()->user()->role !== 'employee'): ?>
            <select name="employee_id"><option value="">All Employees</option><?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($employee->id); ?>" <?php if(request('employee_id') == $employee->id): echo 'selected'; endif; ?>><?php echo e($employee->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
        <?php endif; ?>
        <select name="status"><option value="">All Status</option><?php $__currentLoopData = ['present','late','half_day','absent']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s); ?>" <?php if(request('status') === $s): echo 'selected'; endif; ?>><?php echo e(ucfirst(str_replace('_',' ', $s))); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
        <input type="date" name="from" value="<?php echo e(request('from')); ?>">
        <input type="date" name="to" value="<?php echo e(request('to')); ?>">
        <button class="secondary-btn">Generate</button>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Employee No</th><th>Name</th><th>Date</th><th>In</th><th>Out</th><th>Hours</th><th>Status</th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $attendances; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr><td><?php echo e($row->employee->employee_no ?? ''); ?></td><td><?php echo e($row->employee->name ?? ''); ?></td><td><?php echo e($row->attendance_date->format('Y-m-d')); ?></td><td><?php echo e(optional($row->check_in_time)->format('H:i')); ?></td><td><?php echo e(optional($row->check_out_time)->format('H:i')); ?></td><td><?php echo e($row->working_hours); ?></td><td><span class="status <?php echo e($row->status); ?>"><?php echo e(ucfirst(str_replace('_',' ', $row->status))); ?></span></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?> <tr><td colspan="7" class="empty">No report data found.</td></tr> <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php echo e($attendances->links()); ?>

</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\biometric_employee_erp-904\biometric_employee_erp_laravel\resources\views/reports/index.blade.php ENDPATH**/ ?>