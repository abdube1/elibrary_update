<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Librarian Circulation Desk</title>
    <style>
        :root {
            --bg-body: #f4f6f9;
            --bg-card: #fff;
            --text-body: #333;
            --border: #eee;
            --topbar: #1e4b8f;
        }

        [data-theme="dark"] {
            --bg-body: #121212;
            --bg-card: #1e1e2f;
            --text-body: #e0e0e0;
            --border: #333355;
            --topbar: #0f3460;
        }

        body {
            background: var(--bg-body);
            color: var(--text-body);
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
            padding: 24px;
        }

        .topbar {
            background: var(--topbar);
            color: #fff;
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .topbar a {
            color: #fff;
            text-decoration: none;
            margin-left: 16px;
            font-size: 14px;
        }

        .theme-btn {
            background: none;
            border: 1px solid #fff;
            color: #fff;
            width: 34px;
            height: 34px;
            padding: 7px;
            border-radius: 5px;
            cursor: pointer;
            margin-left: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .theme-btn svg {
            width: 18px;
            height: 18px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .panel {
            background: var(--bg-card);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .form-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        input,
        select {
            padding: 9px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        button {
            background: #1e4b8f;
            color: #fff;
            border: none;
            padding: 9px 16px;
            border-radius: 6px;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        th {
            background: #1e4b8f;
            color: #fff;
            text-align: left;
            padding: 10px;
            font-size: 13px;
        }

        td {
            padding: 10px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
        }

        .btn-ok {
            background: #157347;
        }

        .btn-warn {
            background: #e6952e;
        }

        .barcode-scanner { display: grid; max-width: 520px; gap: 8px; margin-top: 12px; }
        .barcode-scanner video { width: 100%; max-height: 260px; border-radius: 6px; background: #111; }
    </style>
    <?php echo $__env->make('partials.responsive-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>

<body>
    <div class="topbar">
        <strong>📚 e-Library — Circulation Desk</strong>
        <div>
            <a href="<?php echo e(route('catalogue')); ?>">Home</a>
            <a href="<?php echo e(route('books.index')); ?>">Manage Books</a>
            <?php if(in_array(auth()->user()->role, ['library_head', 'admin'])): ?>
                <a href="<?php echo e(route('reports.index')); ?>">Reports</a>
            <?php endif; ?>
            <?php echo $__env->make('partials.profile-link', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <button id="theme-toggle" class="theme-btn" type="button" onclick="toggleTheme()" aria-label="Switch to dark mode" title="Switch to dark mode">
                <svg data-theme-icon="dark" aria-hidden="true" viewBox="0 0 24 24"><path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"></path></svg>
                <svg data-theme-icon="light" aria-hidden="true" viewBox="0 0 24 24" hidden><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
            </button>
        </div>
    </div>

    <?php if(session('success')): ?>
        <div style="background:#d4f5e4; color:#157347; padding:10px; margin-bottom:15px; border-radius:6px;">
    <?php echo e(session('success')); ?></div> <?php endif; ?>
    <?php if(session('error')): ?>
        <div style="background:#fee2e2; color:#b91c1c; padding:10px; margin-bottom:15px; border-radius:6px;">
    <?php echo e(session('error')); ?></div> <?php endif; ?>

    <div class="panel">
        <h3>Pending Student Return Requests</h3>
        <table>
            <thead><tr><th>Book</th><th>Barcode</th><th>Student</th><th>Requested at</th><th>Action</th></tr></thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $returnRequests; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $returnRequest): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($returnRequest->loan->copy->book->title); ?></td>
                        <td><?php echo e($returnRequest->loan->copy->barcode); ?></td>
                        <td><?php echo e($returnRequest->user->name); ?> (<?php echo e($returnRequest->user->member_id); ?>)</td>
                        <td><?php echo e($returnRequest->requested_at->format('Y-m-d H:i')); ?></td>
                        <td>
                            <form method="POST" action="<?php echo e(route('loans.return-requests.review', $returnRequest)); ?>">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="approve">
                                <label><input type="checkbox" name="received" value="1" required> Book received</label>
                                <button type="submit" class="btn-ok">Confirm receipt and approve</button>
                            </form>
                            <form method="POST" action="<?php echo e(route('loans.return-requests.review', $returnRequest)); ?>">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" class="btn-warn">Reject request</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="5">No pending return requests.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="panel">
        <h3>Book Deliveries</h3>
        <table>
            <thead><tr><th>Book</th><th>Student</th><th>Address</th><th>Location</th><th>Status</th><th>Assignment</th></tr></thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $deliveries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $delivery): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($delivery->book->title); ?> (<?php echo e($delivery->copy->barcode); ?>)</td>
                        <td><?php echo e($delivery->user->name); ?> (<?php echo e($delivery->user->member_id); ?>)</td>
                        <td><?php echo e($delivery->campus); ?>, <?php echo e($delivery->building_block); ?>, <?php echo e($delivery->room_number); ?><br><?php echo e($delivery->phone_country_code); ?> <?php echo e($delivery->phone); ?>

                            <?php if($delivery->directions): ?><br><?php echo e($delivery->directions); ?><?php endif; ?>
                        </td>
                        <td><a href="https://www.openstreetmap.org/?mlat=<?php echo e($delivery->latitude); ?>&mlon=<?php echo e($delivery->longitude); ?>#map=17/<?php echo e($delivery->latitude); ?>/<?php echo e($delivery->longitude); ?>" target="_blank" rel="noopener">Open map</a></td>
                        <td><?php echo e(str_replace('_', ' ', ucfirst($delivery->status))); ?></td>
                        <td>
                            <?php if($delivery->status === 'requested'): ?>
                                <form method="POST" action="<?php echo e(route('deliveries.approve', $delivery)); ?>" class="form-row">
                                    <?php echo csrf_field(); ?>
                                    <select name="delivery_person_id" aria-label="Assign delivery person" required>
                                        <option value="">Select delivery person</option>
                                        <?php $__currentLoopData = $deliveryPeople; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $deliveryPerson): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($deliveryPerson->id); ?>"><?php echo e($deliveryPerson->name); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                    <button type="submit">Approve &amp; Assign</button>
                                </form>
                            <?php else: ?>
                                <?php echo e($delivery->deliveryPerson?->name ?? 'Unassigned'); ?>

                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6">No active delivery requests.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="panel">
        <h3>📤 Issue Physical Book Copy</h3>
        <form method="POST" action="<?php echo e(route('circulation.issue')); ?>" class="form-row">
            <?php echo csrf_field(); ?>
            <input id="issue-barcode" data-barcode-input type="text" name="barcode" placeholder="Copy Barcode (e.g., BC-1-1)" required>
            <button type="button" data-barcode-scan data-target="issue-barcode">Scan QR / Barcode</button>
            <input type="text" name="member_id" placeholder="Member ID (e.g., STU-001)" required>
            <input type="number" name="days" value="14" min="1" max="30" required>
            <button type="submit">Issue Book</button>
        </form>
    </div>

    <div class="panel">
        <h3>Return by Barcode</h3>
        <form method="POST" action="<?php echo e(route('circulation.return-barcode')); ?>" class="form-row">
            <?php echo csrf_field(); ?>
            <input id="return-barcode" data-barcode-input type="text" name="barcode" placeholder="Copy Barcode" required>
            <button type="button" data-barcode-scan data-target="return-barcode">Scan QR / Barcode</button>
            <button type="submit" class="btn-ok">Return Copy</button>
        </form>
        <div class="barcode-scanner">
            <video id="barcode-camera" playsinline hidden aria-label="Barcode scanner camera preview"></video>
            <p id="barcode-scan-status" role="status" aria-live="polite"></p>
        </div>
    </div>

    <div class="panel">
        <h3>📥 Active Loans</h3>
        <table>
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Barcode</th>
                    <th>Member</th>
                    <th>Issued</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $activeLoans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $loan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($loan->copy->book->title ?? 'N/A'); ?></td>
                        <td><?php echo e($loan->copy->barcode); ?></td>
                        <td><?php echo e($loan->user->name); ?> (<?php echo e($loan->user->member_id); ?>)</td>
                        <td><?php echo e($loan->issue_date->format('Y-m-d H:i:s')); ?></td>
                        <td><?php echo e($loan->due_date); ?></td>
                        <td><?php echo e($loan->overdueDays() > 0 ? 'Overdue by ' . $loan->overdueDays() . ' days' : 'Active'); ?></td>
                        <td>
                            <form method="POST" action="<?php echo e(route('circulation.return', $loan)); ?>">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="btn-ok">Return</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7">No active loans.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="panel">
        <h3>📚 Borrowing History</h3>
        <table>
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Barcode</th>
                    <th>Member</th>
                    <th>Issued</th>
                    <th>Due Date</th>
                    <th>Returned</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $loanHistory; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $loan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($loan->copy->book->title ?? 'N/A'); ?></td>
                        <td><?php echo e($loan->copy->barcode ?? '—'); ?></td>
                        <td><?php echo e($loan->user->name); ?> (<?php echo e($loan->user->member_id); ?>)</td>
                        <td><?php echo e($loan->issue_date->format('Y-m-d H:i:s')); ?></td>
                        <td><?php echo e($loan->due_date); ?></td>
                        <td><?php echo e($loan->return_date?->format('Y-m-d H:i:s') ?? '—'); ?></td>
                        <td><?php echo e(ucfirst($loan->status)); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7">No borrowing history yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php echo e($loanHistory->links()); ?>

    </div>

    <div class="panel">
        <h3>📋 Pending Reservations</h3>
        <table>
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Member</th>
                    <th>Reserved At</th>
                    <th>Status</th>
                    <th>Copy</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $reservations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($r->book->title ?? 'N/A'); ?></td>
                        <td><?php echo e($r->user->name); ?> (<?php echo e($r->user->member_id); ?>)</td>
                        <td><?php echo e($r->reserved_at); ?></td>
                        <td><?php echo e(ucfirst($r->status)); ?> (<?php echo e(ucfirst($r->review_status)); ?>)</td>
                        <td><?php echo e($r->copy->barcode ?? 'Waiting'); ?></td>
                        <td class="reservation-actions">
                            <?php if($r->review_status === 'pending'): ?>
                                <form method="POST" action="<?php echo e(route('reservations.review', $r)); ?>"><?php echo csrf_field(); ?><input type="hidden" name="action" value="approve"><button type="submit">Approve</button></form>
                                <form method="POST" action="<?php echo e(route('reservations.review', $r)); ?>"><?php echo csrf_field(); ?><input type="hidden" name="action" value="reject"><button type="submit">Reject</button></form>
                            <?php endif; ?>
                            <?php if($r->review_status === 'approved' && $r->copy): ?>
                                <form method="POST" action="<?php echo e(route('reservations.review', $r)); ?>"><?php echo csrf_field(); ?><input type="hidden" name="action" value="fulfill"><button type="submit">Fulfil</button></form>
                            <?php endif; ?>
                            <form method="POST" action="<?php echo e(route('reservations.review', $r)); ?>"><?php echo csrf_field(); ?><input type="hidden" name="action" value="cancel"><button type="submit">Cancel</button></form>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6">No pending reservations.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="panel">
        <h3>💰 Fines</h3>
        <table>
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Book</th>
                    <th>Amount (ETB)</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $fines; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($f->user->name); ?></td>
                        <td><?php echo e($f->loan->copy->book->title ?? 'N/A'); ?></td>
                        <td><?php echo e(number_format($f->amount, 2)); ?></td>
                        <td><?php echo e($f->is_paid ? 'Paid' : 'Unpaid'); ?></td>
                        <td>
                            <?php if(!$f->is_paid): ?>
                                <form method="POST" action="<?php echo e(route('fines.pay', $f)); ?>">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn-warn">Mark Paid</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="5">No fines recorded.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <script src="<?php echo e(asset('theme.js')); ?>"></script>
    <script>
        (() => {
            const video = document.getElementById('barcode-camera');
            const status = document.getElementById('barcode-scan-status');
            let cameraStream = null;
            let scanFrame = null;

            const stopCamera = () => {
                if (scanFrame !== null) {
                    cancelAnimationFrame(scanFrame);
                    scanFrame = null;
                }
                cameraStream?.getTracks().forEach((track) => track.stop());
                cameraStream = null;
                video.srcObject = null;
                video.hidden = true;
            };

            document.querySelectorAll('[data-barcode-scan]').forEach((button) => {
                button.addEventListener('click', async () => {
                    const input = document.getElementById(button.dataset.target);

                    if (typeof BarcodeDetector === 'undefined' || !navigator.mediaDevices?.getUserMedia) {
                        status.textContent = 'Camera scanning is unavailable. Enter the barcode manually.';
                        input.focus();
                        return;
                    }

                    stopCamera();
                    const detector = new BarcodeDetector({
                        formats: ['qr_code', 'code_128', 'code_39', 'ean_8', 'ean_13', 'upc_a', 'upc_e', 'itf'],
                    });

                    try {
                        cameraStream = await navigator.mediaDevices.getUserMedia({
                            video: { facingMode: { ideal: 'environment' } },
                        });
                        video.srcObject = cameraStream;
                        video.hidden = false;
                        await video.play();
                        status.textContent = 'Point the camera at a QR code or barcode.';

                        const scan = async () => {
                            if (!cameraStream) {
                                return;
                            }

                            try {
                                const results = await detector.detect(video);
                                if (results.length > 0) {
                                    input.value = results[0].rawValue;
                                    stopCamera();
                                    status.textContent = 'Code scanned. Confirm the value, then submit.';
                                    input.focus();
                                    return;
                                }
                                scanFrame = requestAnimationFrame(scan);
                            } catch {
                                stopCamera();
                                status.textContent = 'Unable to scan. Enter the barcode manually.';
                            }
                        };

                        scan();
                    } catch {
                        stopCamera();
                        status.textContent = 'Camera permission was denied or unavailable. Enter the barcode manually.';
                        input.focus();
                    }
                });
            });
        })();
    </script>
</body>

</html><?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/circulation/librarian.blade.php ENDPATH**/ ?>