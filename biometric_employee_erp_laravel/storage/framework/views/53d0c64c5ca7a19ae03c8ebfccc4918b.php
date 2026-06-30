<?php $__env->startSection('title', 'Leave Requests'); ?>
<?php $__env->startSection('page_title', 'Leave Management'); ?>
<?php $__env->startSection('content'); ?>
<section class="panel-card">
    <div class="panel-header"><h2>Leave Requests</h2><a class="primary-link" href="<?php echo e(route('leaves.create')); ?>">+ Apply Leave</a></div>
    <form method="GET" class="filter-bar">
        <select name="status"><option value="">All Status</option><?php $__currentLoopData = ['pending','approved','rejected']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s); ?>" <?php if(request('status') === $s): echo 'selected'; endif; ?>><?php echo e(ucfirst($s)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
        <button class="secondary-btn">Filter</button>
    </form>
    <div class="table-wrap">
        <table><thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Reason</th><th>Status</th><th>Review</th></tr></thead><tbody>
            <?php $__empty_1 = true; $__currentLoopData = $leaves; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $leave): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><?php echo e($leave->employee->name ?? '-'); ?><small><?php echo e($leave->employee->employee_no ?? ''); ?></small></td>
                    <td><?php echo e($leave->leave_type); ?></td>
                    <td><?php echo e($leave->start_date->format('d M Y')); ?> - <?php echo e($leave->end_date->format('d M Y')); ?></td>
                    <td><?php echo e($leave->reason ?? '-'); ?></td>
                    <td><span class="status <?php echo e($leave->status); ?>"><?php echo e(ucfirst($leave->status)); ?></span></td>
                    <td>
                        <?php if(in_array(auth()->user()->role, ['admin','hr'], true) && $leave->status === 'pending'): ?>
                            <form method="POST" action="<?php echo e(route('leaves.review', $leave)); ?>" class="inline-review">
                                <?php echo csrf_field(); ?>
                                <input type="text" name="review_note" placeholder="Note">
                                <button name="status" value="approved" class="mini approve">Approve</button>
                                <button name="status" value="rejected" class="mini reject">Reject</button>
                            </form>
                        <?php else: ?>
                            <?php echo e($leave->review_note ?? '—'); ?>

                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?> <tr><td colspan="6" class="empty">No leave requests found.</td></tr> <?php endif; ?>
        </tbody></table>
    </div>
    <?php echo e($leaves->links()); ?>

</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\biometric_employee_erp-904\biometric_employee_erp_laravel\resources\views/leaves/index.blade.php ENDPATH**/ ?>