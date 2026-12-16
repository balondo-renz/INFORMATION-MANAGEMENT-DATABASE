<?php
/** Medicine stock per medicine and per batch, with low-stock and expiry flags. */
require_once __DIR__ . '/bootstrap.php';

$medicines = inventory_overview();

render_header('Medicine stock', 'inventory');
?>
<p class="hint">Usable stock counts only batches that have not expired. Low stock means <?php echo (int) LOW_STOCK_THRESHOLD; ?> units or fewer; "expiring soon" means within <?php echo (int) EXPIRY_WARNING_DAYS; ?> days.</p>

<?php if (!$medicines): ?>
    <div class="panel"><p class="empty">No medicines have been added yet.</p></div>
<?php endif; ?>

<?php foreach ($medicines as $m): ?>
    <div class="panel">
        <h2>
            <?php echo h($m['MEDICINE_NAME']); ?>
            <span class="hint"><?php echo h($m['GENERIC_NAME']); ?></span>
        </h2>
        <p>
            <strong><?php echo (int) $m['USABLE']; ?></strong> usable unit(s)
            <?php if ($m['STOCK_STATUS'] === 'out') echo badge('Out of stock', 'bad'); ?>
            <?php if ($m['STOCK_STATUS'] === 'low') echo badge('Low stock', 'warn'); ?>
            <?php if ($m['STOCK_STATUS'] === 'ok')  echo badge('In stock', 'ok'); ?>
            <?php if ($m['EXPIRING_SOON']) echo badge('Expiring soon', 'warn'); ?>
        </p>

        <?php if (!$m['BATCHES']): ?>
            <p class="empty">No batches received yet.</p>
        <?php else: ?>
            <div class="table-wrap"><table>
                <tr><th>Batch</th><th>Expiry</th><th class="num">Received</th><th class="num">Remaining</th><th></th></tr>
                <?php foreach ($m['BATCHES'] as $b): ?>
                    <tr>
                        <td><?php echo h($b['BATCH_NUMBER']); ?></td>
                        <td><?php echo h(format_date($b['EXPIRY'])); ?></td>
                        <td class="num"><?php echo (int) $b['QUANTITY_RECEIVED']; ?></td>
                        <td class="num"><?php echo (int) $b['REMAINING']; ?></td>
                        <td>
                            <?php if ($b['EXPIRY_STATUS'] === 'expired') echo badge('Expired', 'bad'); ?>
                            <?php if ($b['EXPIRY_STATUS'] === 'soon')    echo badge('Expiring soon', 'warn'); ?>
                            <?php if ($b['EXPIRY_STATUS'] !== 'expired' && $b['REMAINING'] == 0) echo badge('Used up', 'neutral'); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table></div>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
<?php render_footer(); ?>
