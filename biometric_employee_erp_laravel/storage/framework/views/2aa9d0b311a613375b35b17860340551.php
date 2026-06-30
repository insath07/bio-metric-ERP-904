<?php echo csrf_field(); ?>
<div class="form-grid">
    <label>Employee No
        <input type="text" name="employee_no" value="<?php echo e(old('employee_no', $employee->employee_no ?? '')); ?>" placeholder="EMP-0004" required>
    </label>
    <label>Full Name
        <input type="text" name="name" value="<?php echo e(old('name', $employee->name ?? '')); ?>" required>
    </label>
    <label>Department
        <input type="text" name="department" value="<?php echo e(old('department', $employee->department ?? '')); ?>" placeholder="HR / Operations / Finance" required>
    </label>
    <label>Position
        <input type="text" name="position" value="<?php echo e(old('position', $employee->position ?? '')); ?>" required>
    </label>
    <label>Email / Mobile Login Email
        <input type="email" name="email" value="<?php echo e(old('email', $employee->email ?? '')); ?>">
    </label>
    <label>Phone
        <input type="text" name="phone" value="<?php echo e(old('phone', $employee->phone ?? '')); ?>">
    </label>
    <label>Date Joined
        <input type="date" name="date_joined" value="<?php echo e(old('date_joined', isset($employee) && $employee->date_joined ? $employee->date_joined->format('Y-m-d') : now()->format('Y-m-d'))); ?>">
    </label>
    <label>Status
        <select name="status" required>
            <?php $__currentLoopData = ['active' => 'Active', 'inactive' => 'Inactive']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($key); ?>" <?php if(old('status', $employee->status ?? 'active') === $key): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </label>
    <label class="span-2">Contact Details
        <textarea name="contact_details" rows="3"><?php echo e(old('contact_details', $employee->contact_details ?? '')); ?></textarea>
    </label>
</div>

<h3 class="section-title">Biometric Registration</h3>
<div class="form-grid">
    <label>Biometric Type
        <select name="biometric_type" id="biometric-type" required>
            <option value="fingerprint" <?php if(old('biometric_type', $employee->biometric_type ?? $employee->biometricData->biometric_type ?? '') === 'fingerprint'): echo 'selected'; endif; ?>>Fingerprint</option>
            <option value="face_id" <?php if(old('biometric_type', $employee->biometric_type ?? $employee->biometricData->biometric_type ?? '') === 'face_id'): echo 'selected'; endif; ?>>Face ID</option>
        </select>
    </label>
    <label>Biometric Template / Demo Code
        <input
            type="text"
            name="biometric_template"
            id="biometric-template"
            value="<?php echo e(old('biometric_template', $employee->biometric_template_code ?? $employee->biometricData->biometric_template ?? '')); ?>"
            placeholder="<?php echo e(isset($employee) ? (($employee->biometric_type ?? 'fingerprint') === 'face_id' ? 'EMP-FACE-'.$employee->id : 'EMP-FP-'.$employee->id) : 'Auto generated after save'); ?>"
            data-employee-id="<?php echo e($employee->id ?? ''); ?>"
        >
        <small id="biometric-template-help">Demo system-la fingerprint/face device ku badila indha code use pannalam. Real mobile biometric registration will update this code after employee scans the QR.</small>
    </label>
    <label>Device Code
        <input type="text" name="device_code" value="<?php echo e(old('device_code', $employee->device_code ?? $employee->biometricData->device_code ?? 'DEVICE-01')); ?>">
        <small>DEVICE-01 represents the employee mobile biometric app registration device.</small>
    </label>
</div>

<?php if(!isset($employee)): ?>
    <h3 class="section-title">Employee Login Account</h3>
    <label class="checkbox-line">
        <input type="checkbox" name="create_user_account" value="1" <?php echo e(old('create_user_account', '1') ? 'checked' : ''); ?>>
        Create employee login account
    </label>
    <label>Login Password
        <input type="password" name="login_password" value="employee123" minlength="8">
    </label>
<?php endif; ?>

<div class="form-actions">
    <button class="primary-btn">Save Employee</button>
    <a href="<?php echo e(route('employees.index')); ?>" class="secondary-btn">Cancel</a>
</div>

<script>
    (() => {
        const typeInput = document.getElementById('biometric-type');
        const templateInput = document.getElementById('biometric-template');

        if (!typeInput || !templateInput) {
            return;
        }

        const updatePreview = () => {
            const employeeId = templateInput.dataset.employeeId;
            const prefix = typeInput.value === 'face_id' ? 'EMP-FACE-' : 'EMP-FP-';

            templateInput.placeholder = employeeId
                ? `${prefix}${employeeId}`
                : `${prefix}{employee_id after save}`;
        };

        typeInput.addEventListener('change', updatePreview);
        updatePreview();
    })();
</script>
<?php /**PATH D:\biometric_employee_erp-904\biometric_employee_erp_laravel\resources\views/employees/_form.blade.php ENDPATH**/ ?>