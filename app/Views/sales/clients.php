<?= $this->extend('dashboard_layout'); ?>

<?= $this->section('content'); ?>
<?php /** Sales > Clients (SalesController::clients). $reps is filled for clients.view_all only. */
$all = can('clients.view_all'); ?>
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <h1 class="h3 mb-0 text-gray-800"><?= esc($title); ?></h1>
        <a href="<?= base_url('sales/clients/add'); ?>" class="btn btn-primary btn-sm">Add client</a>
    </div>
    <p class="small text-muted mb-3"><?= $all ? 'Every customer. Choose who in sales looks after each one.' : 'The clients you look after. Open one to see their jobs or create a new one.'; ?></p>

    <?= $this->include('partials/admin_messages'); ?>

    <div class="content bg-white p-2 rounded shadow-sm mb-4">
        <?php if (empty($clients)) : ?>
            <p class="text-center text-muted py-4 mb-0">You have no clients yet. Add one, or ask an admin to assign existing customers to you.</p>
        <?php else : ?>
            <div class="table-responsive p-2">
                <table id="kbm" class="table table-hover table-bordered staff-finance">
                    <thead class="thead-light">
                        <tr>
                            <th>Client</th>
                            <th>Contact</th>
                            <th class="text-right">Jobs</th>
                            <th class="text-right">Owes (KSh)</th>
                            <?php if ($all) : ?><th data-orderable="false">Salesperson</th><?php endif; ?>
                            <th data-orderable="false"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clients as $c) : ?>
                            <tr>
                                <td><?= esc($c['company'] ?: $c['username']); ?><br><small class="text-muted"><?= esc($c['username']); ?></small></td>
                                <td><?= esc($c['phone'] ?? ''); ?><br><small class="text-muted"><?= esc($c['email']); ?></small></td>
                                <td class="text-right"><?= (int) $c['job_count']; ?></td>
                                <td class="text-right <?= $c['owed'] > 0 ? 'staff-owing' : ''; ?>" data-order="<?= esc($c['owed'], 'attr'); ?>"><?= $c['owed'] > 0 ? number_format((float) $c['owed'], 2) : '-'; ?></td>
                                <?php if ($all) : ?>
                                <td>
                                    <form method="post" action="<?= base_url('sales/clients/' . (int) $c['id'] . '/assign'); ?>" class="form-inline flex-nowrap">
                                        <?= csrf_field(); ?>
                                        <select name="sales_rep_id" class="form-control form-control-sm mr-1" aria-label="Salesperson for <?= esc($c['company'] ?: $c['username'], 'attr'); ?>">
                                            <option value="0">Nobody</option>
                                            <?php foreach ($reps as $r) : ?>
                                                <option value="<?= (int) $r['id']; ?>" <?= (int) $c['sales_rep_id'] === (int) $r['id'] ? 'selected' : ''; ?>><?= esc($r['username']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-outline-secondary btn-sm">Save</button>
                                    </form>
                                </td>
                                <?php endif; ?>
                                <td class="text-nowrap"><a class="btn btn-primary btn-sm" href="<?= base_url('sales/clients/' . (int) $c['id']); ?>">Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection(); ?>
