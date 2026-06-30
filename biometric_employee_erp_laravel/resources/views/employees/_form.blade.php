@csrf
<div class="form-grid">
    <label>Employee No
        <input type="text" name="employee_no" value="{{ old('employee_no', $employee->employee_no ?? '') }}" placeholder="EMP-0004" required>
    </label>
    <label>Full Name
        <input type="text" name="name" value="{{ old('name', $employee->name ?? '') }}" required>
    </label>
    <label>Department
        <input type="text" name="department" value="{{ old('department', $employee->department ?? '') }}" placeholder="HR / Operations / Finance" required>
    </label>
    <label>Position
        <input type="text" name="position" value="{{ old('position', $employee->position ?? '') }}" required>
    </label>
    <label>Email / Mobile Login Email
        <input type="email" name="email" value="{{ old('email', $employee->email ?? '') }}">
    </label>
    <label>Phone
        <input type="text" name="phone" value="{{ old('phone', $employee->phone ?? '') }}">
    </label>
    <label>Date Joined
        <input type="date" name="date_joined" value="{{ old('date_joined', isset($employee) && $employee->date_joined ? $employee->date_joined->format('Y-m-d') : now()->format('Y-m-d')) }}">
    </label>
    <label>Status
        <select name="status" required>
            @foreach(['active' => 'Active', 'inactive' => 'Inactive'] as $key => $label)
                <option value="{{ $key }}" @selected(old('status', $employee->status ?? 'active') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label class="span-2">Contact Details
        <textarea name="contact_details" rows="3">{{ old('contact_details', $employee->contact_details ?? '') }}</textarea>
    </label>
</div>

<h3 class="section-title">Biometric Registration</h3>
<div class="form-grid">
    <label>Biometric Type
        <select name="biometric_type" id="biometric-type" required>
            <option value="fingerprint" @selected(old('biometric_type', $employee->biometric_type ?? $employee->biometricData->biometric_type ?? '') === 'fingerprint')>Fingerprint</option>
            <option value="face_id" @selected(old('biometric_type', $employee->biometric_type ?? $employee->biometricData->biometric_type ?? '') === 'face_id')>Face ID</option>
        </select>
    </label>
    <label>Biometric Template / Demo Code
        <input
            type="text"
            name="biometric_template"
            id="biometric-template"
            value="{{ old('biometric_template', $employee->biometric_template_code ?? $employee->biometricData->biometric_template ?? '') }}"
            placeholder="{{ isset($employee) ? (($employee->biometric_type ?? 'fingerprint') === 'face_id' ? 'EMP-FACE-'.$employee->id : 'EMP-FP-'.$employee->id) : 'Auto generated after save' }}"
            data-employee-id="{{ $employee->id ?? '' }}"
        >
        <small id="biometric-template-help">Demo system-la fingerprint/face device ku badila indha code use pannalam. Real mobile biometric registration will update this code after employee scans the QR.</small>
    </label>
    <label>Device Code
        <input type="text" name="device_code" value="{{ old('device_code', $employee->device_code ?? $employee->biometricData->device_code ?? 'DEVICE-01') }}">
        <small>DEVICE-01 represents the employee mobile biometric app registration device.</small>
    </label>
</div>

@if(!isset($employee))
    <h3 class="section-title">Employee Login Account</h3>
    <label class="checkbox-line">
        <input type="checkbox" name="create_user_account" value="1" {{ old('create_user_account', '1') ? 'checked' : '' }}>
        Create employee login account
    </label>
    <label>Login Password
        <input type="password" name="login_password" value="employee123" minlength="8">
    </label>
@endif

<div class="form-actions">
    <button class="primary-btn">Save Employee</button>
    <a href="{{ route('employees.index') }}" class="secondary-btn">Cancel</a>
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
