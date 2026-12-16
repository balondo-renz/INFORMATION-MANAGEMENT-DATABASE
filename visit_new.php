<?php
/** Record a clinic visit together with the records for each visit type. */
require_once __DIR__ . '/bootstrap.php';

$errors = array();
$old = visit_defaults();

if (is_post()) {
    csrf_verify();
    $old = visit_input_from_post();
    $errors = visit_validate($old);

    if (!$errors) {
        try {
            $visitId = visit_create($old);
            flash_set('success', 'Visit #' . $visitId . ' was recorded.');
            redirect('visit_view.php?id=' . $visitId);
        } catch (Exception $e) {
            $errors[] = 'The visit could not be saved: ' . $e->getMessage();
        }
    }
}

$persons       = lookup_persons();
$practitioners = lookup_practitioners();
$students      = lookup_students();
$medicines     = lookup_medicines();
$treatmentTypes = lookup_treatment_types();

function medicine_options_html($medicines, $selected = '')
{
    $html = '<option value="">Choose a medicine</option>';

    foreach ($medicines as $medicine) {
        $isSelected = (string) $selected === (string) $medicine['MEDICINE_ID'];

        $html .= '<option value="' . h($medicine['MEDICINE_ID']) . '"';
        $html .= ' data-stock="' . (int) $medicine['AVAILABLE_STOCK'] . '"';
        $html .= $isSelected ? ' selected' : '';
        $html .= '>' . h($medicine['MEDICINE_NAME']) . '</option>';
    }

    return $html;
}

// Always show at least three request rows.
$items = $old['items'];
while (count($items) < 1) {
    $items[] = array('medicine_id' => '', 'qty' => '');
}

