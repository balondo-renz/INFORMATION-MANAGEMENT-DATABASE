<?php
/**
 * Dispense medicine.
 *   dispense.php            -> list of request items still owed
 *   dispense.php?item=ID    -> form to hand out one item from a chosen batch
 */
require_once __DIR__ . '/bootstrap.php';

$itemId = clean($_GET, 'item');

// ---------------------------------------------------------------- list view
if ($itemId === '') {
    $pending = request_items_pending();

    render_header('Dispense medicine', 'dispense');
    ?>
    <div class="panel">
        <?php if (!$pending): ?>
            <p class="empty">No medicine requests are waiting. <a href="visit_new.php">Record a visit</a> to create one.</p>
        <?php else: ?>
            <div class="table-wrap"><table>
                <tr><th>Visit date</th><th>Patient</th><th>Medicine</th><th class="num">Requested</th><th class="num">Still owed</th><th></th></tr>
                <?php foreach ($pending as $p): ?>
                    <tr>
                        <td><?php echo h(format_date($p['VISIT_DATE'])); ?></td>
                        <td><a href="visit_view.php?id=<?php echo (int) $p['VISIT_ID']; ?>"><?php echo h($p['PATIENT']); ?></a></td>
                        <td><?php echo h($p['MEDICINE_NAME']); ?></td>
                        <td class="num"><?php echo (int) $p['QUANTITY_REQUESTED']; ?></td>
                        <td class="num"><?php echo (int) $p['OUTSTANDING']; ?></td>
                        <td><a class="btn btn-small" href="dispense.php?item=<?php echo (int) $p['REQUESTITEM_ID']; ?>">Dispense</a></td>
                    </tr>
                <?php endforeach; ?>
            </table></div>
        <?php endif; ?>
    </div>
    <?php
    render_footer();
    exit;
}

// ---------------------------------------------------------------- form view
$item = request_item_get($itemId);
if (!$item || $item['OUTSTANDING'] <= 0 || $item['REQUEST_STATUS'] === 'Denied') {
    flash_set('error', 'That request item has nothing left to dispense.');
    redirect('dispense.php');
}

$errors = array();
$old = array(
    'batch_id' => '', 'qty' => (string) $item['OUTSTANDING'], 'practitioner_id' => '',
    'date' => date('Y-m-d'), 'time' => date('H:i'),
);

if (is_post()) {
    csrf_verify();
    $old = array(
        'batch_id'        => clean($_POST, 'batch_id'),
        'qty'             => clean($_POST, 'qty'),
        'practitioner_id' => clean($_POST, 'practitioner_id'),
        'date'            => clean($_POST, 'date'),
        'time'            => clean($_POST, 'time'),
    );
    $errors = dispense_validate($old);

    if (!$errors) {
        try {
            dispense_item($itemId, $old);
            flash_set('success', 'Dispensed ' . (int) $old['qty'] . ' x ' . $item['MEDICINE_NAME'] . ' to ' . $item['PATIENT'] . '.');
            redirect('visit_view.php?id=' . (int) $item['VISIT_ID']);
        } catch (UserError $e) {
            $errors[] = $e->getMessage();
        } catch (Exception $e) {
            $errors[] = 'The dispensing could not be saved: ' . $e->getMessage();
        }
    }
}

$batches       = batches_available($item['MEDICINE_ID']);
$practitioners = lookup_practitioners();

// Drop-down label shows expiry and what is left in each batch.
foreach ($batches as $i => $b) {
    $batches[$i]['LABEL'] = $b['BATCH_NUMBER'] . ' - expires ' . format_date($b['EXPIRY']) . ' - ' . (int) $b['REMAINING'] . ' left';
}

render_header('Dispense ' . $item['MEDICINE_NAME'], 'dispense');
render_errors($errors);
?>
<div class="panel panel-accent">
    <dl class="facts">
        <dt>Patient</dt><dd><?php echo h($item['PATIENT']); ?> (visit on <?php echo h(format_date($item['VISIT_DATE'])); ?>)</dd>
        <dt>Medicine</dt><dd><?php echo h($item['MEDICINE_NAME']); ?></dd>
        <dt>Requested</dt><dd><?php echo (int) $item['QUANTITY_REQUESTED']; ?>, already dispensed <?php echo (int) $item['DISPENSED']; ?>, <strong><?php echo (int) $item['OUTSTANDING']; ?> still owed</strong></dd>
    </dl>
</div>

<?php if (!$batches): ?>
    <div class="notice notice-warn">No unexpired batch of this medicine has stock. Receive a new batch before dispensing.</div>
    <p><a href="dispense.php">&larr; Back to the waiting list</a></p>
<?php else: ?>
    <form method="post" action="dispense.php?item=<?php echo (int) $itemId; ?>" class="panel">
        <?php echo csrf_field(); ?>
        <div class="grid">
            <div class="span-all">
                <label for="batch_id">Take from batch <span class="hint">(earliest expiry is listed first)</span></label>
                <select id="batch_id" name="batch_id" required>
                    <?php echo options_html($batches, 'BATCH_ID', 'LABEL', $old['batch_id'] !== '' ? $old['batch_id'] : $batches[0]['BATCH_ID']); ?>
                </select>
            </div>
            <div>
                <label for="qty">Quantity</label>
                <input type="number" id="qty" name="qty" min="1" max="<?php echo (int) $item['OUTSTANDING']; ?>" value="<?php echo h($old['qty']); ?>" required>
            </div>
            <div>
                <label for="practitioner_id">Dispensed by</label>
                <select id="practitioner_id" name="practitioner_id" required>
                    <?php echo options_html($practitioners, 'EMPLOYEE_ID', 'LABEL', $old['practitioner_id'], 'Choose who is dispensing'); ?>
                </select>
            </div>
            <div>
                <label for="date">Date</label>
                <input type="date" id="date" name="date" value="<?php echo h($old['date']); ?>" required>
            </div>
            <div>
                <label for="time">Time</label>
                <input type="time" id="time" name="time" value="<?php echo h($old['time']); ?>" required>
            </div>
        </div>
        <div class="actions">
            <button type="submit" class="btn">Confirm dispensing</button>
            <a class="btn btn-quiet" href="dispense.php">Cancel</a>
        </div>
    </form>
<?php endif; ?>
<?php render_footer(); ?>
