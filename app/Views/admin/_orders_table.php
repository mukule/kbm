<?php
/**
 * Placed orders table, shared by the admin (Orders) and production dashboards.
 * Rows are loaded page by page from Home::ordersData (GET orders/data): paging,
 * search, sorting and the filters run on the server. Click an order to open it.
 * $ordersScope 'production' lists confirmed orders only (no Status filter);
 * 'review' (Operations) and 'finance' list orders awaiting confirmation first; 'finance' adds what is owed.
 */
$ordersScope = $ordersScope ?? '';
$production  = $ordersScope === 'production';
?>
<div class="p-2">
    <div class="d-flex flex-wrap align-items-end mb-2 orders-filters">
        <?php if (! $production): ?>
        <div class="form-group mb-2 mr-3">
            <label for="orders-status" class="small text-muted mb-1">Status</label>
            <select id="orders-status" class="form-control form-control-sm">
                <option value="">All</option>
                <option value="review">Awaiting confirmation</option>
                <option value="on_hold">On hold</option>
                <option value="rejected">Rejected</option>
                <option value="confirmed">Confirmed</option>
            </select>
        </div>
        <?php endif; ?>
        <div class="form-group mb-2 mr-3">
            <label for="orders-payment" class="small text-muted mb-1">Payment</label>
            <select id="orders-payment" class="form-control form-control-sm">
                <option value="">All</option>
                <option value="part">Part paid</option>
                <option value="paid">Paid</option>
            </select>
        </div>
        <div class="form-group mb-2">
            <label for="orders-stage" class="small text-muted mb-1">Production</label>
            <select id="orders-stage" class="form-control form-control-sm">
                <option value="">All</option>
                <option value="waiting"><?= $production ? 'Queued' : 'Queued / not started'; ?></option>
                <option value="production">In production</option>
                <option value="complete">Complete</option>
            </select>
        </div>
    </div>

    <div class="table-responsive">
        <table id="orders-table" class="table table-hover table-bordered staff-orders w-100"
               data-url="<?= base_url('orders/data'); ?>" data-scope="<?= esc($ordersScope, 'attr'); ?>">
            <thead class="thead-light">
                <tr>
                    <th>Order</th>
                    <th>Ref</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th style="min-width: 12rem;">Production</th>
                    <th>Date</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<script>
// The layout loads jQuery and DataTables after the page content, so wait for them.
document.addEventListener('DOMContentLoaded', function () {
    var el      = document.getElementById('orders-table');
    var payment = document.getElementById('orders-payment');
    var stage   = document.getElementById('orders-stage');
    var status  = document.getElementById('orders-status');

    DataTable.ext.errMode = 'none';

    var table = new DataTable(el, {
        serverSide: true,
        processing: true,
        searchDelay: 400,
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: ['finance', 'review'].includes(el.dataset.scope) ? [[2, 'asc']] : [[5, 'desc']],
        ajax: {
            url: el.dataset.url,
            data: function (d) {
                d.payment = payment.value;
                d.stage   = stage.value;
                d.status  = status ? status.value : '';
                d.scope   = el.dataset.scope;
            }
        },
        columns: [null, null, null, null, null, null],
        language: {
            searchPlaceholder: 'Order, ref or customer',
            emptyTable: el.dataset.scope === 'production'
                ? 'No confirmed orders yet. An order comes here once staff confirm it.'
                : 'No orders yet. A job becomes an order once its invoice is paid (in part or in full).',
            zeroRecords: 'No orders match.',
            processing: 'Loading…'
        }
    });

    // Session ended or access removed: reload, which leads to the login page.
    table.on('dt-error', function (e, settings, techNote, message) {
        var xhr = settings.jqXHR;
        if (xhr && (xhr.status === 401 || xhr.status === 403)) {
            window.location.reload();
        } else {
            console.error(message);
        }
    });

    [payment, stage, status].filter(Boolean).forEach(function (s) {
        s.addEventListener('change', function () { table.ajax.reload(); });
    });
});
</script>
