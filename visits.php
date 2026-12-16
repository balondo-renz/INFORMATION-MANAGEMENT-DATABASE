<?php
/** Visit log: search by patient / concern, date range and visit type. */
require_once __DIR__ . '/bootstrap.php';

$filters = array(
    'q'    => clean($_GET, 'q'),
    'from' => clean($_GET, 'from'),
    'to'   => clean($_GET, 'to'),
    'type' => clean($_GET, 'type'),
);
$visits = visit_search($filters);

render_header('Visit log', 'visits');
?>
<form method="get" class="panel filters">
    <div><label for="q">Patient or concern</label>
        <input type="text" id="q" name="q" value="<?php echo h($filters['q']); ?>"></div>
    <div><label for="from">From</label>
        <input type="date" id="from" name="from" value="<?php echo h($filters['from']); ?>"></div>
    <div><label for="to">To</label>
        <input type="date" id="to" name="to" value="<?php echo h($filters['to']); ?>"></div>
    <div><label for="type">Visit type</label>
        <select id="type" name="type">
            <option value="">All types</option>
            <?php foreach (visit_type_columns() as $key => $type): ?>
                <option value="<?php echo h($key); ?>"<?php echo $filters['type'] === $key ? ' selected' : ''; ?>><?php echo h($type['label']); ?></option>
            <?php endforeach; ?>
        </select></div>
    <button class="btn" type="submit">Search</button>
</form>

<div class="panel">
    <?php if (!$visits): ?>
        <p class="empty">No visits match these filters.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <tr><th>Date</th><th>Patient</th><th>Concern</th><th>Type</th><th></th></tr>
            <?php foreach ($visits as $v): ?>
                <tr>
                    <td><?php echo h(format_date($v['VISIT_DATE'])); ?><br><span class="hint"><?php echo h(format_time($v['VISIT_TIME'])); ?></span></td>
                    <td><?php echo h($v['PATIENT']); ?><br><span class="hint"><?php echo h($v['PERSON_TYPE']); ?></span></td>
                    <td><?php echo h($v['CONCERN']); ?></td>
                    <td>
                        <?php foreach (visit_type_labels($v) as $label) echo badge($label, 'info'); ?>
                        <?php if (is_yes($v['WAS_EARLYDISMISSED'])) echo badge('Sent home', 'warn'); ?>
                    </td>
                    <td><a class="btn btn-quiet btn-small" href="visit_view.php?id=<?php echo (int) $v['VISIT_ID']; ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
        </table></div>
        <p class="hint">Showing up to 200 of the most recent matching visits.</p>
    <?php endif; ?>
</div>
<?php render_footer(); ?>
