<?php $__env->startSection('title', 'Biometric Attendance'); ?>
<?php $__env->startSection('page_title', 'Biometric Attendance Capture'); ?>

<?php $__env->startSection('content'); ?>
    <style>
        .capture-grid{display:grid;grid-template-columns:minmax(280px,.8fr) 1fr;gap:20px;align-items:stretch}
        .capture-qr{display:grid;place-items:center;min-height:320px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:18px;padding:20px}
        .capture-token{word-break:break-all;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;background:#eff6ff;color:#1e3a8a;border-radius:14px;padding:14px;line-height:1.5}
        .capture-countdown{font-size:48px;font-weight:900;color:#2563eb}
        .capture-success{display:none;background:#dcfce7;color:#166534;border:1px solid #86efac;border-radius:16px;padding:18px;margin-top:18px}
        .capture-success.visible{display:block}
        .capture-meta{display:grid;gap:10px;margin-top:14px}
        .capture-meta div{display:flex;justify-content:space-between;gap:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:12px}
        .capture-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}
        .capture-help{color:#64748b;line-height:1.7}
        @media (max-width: 940px){.capture-grid{grid-template-columns:1fr}.capture-countdown{font-size:36px}}
    </style>

    <section class="panel-card biometric-panel">
        <div class="panel-header">
            <div>
                <h2>Mobile QR + Biometric Check-in / Check-out</h2>
                <p>Employee mobile app QR scan பண்ணி, phone fingerprint / Face ID confirm பண்ணினதும் attendance save ஆகும்.</p>
            </div>
            <div class="actions">
                <a class="secondary-btn" href="<?php echo e(route('attendance.index')); ?>">View Attendance</a>
                <a class="primary-btn" href="<?php echo e(route('attendance.mark', ['type' => $type])); ?>">Generate New QR</a>
            </div>
        </div>

        <div class="capture-grid">
            <div>
                <div class="capture-qr">
                    <div id="capture-qr-code" aria-label="QR code for biometric attendance"></div>
                    <noscript>
                        <p class="empty">JavaScript disabled. Use the token text below in the mobile app.</p>
                    </noscript>
                </div>

                <h3 class="section-title">QR Token</h3>
                <div class="capture-token" id="capture-token"><?php echo e($session->token); ?></div>
            </div>

            <div>
                <h3>Current Capture Session</h3>
                <div class="capture-meta">
                    <div><span>Status</span><strong id="capture-status"><?php echo e(ucfirst($session->status)); ?></strong></div>
                    <div><span>Mode</span><strong id="capture-mode"><?php echo e(str_replace('_', ' ', ucfirst($session->attendance_type))); ?></strong></div>
                    <div><span>Expires At</span><strong><?php echo e($session->expires_at->format('h:i:s A')); ?></strong></div>
                    <div><span>Refresh In</span><strong><span id="capture-countdown" class="capture-countdown">60</span>s</strong></div>
                </div>

                <div class="capture-actions">
                    <a class="secondary-btn" href="<?php echo e(route('attendance.mark', ['type' => 'auto'])); ?>">Auto</a>
                    <a class="secondary-btn" href="<?php echo e(route('attendance.mark', ['type' => 'check_in'])); ?>">Check In</a>
                    <a class="secondary-btn" href="<?php echo e(route('attendance.mark', ['type' => 'check_out'])); ?>">Check Out</a>
                </div>

                <div class="capture-success" id="capture-success">
                    <h3>Attendance Marked Successfully</h3>
                    <p><strong>Employee:</strong> <span id="marked-employee">-</span></p>
                    <p><strong>Type:</strong> <span id="marked-type">-</span></p>
                    <p><strong>Time:</strong> <span id="marked-time">-</span></p>
                </div>
            </div>
        </div>
    </section>

    <section class="panel-card">
        <h2>How This Works</h2>
        <p class="capture-help">
            Mobile app login பண்ணிய employee தான் attendance owner. Raw fingerprint / face image Laravel-க்கு send ஆகாது;
            phone biometric verification success ஆனதும் Laravel QR token, device authorization, employee account எல்லாம் verify பண்ணி attendance record பண்ணும்.
        </p>
    </section>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"
            referrerpolicy="no-referrer"></script>
    <script>
        (() => {
            const token = <?php echo json_encode($session->token, 15, 512) ?>;
            const expiresAt = new Date(<?php echo json_encode($session->expires_at->toIso8601String(), 15, 512) ?>).getTime();
            const statusUrl = <?php echo json_encode(route('attendance.qr.status', $session->token), 512) ?>;
            const countdownEl = document.getElementById('capture-countdown');
            const statusEl = document.getElementById('capture-status');
            const successEl = document.getElementById('capture-success');

            const renderQr = () => {
                const target = document.getElementById('capture-qr-code');

                if (window.QRCode && target) {
                    target.innerHTML = '';
                    new QRCode(target, {
                        text: token,
                        width: 250,
                        height: 250,
                        correctLevel: QRCode.CorrectLevel.M
                    });
                } else if (target) {
                    target.innerHTML = '<p class="empty">QR renderer unavailable. Use the token text.</p>';
                }
            };

            const formatType = (type) => type
                ? type.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())
                : '-';

            const tick = () => {
                const seconds = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
                countdownEl.textContent = String(seconds);

                if (seconds <= 0 && statusEl.textContent.toLowerCase() !== 'used') {
                    statusEl.textContent = 'Expired';
                    clearInterval(countdownTimer);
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

                    statusEl.textContent = data.status
                        ? data.status.charAt(0).toUpperCase() + data.status.slice(1)
                        : 'Active';

                    if (data.status === 'used') {
                        document.getElementById('marked-employee').textContent = data.employee_name || '-';
                        document.getElementById('marked-type').textContent = formatType(data.attendance_type);
                        document.getElementById('marked-time').textContent = data.marked_time || '-';
                        successEl.classList.add('visible');
                        clearInterval(pollTimer);
                        clearInterval(countdownTimer);
                    }
                } catch (error) {
                    console.warn('Biometric capture status polling failed', error);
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

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\biometric_employee_erp-904\biometric_employee_erp_laravel\resources\views/attendance/mark.blade.php ENDPATH**/ ?>