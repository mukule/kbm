<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php
/**
 * Finance > Invoices (Home::finance): part paid and paid invoices, with what is owed.
 * To record a cash / bank payment, open the invoice and use "Record a payment".
 */
$ksh = fn ($v) => number_format((float) $v, 2);
$invoiceStatus = [
    'partially_paid' => 'Part paid',
    'paid'           => 'Paid',
];
?>
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <h1 class="h3 mb-0 text-gray-800"><?= esc($title); ?></h1>
        <a href="<?= base_url('finance/mpesa'); ?>" class="btn btn-outline-secondary btn-sm">M-Pesa requests</a>
    </div>
    <p class="small text-muted mb-3">Invoices paid in part or in full, and what is still owed. Unpaid invoices are not listed.</p>

    <?= $this->include('partials/admin_messages'); ?>

    <div class="row mb-3">
        <div class="col-sm-4 mb-2"><div class="staff-stat"><div class="label">Invoices</div><div class="value"><?= (int) $summary['count']; ?></div></div></div>
        <div class="col-sm-4 mb-2"><div class="staff-stat"><div class="label">Received</div><div class="value">KSh <?= $ksh($summary['paid']); ?></div></div></div>
        <div class="col-sm-4 mb-2"><div class="staff-stat"><div class="label">Still owed</div><div class="value <?= $summary['owed'] > 0 ? 'is-owing' : ''; ?>">KSh <?= $ksh($summary['owed']); ?></div></div></div>
    </div>

    <?php if (can('invoices.record_payment')) : ?>
    <form method="get" action="<?= base_url('finance/find-invoice'); ?>" class="form-inline mb-3">
        <label for="find-invoice" class="small text-muted mr-2">First cash or bank payment? Find the unpaid invoice:</label>
        <div class="input-group input-group-sm">
            <input type="text" id="find-invoice" name="number" class="form-control" maxlength="50" required placeholder="Invoice number">
            <div class="input-group-append"><button type="submit" class="btn btn-outline-secondary">Open</button></div>
        </div>
    </form>
    <?php endif; ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-4">
        <?php if (empty($invoices)) : ?>
            <p class="text-center text-muted py-4 mb-0">No paid or part paid invoices yet.</p>
        <?php else : ?>
            <div class="table-responsive p-2">
                <table id="kbm" class="table table-hover table-bordered staff-finance" data-order='[[0,"desc"]]'>
                    <thead class="thead-light">
                        <tr>
                            <th>Invoice</th>
                            <th>Job</th>
                            <th>Customer</th>
                            <th class="text-right">Total</th>
                            <th class="text-right">Paid</th>
                            <th class="text-right">Balance</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoices as $i) :
                            $balance = max(0, (float) $i['total_amount'] - (float) $i['amount_paid']);
                        ?>
                            <tr>
                                <td data-order="<?= esc(strtotime((string) $i['created_at']), 'attr'); ?>">
                                    <span class="text-nowrap"><?= esc($i['invoice_number']); ?></span><br>
                                    <small class="text-muted"><?= esc(date('j M Y', strtotime((string) $i['created_at']))); ?></small>
                                </td>
                                <td><?= esc($i['job_name']); ?><?= ! empty($i['ref_number']) ? '<br><small class="text-muted">Ref #' . esc($i['ref_number']) . '</small>' : ''; ?></td>
                                <td><?= esc(trim((string) $i['bill_name']) ?: (trim((string) $i['company']) ?: (string) $i['username'])); ?></td>
                                <td class="text-right" data-order="<?= esc($i['total_amount'], 'attr'); ?>"><?= $ksh($i['total_amount']); ?></td>
                                <td class="text-right" data-order="<?= esc($i['amount_paid'], 'attr'); ?>"><?= $ksh($i['amount_paid']); ?></td>
                                <td class="text-right <?= $balance > 0 ? 'staff-owing' : ''; ?>" data-order="<?= esc($balance, 'attr'); ?>"><?= $ksh($balance); ?></td>
                                <td><?= esc($invoiceStatus[$i['status']] ?? ucfirst((string) $i['status'])); ?></td>
                                <td class="text-nowrap">
                                    <a class="btn btn-primary btn-sm" href="<?= base_url('finance/invoice/' . esc($i['slug'], 'url')); ?>"><?= $balance > 0 && can('invoices.record_payment') ? 'Open / record payment' : 'Open'; ?></a>
                                    <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('invoices/generate_invoice/' . esc($i['slug'], 'url')); ?>" title="Download PDF">PDF</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection(); ?>
