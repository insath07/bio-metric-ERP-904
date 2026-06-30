<?php $__env->startSection('title', 'QR Attendance'); ?>
<?php $__env->startSection('page_title', 'QR Attendance'); ?>

<?php $__env->startSection('content'); ?>
    <style>
        .qr-grid{display:grid;grid-template-columns:minmax(280px,.8fr) 1fr;gap:20px;align-items:stretch}
        .qr-box{display:grid;place-items:center;min-height:310px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:22px;padding:20px}
        .qr-token{word-break:break-all;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;background:#eff6ff;color:#1e3a8a;border-radius:14px;padding:14px;line-height:1.5}
        .qr-countdown{font-size:56px;font-weight:900;color:#2563eb;margin:8px 0}
        .qr-success{display:none;background:#dcfce7;color:#166534;border:1px solid #86efac;border-radius:18px;padding:18px;margin-top:18px}
        .qr-success.visible{display:block}
        .qr-meta{display:grid;gap:10px;margin-top:14px}
        .qr-meta div{display:flex;justify-content:space-between;gap:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:12px}
        .qr-help{color:#64748b;line-height:1.7}
        @media (max-width: 940px){.qr-grid{grid-template-columns:1fr}.qr-countdown{font-size:42px}}
    </style>

    <div class="panel-card biometric-panel">
        <div class="panel-header">
            <div>
                <h2>Mobile QR + Biometric Attendance</h2>
                <p>Employee scans this QR/token, verifies fingerprint or Face ID on phone, then Laravel records attendance.</p>
            </div>
            <a class="secondary-btn" href="<?php echo e(route('attendance.qr')); ?>">Generate New QR</a>
        </div>

        <div class="qr-grid">
            <div>
                <div class="qr-box">
                    <div id="qr-code" aria-label="QR code for attendance token"></div>
                    <noscript>
                        <p class="empty">JavaScript is disabled. Use the token below in the mobile app.</p>
                    </noscript>
                </div>
                <p class="qr-help">
                    Fallback token text is always visible below. If the QR image does not render, the mobile app can send this token as <code>qr_token</code>.
                </p>
            </div>

            <div>
                <h3>Current QR Session</h3>
                <div class="qr-meta">
                    <div><span>Status</span><strong id="qr-status"><?php echo e(ucfirst($session->status)); ?></strong></div>
                    <div><span>Mode</span><strong><?php echo e(str_replace('_', ' ', ucfirst($session->attendance_type))); ?></strong></div>
                    <div><span>Expires At</span><strong><?php echo e($session->expires_at->format('h:i:s A')); ?></strong></div>
                    <div><span>Refresh In</span><strong><span id="qr-countdown">60</span>s</strong></div>
                </div>

                <h3 class="section-title">QR Token</h3>
                <div class="qr-token" id="qr-token"><?php echo e($session->token); ?></div>

                <div class="qr-success" id="qr-success">
                    <h3>Attendance Marked Successfully</h3>
                    <p><strong>Employee:</strong> <span id="marked-employee">-</span></p>
                    <p><strong>Type:</strong> <span id="marked-type">-</span></p>
                    <p><strong>Time:</strong> <span id="marked-time">-</span></p>
                </div>
            </div>
        </div>
    </div>

    <div class="panel-card">
        <h2>Mobile API Flow</h2>
        <p class="qr-help">
            Mobile app must login with <code>/api/mobile/login</code>, scan this token, verify fingerprint/Face ID locally,
            then call <code>/api/attendance/mark</code> with <code>biometric_verified=true</code>.
            Raw fingerprint or face images are never sent to Laravel.
        </p>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"
            referrerpolicy="no-referrer"></script>
    <script>
        (() => {
            const token = <?php echo json_encode($session->token, 15, 512) ?>;
            const expiresAt = new Date(<?php echo json_encode($session->expires_at->toIso8601String(), 15, 512) ?>).getTime();
            const statusUrl = <?php echo json_encode(route('attendance.qr.status', $session->token), 512) ?>;
            const countdownEl = document.getElementById('qr-countdown');
            const statusEl = document.getElementById('qr-status');
            const successEl = document.getElementById('qr-success');

            const renderQr = () => {
                const target = document.getElementById('qr-code');

                if (window.QRCode && target) {
                    target.innerHTML = '';
                    new QRCode(target, {
                        text: token,
                        width: 240,
                        height: 240,
                        correctLevel: QRCode.CorrectLevel.M
                    });
                } else if (target) {
                    target.innerHTML = '<p class="empty">QR renderer unavailable. Use the token text.</p>';
                }
            };

            const formatType = (type) => type ? type.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase()) : '-';

            const tick = () => {
                const seconds = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
                countdownEl.textContent = String(seconds);

                if (seconds <= 0 && statusEl.textContent.toLowerCase() !== 'used') {
                    statusEl.textContent = 'Expired';
                    setTimeout(() => window.location.reload(), 900);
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

                    statusEl.textContent = data.status ? data.status.charAt(0).toUpperCase() + data.status.slice(1) : 'Active';

                    if (data.status === 'used') {
                        document.getElementById('marked-employee').textContent = data.employee_name || '-';
                        document.getElementById('marked-type').textContent = formatType(data.attendance_type);
                        document.getElementById('marked-time').textContent = data.marked_time || '-';
                        successEl.classList.add('visible');
                        clearInterval(pollTimer);
                        clearInterval(countdownTimer);
                    }
                } catch (error) {
                    console.warn('QR status polling failed', error);
                }
            };

            renderQr();
            tick();

            const countdownTimer = setInterval(tick, 1000);
            const pollTimer = setInterval(pollStatus, 3000);
            setTimeout(() => {
                if (statusEl.textContent.toLowerCase() !== 'used') {
                    window.location.reload();
                }
            }, Math.max(1000, expiresAt - Date.now() + 1000));
        })();
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\biometric_employee_erp-904\biometric_employee_erp_laravel\resources\views/attendance/qr.blade.php ENDPATH**/ ?>