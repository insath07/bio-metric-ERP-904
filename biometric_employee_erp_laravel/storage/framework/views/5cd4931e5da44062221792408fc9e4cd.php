<?php $__env->startSection('title', 'Attendance Records'); ?>
<?php $__env->startSection('page_title', 'Attendance Management'); ?>
<?php $__env->startSection('content'); ?>
<section class="panel-card">
    <div class="panel-header"><h2>Attendance Records</h2><a class="primary-link" href="<?php echo e(route('attendance.mark')); ?>">+ Mark Attendance</a></div>
    <form method="GET" class="filter-bar">
        <?php if(auth()->user()->role !== 'employee'): ?>
            <select name="employee_id"><option value="">All Employees</option><?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($employee->id); ?>" <?php if(request('employee_id') == $employee->id): echo 'selected'; endif; ?>><?php echo e($employee->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
        <?php endif; ?>
        <input type="date" name="from" value="<?php echo e(request('from')); ?>">
        <input type="date" name="to" value="<?php echo e(request('to')); ?>">
        <button class="secondary-btn">Filter</button>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Employee</th><th>Date</th><th>Check In</th><th>Check Out</th><th>Working Hours</th><th>Status</th><th>Device</th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $attendances; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><?php echo e($row->employee->name ?? '-'); ?><small><?php echo e($row->employee->employee_no ?? ''); ?></small></td>
                    <td><?php echo e(optional($row->attendance_date)->format('d M Y')); ?></td>
                    <td><?php echo e(optional($row->check_in_time)->format('H:i') ?? '-'); ?></td>
                    <td><?php echo e(optional($row->check_out_time)->format('H:i') ?? '-'); ?></td>
                    <td><?php echo e($row->working_hours); ?></td>
                    <td><span class="status <?php echo e($row->status); ?>"><?php echo e(ucfirst(str_replace('_',' ', $row->status))); ?></span></td>
                    <td><?php echo e($row->device_name ?? '-'); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="7" class="empty">No attendance records found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php echo e($attendances->links()); ?>

</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\biometric_employee_erp-904\biometric_employee_erp_laravel\resources\views/attendance/index.blade.php ENDPATH**/ ?>