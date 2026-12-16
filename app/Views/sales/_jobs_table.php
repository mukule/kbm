<?php
/** Jobs table for sales pages. $jobs from SalesController::jobList(), $showClient adds the client column. */
$labels = ['draft' => 'Draft', 'optimized' => 'Ready to check out', 'awaiting_payment' => 'Awaiting payment'];
$ksh    = static fn ($v) => number_format((float) $v, 2);
?>
<div class="content bg-white p-2 rounded shadow-sm mb-4">
    <?php if (empty($jobs)) : ?>
        <p class="text-center text-muted py-4 mb-0">No jobs yet.</p>
    <?php else : ?>
        <div class="table-responsive p-2">
            <table id="kbm" class="table table-hover table-bordered staff-finance" data-order='[[0,"desc"]]'>
                <thead class="thead-light">
                    <tr>
                        <th class="text-left">Job</th>
                        <?php if ($showClient) : ?><th>Client</th><?php endif; ?>
                        <th>Status</th>
                        <th class="text-right">Total (KSh)</th>
                        <th class="text-right">Balance (KSh)</th>
                        <th data-orderable="false"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $j) :
                        $slug = esc($j['slug'], 'url');
                        $done = (int) floor((float) $j['progress']['progress_percentage']);
                    ?>
                        <tr>
                            <td class="text-left" data-order="<?= (int) $j['id']; ?>"><?= esc($j['name']); ?><br>
                                <small class="text-muted">Ref #<?= esc($j['ref_number']); ?> · <?= esc(date('j M Y', strtotime((string) $j['created_at']))); ?><?= $j['sales_name'] !== null ? ' · by ' . esc($j['sales_name']) : ''; ?></small></td>
                            <?php if ($showClient) : ?><td><a href="<?= base_url('sales/clients/' . (int) $j['client_id']); ?>"><?= esc($j['client_name']); ?></a></td><?php endif; ?>
                            <td><?= esc($labels[$j['status']] ?? \App\Libraries\OrderReview::label($j['status'])); ?>
                                <?php if ($j['status'] === 'confirmed' && (int) $j['progress']['total_projects'] > 0) : ?><br><small class="text-muted"><?= $done; ?>% of pieces done</small><?php endif; ?>
                                <?php if (in_array($j['status'], ['on_hold', 'rejected'], true)) : ?><br><small class="text-muted"><?= esc($j['hold_reason'] ?? ''); ?></small><?php endif; ?></td>
                            <td class="text-right" data-order="<?= esc($j['total_amount'] ?? 0, 'attr'); ?>"><?= $j['balance'] === null ? '-' : $ksh($j['total_amount']); ?></td>
                            <td class="text-right <?= $j['balance'] > 0 ? 'staff-owing' : ''; ?>" data-order="<?= esc($j['balance'] ?? 0, 'attr'); ?>"><?= $j['balance'] === null ? '-' : $ksh($j['balance']); ?></td>
                            <td class="text-nowrap">
                                <?php if ($j['status'] === 'draft') : ?>
                                    <a class="btn btn-primary btn-sm" href="<?= base_url("jobs/manage-projects/$slug"); ?>">Pieces</a>
                                <?php else : ?>
                                    <a class="btn btn-primary btn-sm" href="<?= base_url("projects/cutting_list/$slug"); ?>">Open</a>
                                <?php endif; ?>
                                <?php if ($j['invoice_number'] !== null) : ?>
                                    <a class="btn btn-outline-secondary btn-sm" href="<?= base_url("invoices/job/$slug"); ?>">Invoice</a>
                                <?php elseif ($j['status'] === 'optimized') : ?>
                                    <a class="btn btn-outline-secondary btn-sm" href="<?= base_url("jobs/manage-projects/$slug"); ?>">Pieces</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
