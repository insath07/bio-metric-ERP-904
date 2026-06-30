<?php $__env->startSection('title', 'Add Employee'); ?>
<?php $__env->startSection('page_title', 'Add Employee'); ?>
<?php $__env->startSection('content'); ?>
<section class="panel-card">
    <h2>Register Employee & Biometric Data</h2>
    <form method="POST" action="<?php echo e(route('employees.store')); ?>">
        <?php echo $__env->make('employees._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </form>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\biometric_employee_erp-904\biometric_employee_erp_laravel\resources\views/employees/create.blade.php ENDPATH**/ ?>