render_header('Record a visit', 'visit_new');
render_errors($errors);
?>
<form method="post" action="visit_new.php">
    <?php echo csrf_field(); ?>

    <!-- Who and when -->
    <div class="panel">
        <h2>Visit details</h2>
        <div class="grid">
            <div class="span-all">
                <label for="person_id">Patient</label>
                <select id="person_id" name="person_id" required>
                    <?php echo options_html($persons, 'PERSON_ID', 'LABEL', $old['person_id'], 'Choose the patient'); ?>
                </select>
            </div>
            <div>
                <label for="visit_date">Date</label>
                <input type="date" id="visit_date" name="visit_date" value="<?php echo h($old['visit_date']); ?>" max="<?php echo h(date('Y-m-d')); ?>" required>
            </div>
            <div>
                <label for="visit_time">Time</label>
                <input type="time" id="visit_time" name="visit_time" value="<?php echo h($old['visit_time']); ?>" required>
            </div>
            <div class="span-all">
                <label for="concern">Concern</label>
                <input type="text" id="concern" name="concern" maxlength="500" value="<?php echo h($old['concern']); ?>" required>
            </div>
            <div class="span-all">
                <label for="practitioner_id">Attending practitioner</label>
                <select id="practitioner_id" name="practitioner_id">
                    <?php echo options_html($practitioners, 'EMPLOYEE_ID', 'LABEL', $old['practitioner_id'], 'Choose the practitioner'); ?>
                </select>
            </div>
        </div>
    </div>

    <!-- What kind of visit -->
    <div class="panel">
        <h2>Visit type</h2>
        <p class="hint">Tick every type that applies; a form section opens for each one.</p>
        <div class="check-row">
            <?php foreach (visit_type_columns() as $key => $type): ?>
                <label>
                    <input type="checkbox" name="types[]" value="<?php echo h($key); ?>"<?php echo in_array($key, $old['types'], true) ? ' checked' : ''; ?>>
                    <?php echo h($type['label']); ?>
                </label>
            <?php endforeach; ?>
            <label>
                <input type="checkbox" name="early_dismissed"<?php echo $old['early_dismissed'] ? ' checked' : ''; ?>>
                Sent home early
            </label>
        </div>
    </div>

    <!-- Consultation -->
    <div class="panel" data-section="consultation">
        <h2>Consultation</h2>
        <div class="grid">
            <div class="span-all">
                <label for="diagnoses">Diagnosis <span class="hint">(one per line)</span></label>
                <textarea id="diagnoses" name="diagnoses"><?php echo h(implode("\n", $old['diagnoses'])); ?></textarea>
            </div>
            <div class="span-all">
                <label for="notes">Practitioner notes</label>
                <textarea id="notes" name="notes" maxlength="1000"><?php echo h($old['notes']); ?></textarea>
            </div>
        </div>
    </div>

    <!-- Medicine request -->
    <div class="panel" data-section="medicine_request">
        <h2>Medicine request</h2>
    
        <p class="hint">
            Add another medicine if needed. The request stays pending until it is dispensed by a medical practitioner.
            If the requested quantity exceeds the available stock, the available quantity will be provided.
            The remaining quantity will be dispensed once the medicine is restocked.
        </p>
    
        <div id="medicine-items">
            <?php foreach ($items as $item): ?>
                <div class="item-row">
                    <select name="req_medicine[]" aria-label="Medicine">
                        <?php echo medicine_options_html($medicines, $item['medicine_id']); ?>
                    </select>
    
                    <input
                        type="number"
                        name="req_qty[]"
                        min="1"
                        max="999999"
                        placeholder="Qty"
                        aria-label="Quantity"
                        value="<?php echo h($item['qty']); ?>"
                    >
                </div>
            <?php endforeach; ?>
        </div>
    
        <button type="button" class="btn btn-quiet" id="add-medicine">
            + Add Another Medicine
        </button>
    </div>

    <!-- First aid -->
    <div class="panel" data-section="first_aid">
        <h2>First aid</h2>
        <div class="grid">
            <div>
                <label for="fa_injury">Injury type</label>
                <input type="text" id="fa_injury" name="fa_injury" maxlength="100" value="<?php echo h($old['fa_injury']); ?>">
            </div>
            <div>
                <label for="fa_conscious">Consciousness</label>
                <select id="fa_conscious" name="fa_conscious">
                    <?php foreach (array('Alert', 'Verbal', 'Pain', 'Unresponsive') as $level): ?>
                        <option<?php echo $old['fa_conscious'] === $level ? ' selected' : ''; ?>><?php echo h($level); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="span-all">
                <label for="fa_desc">What happened</label>
                <textarea id="fa_desc" name="fa_desc" maxlength="500"><?php echo h($old['fa_desc']); ?></textarea>
            </div>
            <div class="span-all">
                <label for="fa_student">Student volunteer <span class="hint">(optional)</span></label>
                <select id="fa_student" name="fa_student">
                    <?php echo options_html($students, 'STUDENT_ID', 'LABEL', $old['fa_student'], 'None'); ?>
                </select>
            </div>
        </div>
    </div>

    <!-- Routine check -->
    <div class="panel" data-section="routine_check">
        <h2>Routine check</h2>
        <div class="grid">
            <div><label for="rc_sys">Systolic <span class="hint">mmHg</span></label>
                <input type="number" id="rc_sys" name="rc_sys" min="0" max="999" value="<?php echo h($old['rc_sys']); ?>"></div>
            <div><label for="rc_dia">Diastolic <span class="hint">mmHg</span></label>
                <input type="number" id="rc_dia" name="rc_dia" min="0" max="999" value="<?php echo h($old['rc_dia']); ?>"></div>
            <div><label for="rc_temp">Temperature <span class="hint">&deg;C</span></label>
                <input type="number" id="rc_temp" name="rc_temp" min="30" max="45" step="0.1" value="<?php echo h($old['rc_temp']); ?>"></div>
            <div><label for="rc_pulse">Pulse rate <span class="hint">bpm</span></label>
                <input type="number" id="rc_pulse" name="rc_pulse" min="0" max="999" value="<?php echo h($old['rc_pulse']); ?>"></div>
            <div><label for="rc_resp">Respiratory rate <span class="hint">per min</span></label>
                <input type="number" id="rc_resp" name="rc_resp" min="0" max="999" value="<?php echo h($old['rc_resp']); ?>"></div>
            <div class="span-all"><label for="rc_remarks">Remarks</label>
                <input type="text" id="rc_remarks" name="rc_remarks" maxlength="500" value="<?php echo h($old['rc_remarks']); ?>"></div>
        </div>
    </div>

    <!-- Treatment (optional, any visit type) -->
    <div class="panel">
        <h2>Treatment given <span class="hint">(optional)</span></h2>
        <div class="grid">
            <div>
                <label for="tr_type">Treatment</label>
                <select id="tr_type" name="tr_type">
                    <?php echo options_html($treatmentTypes, 'TREATMENTTYPE_ID', 'TREATMENTTYPE_NAME', $old['tr_type'], 'None'); ?>
                </select>
            </div>
            <div class="span-all">
                <label for="tr_desc">Details <span class="hint">(Required when there's a treatment)</span></label>
                <input type="text" id="tr_desc" name="tr_desc" maxlength="500" value="<?php echo h($old['tr_desc']); ?>">
            </div>
        </div>
    </div>

    <div class="actions">
        <button type="submit" class="btn">Save visit</button>
        <a class="btn btn-quiet" href="visits.php">Cancel</a>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const medicineItems = document.getElementById('medicine-items');
    const addMedicineButton = document.getElementById('add-medicine');

    // Update the quantity placeholder based on the selected medicine.
    function updateQuantityPlaceholder(row) {
        const medicineSelect = row.querySelector('select[name="req_medicine[]"]');
        const quantityInput = row.querySelector('input[name="req_qty[]"]');

        const selectedOption = medicineSelect.options[medicineSelect.selectedIndex];

        if (medicineSelect.value !== '') {
            const availableStock = selectedOption.getAttribute('data-stock');
            quantityInput.placeholder = 'Avl: ' + availableStock;
        } else {
            quantityInput.placeholder = 'Qty';
        }
    }

    // Update placeholders for existing medicine rows.
    medicineItems.querySelectorAll('.item-row').forEach(function (row) {
        updateQuantityPlaceholder(row);
    });

    // Detect when a medicine is selected or changed.
    medicineItems.addEventListener('change', function (event) {
        if (event.target.matches('select[name="req_medicine[]"]')) {
            updateQuantityPlaceholder(event.target.closest('.item-row'));
        }
    });

    // Add another medicine row.
    addMedicineButton.addEventListener('click', function () {
        const newRow = document.createElement('div');

        newRow.className = 'item-row';

        newRow.innerHTML = `
            <select name="req_medicine[]" aria-label="Medicine">
                <?php echo str_replace(array("\r", "\n"), '', medicine_options_html($medicines)); ?>
            </select>

            <input
                type="number"
                name="req_qty[]"
                min="1"
                max="999999"
                placeholder="Qty"
                aria-label="Quantity"
            >

            <button type="button" class="btn btn-quiet remove-medicine">
                Remove
            </button>
        `;

        medicineItems.appendChild(newRow);
    });

    // Remove additional medicine rows.
    medicineItems.addEventListener('click', function (event) {
        const removeButton = event.target.closest('.remove-medicine');

        if (removeButton) {
            const rows = medicineItems.querySelectorAll('.item-row');
        
            if (rows.length > 1) {
                removeButton.closest('.item-row').remove();
            }
        }
    });
});
</script>

<?php render_footer(); ?>
