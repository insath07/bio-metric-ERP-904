<?php $__env->startSection('title', 'Employees'); ?>
<?php $__env->startSection('page_title', 'Employee Management'); ?>

<?php $__env->startSection('content'); ?>
<section class="panel-card">
    <div class="panel-header">
        <h2>Employees</h2>
        <a href="<?php echo e(route('employees.create')); ?>" class="primary-link">+ Add Employee</a>
    </div>
    <form method="GET" class="filter-bar">
        <input type="search" name="search" value="<?php echo e(request('search')); ?>" placeholder="Search employee, department, position...">
        <button class="secondary-btn">Search</button>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>No</th><th>Name</th><th>Department</th><th>Position</th><th>Biometric</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><?php echo e($employee->employee_no); ?></td>
                    <td><?php echo e($employee->name); ?><small><?php echo e($employee->email); ?></small></td>
                    <td><?php echo e($employee->department); ?></td>
                    <td><?php echo e($employee->position); ?></td>
                    <td>
                        <?php echo e($employee->biometric_type ?? $employee->biometricData->biometric_type ?? 'Not registered'); ?>

                        <small><?php echo e($employee->biometric_template_code ?? $employee->biometricData->biometric_template ?? ''); ?></small>
                    </td>
                    <td><span class="status <?php echo e($employee->status); ?>"><?php echo e(ucfirst($employee->status)); ?></span></td>
                    <td class="actions">
                        <a href="<?php echo e(route('employees.show', $employee)); ?>">View</a>
                        <a href="<?php echo e(route('employees.biometric-enrollment', $employee)); ?>">QR</a>
                        <a href="<?php echo e(route('employees.edit', $employee)); ?>">Edit</a>
                        <form method="POST" action="<?php echo e(route('employees.destroy', $employee)); ?>" onsubmit="return confirm('Delete this employee?')">
                            <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                            <button>Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="7" class="empty">No employees found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php echo e($employees->links()); ?>

</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\biometric_employee_erp-904\biometric_employee_erp_laravel\resources\views/employees/index.blade.php ENDPATH**/ ?>