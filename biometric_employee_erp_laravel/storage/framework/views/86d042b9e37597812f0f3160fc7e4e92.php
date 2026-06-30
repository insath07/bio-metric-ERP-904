<?php $__env->startSection('title', 'Biometric Enrollment'); ?>
<?php $__env->startSection('page_title', 'Biometric Enrollment'); ?>

<?php $__env->startSection('content'); ?>
    <style>
        .enrollment-grid{display:grid;grid-template-columns:minmax(280px,.8fr) 1fr;gap:20px;align-items:stretch}
        .enrollment-qr{display:grid;place-items:center;min-height:320px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:18px;padding:20px}
        .enrollment-token{word-break:break-all;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;background:#eff6ff;color:#1e3a8a;border-radius:14px;padding:14px;line-height:1.5}
        .enrollment-countdown{font-size:42px;font-weight:900;color:#2563eb}
        .enrollment-success{display:none;background:#dcfce7;color:#166534;border:1px solid #86efac;border-radius:16px;padding:18px;margin-top:18px}
        .enrollment-success.visible{display:block}
        .enrollment-meta{display:grid;gap:10px;margin-top:14px}
        .enrollment-meta div{display:flex;justify-content:space-between;gap:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:12px}
        .enrollment-help{color:#64748b;line-height:1.7}
        @media (max-width: 940px){.enrollment-grid{grid-template-columns:1fr}.enrollment-countdown{font-size:34px}}
    </style>

    <div class="panel-card biometric-panel">
        <div class="panel-header">
            <div>
                <h2>Please connect your biometric authentication using the employee mobile app.</h2>
                <p>Employee logs in to the mobile app with the ERP email/password, scans this enrollment QR, then confirms phone fingerprint or Face ID.</p>
            </div>
            <div class="actions">
                <a class="secondary-btn" href="<?php echo e(route('employees.show', $employee)); ?>">Employee Details</a>
                <form method="POST" action="<?php echo e(route('employees.biometric-reset', $employee)); ?>" onsubmit="return confirm('Reset biometric registration for this employee?')">
                    <?php echo csrf_field(); ?>
                    <button class="mini">Reset Biometric</button>
                </form>
            </div>
        </div>

        <div class="enrollment-grid">
            <div>
                <div class="enrollment-qr">
                    <?php if($session): ?>
                        <div id="enrollment-qr-code" aria-label="QR code for biometric enrollment"></div>
                    <?php else: ?>
                        <div class="empty">Biometric authentication is already connected.</div>
                    <?php endif; ?>
                </div>
                <?php if($session): ?>
                    <h3 class="section-title">Enrollment Token</h3>
                    <div class="enrollment-token" id="enrollment-token"><?php echo e($session->token); ?></div>
                <?php endif; ?>
            </div>

            <div>
                <h3>Employee</h3>
                <div class="enrollment-meta">
                    <div><span>Name</span><strong><?php echo e($employee->name); ?></strong></div>
                    <div><span>Employee ID</span><strong><?php echo e($employee->employee_no); ?> / #<?php echo e($employee->id); ?></strong></div>
                    <div><span>Email</span><strong><?php echo e($employee->email ?? '-'); ?></strong></div>
                    <div><span>Biometric Type</span><strong id="enrollment-type"><?php echo e($employee->biometric_type === 'face_id' ? 'Face ID' : 'Fingerprint'); ?></strong></div>
                    <div><span>Device Code</span><strong><?php echo e($employee->device_code ?? 'DEVICE-01'); ?></strong></div>
                    <div><span>Demo Code</span><strong id="enrollment-template"><?php echo e($employee->biometric_template_code ?? '-'); ?></strong></div>
                    <div><span>Status</span><strong id="enrollment-status"><?php echo e(ucfirst(str_replace('_', ' ', $employee->biometric_status ?? 'not_registered'))); ?></strong></div>
                    <?php if($session): ?>
                        <div><span>Expires In</span><strong><span id="enrollment-countdown" class="enrollment-countdown">600</span>s</strong></div>
                    <?php endif; ?>
                </div>

                <div class="enrollment-success <?php echo e($employee->biometric_status === 'registered' ? 'visible' : ''); ?>" id="enrollment-success">
                    <h3>Biometric Authentication Connected Successfully</h3>
                    <p><strong>Employee Name:</strong> <span id="success-employee"><?php echo e($employee->name); ?></span></p>
                    <p><strong>Biometric Type:</strong> <span id="success-type"><?php echo e($employee->biometric_type === 'face_id' ? 'Face ID' : 'Fingerprint'); ?></span></p>
                    <p><strong>Registered Device:</strong> <span id="success-device"><?php echo e($employee->activeDevice->device_name ?? '-'); ?></span></p>
                    <p><strong>Registered Time:</strong> <span id="success-time"><?php echo e(optional($employee->biometric_registered_at)->toDateTimeString() ?? '-'); ?></span></p>
                    <p><strong>Generated Demo Code:</strong> <span id="success-template"><?php echo e($employee->biometric_template_code ?? '-'); ?></span></p>
                </div>
            </div>
        </div>
    </div>

    <div class="panel-card">
        <h2>Mobile API</h2>
        <p class="enrollment-help">
            Flutter app base URL must be your computer LAN IP, for example <code>http://COMPUTER_IP:8000/api</code>.
            On a real phone, <code>127.0.0.1</code> points to the phone, not this Laravel server.
        </p>
    </div>

    <?php if($session): ?>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"
                referrerpolicy="no-referrer"></script>
        <script>
            (() => {
                const qrPayload = <?php echo json_encode($qrPayload, 15, 512) ?>;
                const expiresAt = new Date(<?php echo json_encode($session->expires_at->toIso8601String(), 15, 512) ?>).getTime();
                const statusUrl = <?php echo json_encode(route('employees.biometric-enrollment.status', [$employee, $session->token])) ?>;
                const countdownEl = document.getElementById('enrollment-countdown');
                const statusEl = document.getElementById('enrollment-status');
                const successEl = document.getElementById('enrollment-success');

                const renderQr = () => {
                    const target = document.getElementById('enrollment-qr-code');

                    if (window.QRCode && target) {
                        target.innerHTML = '';
                        new QRCode(target, {
                            text: qrPayload,
                            width: 250,
                            height: 250,
                            correctLevel: QRCode.CorrectLevel.M
                        });
                    } else if (target) {
                        target.innerHTML = '<p class="empty">QR renderer unavailable. Use the token text.</p>';
                    }
                };

                const formatType = (type) => type === 'face_id' ? 'Face ID' : 'Fingerprint';

                const tick = () => {
                    const seconds = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
                    countdownEl.textContent = String(seconds);

                    if (seconds <= 0 && statusEl.textContent.toLowerCase() !== 'registered') {
                        statusEl.textContent = 'Expired';
                        clearInterval(countdownTimer);
                    }
                };

                const pollStatus = async () => {
                    try {
                        const response = await fetch(statusUrl, {
                            headers: {'Accept': 'application/json'}
                        });
                        const data = await response.json();

                        if (!data.success) {
                            return;
                        }

                        const status = data.biometric_status || data.status || 'pending';
                        statusEl.textContent = status.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase());

                        if (data.status === 'expired') {
                            clearInterval(pollTimer);
                        }

                        if (data.status === 'used' || data.biometric_status === 'registered') {
                            document.getElementById('enrollment-template').textContent = data.biometric_template_code || '-';
                            document.getElementById('success-employee').textContent = data.employee_name || '-';
                            document.getElementById('success-type').textContent = formatType(data.data?.biometric_type);
                            document.getElementById('success-device').textContent = data.device_name || '-';
                            document.getElementById('success-time').textContent = data.registered_at || '-';
                            document.getElementById('success-template').textContent = data.biometric_template_code || '-';
                            successEl.classList.add('visible');
                            clearInterval(pollTimer);
                            clearInterval(countdownTimer);
                        }
                    } catch (error) {
                        console.warn('Enrollment status polling failed', error);
                    }
                };

                renderQr();
                tick();

                const countdownTimer = setInterval(tick, 1000);
                const pollTimer = setInterval(pollStatus, 3000);
            })();
        </script>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\biometric_employee_erp-904\biometric_employee_erp_laravel\resources\views/employees/biometric-enrollment.blade.php ENDPATH**/ ?>