<?php
/** Priced accessories table ($accessories from JobAccessories::lines), for customer (Bootstrap 5) and staff (Bootstrap 4) pages. */
$accKsh = static fn ($v) => number_format((float) $v, 2);
?>
<div class="table-responsive">
    <table class="table table-sm cl-table mb-0 bg-white <?= esc($accClass ?? '', 'attr'); ?>">
        <thead class="thead-light">
            <tr>
                <th>Accessory</th>
                <th class="text-end text-right">Qty</th>
                <th class="text-end text-right">Price</th>
                <th class="text-end text-right">Discount</th>
                <th class="text-end text-right">Amount (KSh)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($accessories as $a) : ?>
                <tr>
                    <td><?= esc($a['name']); ?> <small class="text-muted"><?= esc($a['category']); ?></small><?= ! $a['sold'] ? ' <span class="text-danger small">No longer sold</span>' : ''; ?></td>
                    <td class="text-end text-right text-nowrap"><?= esc(\App\Libraries\JobAccessories::quantity($a['quantity'], $a['unit'])); ?></td>
                    <td class="text-end text-right"><?= $accKsh($a['price']); ?></td>
                    <td class="text-end text-right"><?= $a['discount'] > 0 ? esc(\App\Libraries\LayoutSheet::num($a['discount'])) . '% (' . $accKsh($a['discount_amount']) . ')' : '-'; ?></td>
                    <td class="text-end text-right"><?= $accKsh($a['total']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
