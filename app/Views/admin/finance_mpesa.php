<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php
/** Finance: the latest M-Pesa requests (Home::financeMpesa), including failed and pending ones. */
$ksh = fn ($v) => number_format((float) $v, 2);
$mpesaStatus = [
    'completed'  => 'Completed',
    'pending'    => 'Waiting for customer',
    'processing' => 'Processing',
    'failed'     => 'Failed',
    'reversed'   => 'Reversed',
];
?>
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <h1 class="h3 mb-0 text-gray-800"><?= esc($title); ?></h1>
        <a href="<?= base_url('finance'); ?>" class="btn btn-outline-secondary btn-sm">Invoices</a>
    </div>
    <p class="small text-muted mb-3">The latest 100, including failed ones and those waiting for the customer.</p>

    <?= $this->include('partials/admin_messages'); ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-5">
        <?php if (empty($mpesa)) : ?>
            <p class="text-center text-muted py-4 mb-0">No M-Pesa requests yet.</p>
        <?php else : ?>
            <div class="table-responsive p-2">
                <table id="kbm-mpesa" class="table table-sm table-hover table-bordered staff-finance">
                    <thead class="thead-light">
                        <tr>
                            <th>Date</th>
                            <th>Invoice</th>
                            <th>Phone</th>
                            <th class="text-right">Amount</th>
                            <th>Receipt</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mpesa as $m) : $when = $m['payment_time'] ?: $m['created_at']; ?>
                            <tr>
                                <td data-order="<?= esc(strtotime((string) $when), 'attr'); ?>"><?= esc(date('j M Y, H:i', strtotime((string) $when))); ?></td>
                                <td>
                                    <?php if (! empty($m['slug'])) : ?>
                                        <a href="<?= base_url('finance/invoice/' . esc($m['slug'], 'url')); ?>"><?= esc($m['invoice_number']); ?></a>
                                    <?php else : ?>-<?php endif; ?>
                                </td>
                                <td><?= esc($m['phone_number'] ?? '-'); ?></td>
                                <td class="text-right"><?= $ksh($m['amount']); ?><?= $m['transaction_type'] === 'STK_PUSH_TEST' ? ' <small class="text-muted">(test)</small>' : ''; ?></td>
                                <td><?= esc($m['transaction_id'] ?: '-'); ?></td>
                                <td>
                                    <?= esc($mpesaStatus[$m['status']] ?? ucfirst((string) $m['status'])); ?>
                                    <?php if (in_array($m['status'], ['failed', 'reversed'], true) && ! empty($m['result_desc'])) : ?>
                                        <br><small class="text-muted"><?= esc($m['result_desc']); ?></small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    if (window.jQuery && jQuery.fn.DataTable) jQuery('#kbm-mpesa').DataTable({ pageLength: 10, order: [[0, 'desc']] });
                });
            </script>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection(); ?>
