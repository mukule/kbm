<?= $this->extend('dashboard_layout'); ?>
<?= $this->section('content'); ?>

<div class="p-0">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <a href="<?= base_url(! can('dashboard.view') && can('finance.view') ? 'finance/orders' : 'home'); ?>" class="btn btn-primary">
            <i class="bi bi-house-door"></i> Back
        </a>

        <h1 class="h3 mb-0 text-gray-800"><?= esc($job_name); ?> <small class="text-muted h6"><?= esc($company !== '' ? $company : $username); ?></small></h1>

        <div class="btn-group">
            <button type="button" class="btn btn-sm btn-primary shadow-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                Report <span class="caret"></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-right">
                <li class="mb-2">
                    <a href="<?= base_url('jobs/cutting-list/' . $job_slug); ?>">
                        <i class="fas fa-download fa-sm p-2"></i> Cutting List
                    </a>
                </li>
                <li class="mb-2">
                    <a href="<?= base_url('/jobs/download-job-layout/' . $job_slug); ?>">
                        <i class="fas fa-download fa-sm p-2"></i> Job Layout
                    </a>
                </li>
                <?php if ($isOrder && can('production.view')) : ?>
                <li class="mb-2">
                    <a href="<?= base_url('admin/opti_export/' . rawurlencode($job_slug)); ?>">
                        <i class="fas fa-download fa-sm p-2"></i> Opti Export
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <hr>
    <?= $this->include('partials/admin_messages'); ?>

    <?php
    $pg      = $progress;
    $balance = $invoice ? max(0, (float) $invoice['total_amount'] - (float) $invoice['amount_paid']) : 0;
    $paymentText = ! $invoice ? 'Not checked out'
        : ($invoice['status'] === 'paid' || ($balance <= 0.005 && (float) $invoice['amount_paid'] > 0) ? 'Paid'
        : ((float) $invoice['amount_paid'] > 0 ? 'Part paid' : 'Awaiting payment'));
    $custName  = trim((string) ($invoice['bill_name'] ?? '')) ?: (trim((string) $company) ?: $username);
    $custPhone = trim((string) ($invoice['bill_phone'] ?? '')) ?: (string) ($customer['phone'] ?? '');
    $custEmail = trim((string) ($invoice['bill_email'] ?? '')) ?: (string) ($customer['email'] ?? '');
    $address   = trim(implode(', ', array_filter([(string) ($invoice['bill_physical'] ?? ''), (string) ($invoice['bill_postal'] ?? '')])));
    $pieceDone = (int) $pg['fully_complete_projects'];
    $pieceAll  = (int) $pg['total_projects'];
    $stage     = $pieceAll === 0 ? 'Nothing to cut' : ($pieceAll > 0 && $pieceDone >= $pieceAll ? 'Complete'
        : ($pg['completed_projects'] > 0 || $pg['edged_projects'] > 0 ? 'In production' : ($job['status'] === 'confirmed' ? 'Queued' : 'Not started')));
    ?>
    <div class="row order-summary mb-3">
        <div class="col-lg-6 mb-3">
            <div class="staff-stat h-100">
                <div class="label">Customer</div>
                <div class="font-weight-bold"><?= esc($custName); ?></div>
                <?php if ($custPhone !== '') : ?><div class="small"><?= esc($custPhone); ?></div><?php endif; ?>
                <?php if ($custEmail !== '') : ?><div class="small"><?= esc($custEmail); ?></div><?php endif; ?>
                <div class="small text-muted mt-1"><?= esc($address !== '' ? $address : 'No delivery address'); ?></div>
                <?php if (! empty($placedBy)) : ?><div class="small">Placed by sales: <?= esc($placedBy); ?></div><?php endif; ?>
                <div class="small mt-2">
                    <?php if (! empty($job['ref_number'])) : ?>Ref #<?= esc($job['ref_number']); ?> · <?php endif; ?>Payment: <?= esc($paymentText); ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6 mb-3">
            <div class="staff-stat h-100" id="job-progress">
                <div class="label">Production · <span data-p="stage"><?= esc($stage); ?></span></div>
                <?php if ($pieceAll === 0) : ?><div class="small">This job has no pieces, so there is no production work.</div><?php else : ?>
                <div class="small"><span data-p="done"><?= $pieceDone; ?></span> of <?= $pieceAll; ?> pieces done</div>
                <div class="small">Cut <span data-p="cut"><?= (int) $pg['completed_projects']; ?></span><?php if ($pg['needs_edging'] > 0) : ?> · Edged <span data-p="edged"><?= (int) $pg['edged_projects']; ?></span> of <?= (int) $pg['needs_edging']; ?><?php endif; ?></div>
                <?php $pct = (int) floor((float) $pg['progress_percentage']); ?>
                <div class="progress mt-2" style="height: 6px;">
                    <div class="progress-bar" data-p="bar" role="progressbar" style="width: <?= $pct; ?>%;" aria-valuenow="<?= $pct; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php if (in_array($job['status'], \App\Libraries\OrderReview::PLACED, true)) : ?>
    <?php
    $fmtQty = static fn ($v, $type) => $type === 'edging' ? number_format((float) $v, 2) . ' m' : number_format((float) $v);
    $kind   = ['sheet' => 'sheets', 'edging' => 'edging', 'accessory' => 'accessory'];
    $when   = static fn ($t) => $t ? date('j M Y, H:i', strtotime((string) $t)) : '';
    ?>
    <div class="staff-stat order-review-card mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-baseline">
            <div class="label">Order review · <span class="order-review is-<?= esc($job['status']); ?>"><?= esc(\App\Libraries\OrderReview::label($job['status'])); ?></span></div>
            <?php if ($job['status'] === 'confirmed') : ?>
                <div class="small text-muted">Confirmed<?= $confirmedBy !== null ? ' by ' . esc($confirmedBy) : ''; ?><?= $job['confirmed_at'] ? ', ' . esc($when($job['confirmed_at'])) : ''; ?></div>
            <?php elseif (in_array($job['status'], ['on_hold', 'rejected'], true)) : ?>
                <div class="small text-muted"><?= $job['status'] === 'rejected' ? 'Rejected' : 'Put on hold'; ?> by <?= esc($heldBy ?? 'Unknown'); ?><?= $job['held_at'] ? ', ' . esc($when($job['held_at'])) : ''; ?></div>
            <?php endif; ?>
        </div>

        <?php if (in_array($job['status'], ['on_hold', 'rejected'], true)) : ?>
            <p class="small mb-2"><strong>Reason:</strong> <?= esc($job['hold_reason'] ?? ''); ?></p>
        <?php endif; ?>

        <?php if ($reviewable) : ?>
            <p class="small text-muted mb-2">Check the order, then confirm it: what it needs is taken from stock and production can start. Nothing goes into production until the order is confirmed.</p>
            <?php $rows = array_merge(
                array_map(static fn ($i) => $i + ['type' => 'sheet'], $needs['sheets']),
                array_map(static fn ($i) => $i + ['type' => 'edging'], $needs['edging']),
                array_map(static fn ($i) => $i + ['type' => 'accessory'], $needs['accessories'])
            ); ?>
            <?php if ($rows === []) : ?>
                <p class="small mb-2">This job has no cutting plan or accessories, so no stock would be taken.</p>
            <?php else : ?>
            <div class="table-responsive">
                <table class="table table-sm table-bordered small mb-2 stock-check">
                    <thead class="thead-light">
                        <tr><th>Stock to take</th><th class="text-right">Needed</th><th class="text-right">In stock</th><th class="text-right">Left after</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r) : ?>
                        <tr class="<?= $r['short'] ? 'is-short' : ''; ?>">
                            <td><?= esc($r['name']); ?> <span class="text-muted"><?= $kind[$r['type']]; ?></span></td>
                            <td class="text-right"><?= esc($fmtQty($r['needed'], $r['type'])); ?></td>
                            <td class="text-right"><?= esc($fmtQty($r['stock'], $r['type'])); ?></td>
                            <td class="text-right"><?= esc($fmtQty($r['after'], $r['type'])); ?><?= $r['short'] ? ' (short)' : ''; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <?php if ($canReview) : ?>
                <?php if ($needs['short']) : ?>
                    <p class="small stock-short mb-2">Not enough stock to confirm. <?= can('stock.manage') ? 'Update it under <a href="' . base_url(array_filter(array_column($needs['sheets'], 'short')) ? 'stock' : (array_filter(array_column($needs['edging'], 'short')) ? 'stock/edging' : 'stock/accessories')) . '">Stock</a>' : 'Ask the stock manager to update it'; ?>, or put the order on hold.</p>
                <?php endif; ?>
                <div class="d-flex flex-wrap align-items-start">
                    <form method="post" action="<?= base_url('admin/orders/' . rawurlencode($job_slug) . '/confirm'); ?>" class="mr-3 mb-2"
                          onsubmit="return confirm('Confirm this order? What it needs will be taken from stock.');">
                        <?= csrf_field(); ?>
                        <button type="submit" class="btn btn-sm btn-primary" <?= $needs['short'] ? 'disabled' : ''; ?>>Confirm order</button>
                    </form>
                    <?php $canHold = $job['status'] === 'ordered'; $orderUrl = base_url('admin/orders/' . rawurlencode($job_slug)); ?>
                    <form method="post" action="<?= $orderUrl . ($canHold ? '/hold' : '/reject'); ?>" class="hold-form mb-2">
                        <?= csrf_field(); ?>
                        <div class="input-group input-group-sm">
                            <input type="text" name="reason" class="form-control" maxlength="500" required
                                   value="<?= esc(old('reason') ?? ''); ?>" placeholder="Reason (the customer sees this)" aria-label="Reason for holding or rejecting">
                            <div class="input-group-append">
                                <?php if ($canHold) : ?><button type="submit" class="btn btn-outline-secondary">Put on hold</button><?php endif; ?>
                                <button type="submit" class="btn btn-outline-danger" formaction="<?= $orderUrl; ?>/reject"
                                        onclick="return ! this.form.reportValidity() ? false : confirm('Reject this order? It will not be made, and the customer sees the reason.');">Reject order</button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php else : ?>
                <p class="small text-muted mb-0">Operations confirms paid orders, puts them on hold or rejects them.</p>
            <?php endif; ?>
        <?php elseif ($job['status'] === 'rejected') : ?>
            <p class="small text-muted mb-2">This order will not be made and no stock was taken.<?= $invoice && (float) $invoice['amount_paid'] > 0 ? ' Finance refunds what the customer paid.' : ''; ?></p>
            <?php if (can('orders.confirm')) : ?>
            <form method="post" action="<?= base_url('admin/orders/' . rawurlencode($job_slug) . '/reopen'); ?>">
                <?= csrf_field(); ?>
                <button type="submit" class="btn btn-sm btn-outline-secondary">Reopen order</button>
            </form>
            <?php endif; ?>
        <?php elseif ($movements !== []) : ?>
            <table class="table table-sm table-bordered small mb-0 stock-check">
                <thead class="thead-light"><tr><th>Stock taken</th><th class="text-right">Quantity</th><th class="text-right">Left after</th></tr></thead>
                <tbody>
                <?php foreach ($movements as $m) : ?>
                    <tr>
                        <td><?= esc($m['item_name'] ?? 'Removed item'); ?> <span class="text-muted"><?= $kind[$m['item_type']]; ?></span></td>
                        <td class="text-right"><?= esc($fmtQty(abs((float) $m['quantity']), $m['item_type'])); ?></td>
                        <td class="text-right"><?= esc($fmtQty((float) $m['balance_after'], $m['item_type'])); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($pieceAll === 0) : // accessories only: no production part ?>
    <?php elseif (! $isOrder) : ?>
        <div class="alert alert-info small"><?= $reviewable
            ? 'Production can tick pieces once this order is confirmed.'
            : ($job['status'] === 'rejected' ? 'This order was rejected, so it cannot go into production.' : 'This job has not been ordered yet (no payment received), so it cannot go into production.'); ?></div>
    <?php elseif (! $canUpdate) : ?>
        <div class="alert alert-info small">View only: you do not have permission to update production.</div>
    <?php else : ?>
        <p class="small text-muted mb-2">Ticks save as you click them.</p>
    <?php endif; ?>

    <?php if ($pieceAll > 0) : ?>
        <link rel="stylesheet" href="<?= asset('assets/css/piece-preview.css'); ?>">

        <!-- One card: the preview (stays in view while scrolling) above the pieces table -->
        <div class="bg-white rounded shadow-sm mb-4 pieces-card">
            <div class="job-preview">
                <div class="d-flex justify-content-between align-items-baseline mb-2">
                    <span class="font-weight-bold text-gray-800">Preview</span>
                    <span id="preview-caption" class="small font-weight-bold text-primary">Click a piece to preview it</span>
                </div>
                <svg id="preview-svg" class="piece-preview" viewBox="0 0 640 260" role="img" aria-label="Piece preview, drawn to scale on its board"></svg>
                <div id="preview-board" class="small text-muted text-center mt-1"></div>
            </div>

            <div class="p-2">
                <div id="tick-alert" class="alert alert-danger small py-2 mb-2" role="alert" hidden></div>
                <div class="table-responsive">
                    <table id="pieces-table" class="table table-sm table-hover table-bordered staff-pieces w-100"
                           data-url="<?= base_url('admin/job_pieces/' . esc($job_slug, 'url')); ?>"
                           data-save="<?= base_url('projects/update-piece'); ?>"
                           data-job="<?= (int) $job_id; ?>"
                           data-total="<?= $pieceAll; ?>"
                           data-csrf-name="<?= csrf_token(); ?>"
                           data-csrf="<?= csrf_hash(); ?>">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Notes</th>
                                <th>Board</th>
                                <th>Size (L × W)</th>
                                <th>Qty</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>

        <script src="<?= asset('assets/js/piece-preview.js'); ?>"></script>
        <script>
        // Pieces table: loaded page by page from the server (paging, search, sorting in SQL).
        // Click a row to preview it; Cut / Edged ticks save straight away.
        document.addEventListener('DOMContentLoaded', function () {
            var el = document.getElementById('pieces-table');
            var svg = document.getElementById('preview-svg');
            var caption = document.getElementById('preview-caption');
            var boardCaption = document.getElementById('preview-board');
            var alertBox = document.getElementById('tick-alert');
            var total = parseInt(el.dataset.total, 10);
            var csrf = el.dataset.csrf;
            var activeN = null;

            function show(tr) {
                var p;
                try { p = JSON.parse(tr.dataset.piece); } catch (e) { return; }
                el.querySelectorAll('tr.is-previewed').forEach(function (r) { r.classList.remove('is-previewed'); });
                tr.classList.add('is-previewed');
                activeN = p.n;
                var result = KbmPiecePreview.draw(svg, Object.assign({ maxHeight: Math.min(240, window.innerHeight * 0.3) }, p));
                caption.textContent = 'Piece ' + p.n + ' of ' + total + (p.name ? ' · ' + p.name : '')
                    + (result.state === 'rotated' ? ' · ' + (p.sheet && p.sheet.grain === 'width' ? 'length along the grain' : 'rotated to fit') : '');
                boardCaption.textContent = KbmPiecePreview.boardText(p.sheet);
                el._lastPiece = tr;
            }

            // Keep the pinned column headings right under the pinned preview, whatever its height.
            var card = el.closest('.pieces-card');
            var previewBox = card.querySelector('.job-preview');
            var setPreviewHeight = function () { card.style.setProperty('--pv-h', previewBox.offsetHeight + 'px'); };
            if (window.ResizeObserver) new ResizeObserver(setPreviewHeight).observe(previewBox);
            setPreviewHeight();

            DataTable.ext.errMode = 'none';
            var table = new DataTable(el, {
                serverSide: true,
                processing: true,
                searchDelay: 400,
                pageLength: 25,
                lengthMenu: [10, 25, 50, 100],
                order: [[0, 'asc']],
                ajax: { url: el.dataset.url },
                columns: [
                    null, null, null, null, null, null
                ],
                language: {
                    searchPlaceholder: 'Number, notes, board, size or edging',
                    zeroRecords: 'No pieces match.',
                    processing: 'Loading…'
                }
            });

            table.on('dt-error', function (e, settings, techNote, message) {
                var xhr = settings.jqXHR;
                if (xhr && (xhr.status === 401 || xhr.status === 403)) window.location.reload();
                else console.error(message);
            });

            // After each page loads: keep showing the previewed piece, or show the first one.
            table.on('draw', function () {
                var rows = el.querySelectorAll('tbody tr.piece-row');
                var keep = null;
                rows.forEach(function (tr) {
                    try { if (JSON.parse(tr.dataset.piece).n === activeN) keep = tr; } catch (e) {}
                });
                if (keep) show(keep);
                else if (activeN === null && rows.length) show(rows[0]);
            });

            el.addEventListener('click', function (e) {
                var tr = e.target.closest('tbody tr.piece-row');
                if (!tr || e.target.closest('input, label')) return;
                show(tr);
            });

            function setProgress(p) {
                var box = document.getElementById('job-progress');
                var done = p.fully_complete_projects, all = p.total_projects;
                var pct = Math.floor(p.progress_percentage);
                var set = function (k, v) { var n = box.querySelector('[data-p="' + k + '"]'); if (n) n.textContent = v; };
                set('stage', all > 0 && done >= all ? 'Complete' : (p.completed_projects > 0 || p.edged_projects > 0 ? 'In production' : 'Queued'));
                set('done', done);
                set('cut', p.completed_projects);
                set('edged', p.edged_projects);
                var bar = box.querySelector('[data-p="bar"]');
                bar.style.width = pct + '%';
                bar.setAttribute('aria-valuenow', pct);
            }

            el.addEventListener('change', function (e) {
                var box = e.target.closest('input.tick');
                if (!box) return;
                var on = box.checked;
                box.disabled = true;
                alertBox.hidden = true;
                var body = new URLSearchParams({ job_id: el.dataset.job, project_id: box.dataset.id, field: box.dataset.field, value: on ? '1' : '0' });
                fetch(el.dataset.save, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body,
                    credentials: 'same-origin'
                }).then(function (res) {
                    if (res.status === 401) { window.location.reload(); return null; }
                    return res.json().catch(function () { return { error: 'Could not save. Please reload the page.' }; })
                        .then(function (json) { return { ok: res.ok, json: json }; });
                }).then(function (r) {
                    if (!r) return;
                    if (r.json.csrf) csrf = r.json.csrf;
                    box.disabled = false;
                    if (!r.ok || !r.json.ok) {
                        box.checked = !on;
                        alertBox.textContent = r.json.error || 'Could not save. Please reload the page.';
                        alertBox.hidden = false;
                        return;
                    }
                    box.closest('label').title = r.json.stamp || '';
                    setProgress(r.json.progress);
                }).catch(function () {
                    box.disabled = false;
                    box.checked = !on;
                    alertBox.textContent = 'Could not save (connection problem). Please try again.';
                    alertBox.hidden = false;
                });
            });

            var timer;
            window.addEventListener('resize', function () {
                clearTimeout(timer);
                timer = setTimeout(function () { if (el._lastPiece && document.body.contains(el._lastPiece)) show(el._lastPiece); }, 150);
            });
        });
        </script>
    <?php endif; ?>
</div>

<?= $this->endSection(); ?>
