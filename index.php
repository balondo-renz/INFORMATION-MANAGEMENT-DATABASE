<?php
/** Dashboard: today's numbers, stock alerts and the latest visits. */
require_once __DIR__ . '/bootstrap.php';

$visitsToday = db_one("SELECT COUNT(*) AS N FROM VISIT WHERE TRUNC(Visit_Date) = TRUNC(SYSDATE)");
$visitsMonth = db_one("SELECT COUNT(*) AS N FROM VISIT WHERE TRUNC(Visit_Date, 'MM') = TRUNC(SYSDATE, 'MM')");
$pending     = request_items_pending();
$medicines   = inventory_overview();

$needAttention = array();
foreach ($medicines as $m) {
    if ($m['STOCK_STATUS'] !== 'ok' || $m['EXPIRING_SOON'] || $m['EXPIRED'] > 0) {
        $needAttention[] = $m;
    }
}
$lowCount = 0;
foreach ($medicines as $m) {
    if ($m['STOCK_STATUS'] !== 'ok') {
        $lowCount++;
    }
}

render_header('Dashboard', 'index');
?>
<div class="stats">
    <div class="stat"><b><?php echo (int) $visitsToday['N']; ?></b><span>Visits today</span></div>
    <div class="stat"><b><?php echo (int) $visitsMonth['N']; ?></b><span>Visits this month</span></div>
    <div class="stat<?php echo $pending ? ' warn' : ''; ?>"><b><?php echo count($pending); ?></b><span>Medicine items waiting to be dispensed</span></div>
    <div class="stat<?php echo $lowCount ? ' bad' : ''; ?>"><b><?php echo $lowCount; ?></b><span>Medicines low or out of stock</span></div>
</div>

<div class="panel">
    <h2>Stock needing attention</h2>
    <?php if (!$needAttention): ?>
        <p class="empty">Every medicine has enough unexpired stock.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <tr><th>Medicine</th><th class="num">Usable stock</th><th>Next expiry</th><th>Alert</th></tr>
            <?php foreach ($needAttention as $m): ?>
                <tr>
                    <td><?php echo h($m['MEDICINE_NAME']); ?></td>
                    <td class="num"><?php echo (int) $m['USABLE']; ?></td>
                    <td><?php echo h(format_date($m['NEXT_EXPIRY'])); ?></td>
                    <td>
                        <?php if ($m['STOCK_STATUS'] === 'out') echo badge('Out of stock', 'bad'); ?>
                        <?php if ($m['STOCK_STATUS'] === 'low') echo badge('Low stock', 'warn'); ?>
                        <?php if ($m['EXPIRING_SOON']) echo badge('Expiring soon', 'warn'); ?>
                        <?php if ($m['EXPIRED'] > 0) echo badge($m['EXPIRED'] . ' expired unit(s)', 'bad'); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table></div>
    <?php endif; ?>
</div>

<div class="panel">
    <h2>Latest visits <span class="hint"><br>Latest 10 visits</span></h2>
    <?php $recent = visit_recent(10); ?>
    <?php if (!$recent): ?>
        <p class="empty">No visits recorded yet. <a href="visit_new.php">Record the first visit.</a></p>
    <?php else: ?>
        <div class="table-wrap latest-visits-scroll"><table>
            <tr><th>Date</th><th>Patient</th><th>Concern</th><th>Type</th></tr>
            <?php foreach ($recent as $v): ?>
                <tr>
                    <td><?php echo h(format_date($v['VISIT_DATE'])); ?><br><span class="hint"><?php echo h(format_time($v['VISIT_TIME'])); ?></span></td>
                    <td><a href="visit_view.php?id=<?php echo (int) $v['VISIT_ID']; ?>"><?php echo h($v['PATIENT']); ?></a></td>
                    <td><?php echo h($v['CONCERN']); ?></td>
                    <td><?php foreach (visit_type_labels($v) as $label) echo badge($label, 'info'); ?></td>
                </tr>
            <?php endforeach; ?>
        </table></div>
    <?php endif; ?>
</div>
<?php render_footer(); ?>
