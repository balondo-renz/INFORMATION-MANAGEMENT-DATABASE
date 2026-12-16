<?php
/** One visit with everything recorded under it. */
require_once __DIR__ . '/bootstrap.php';

$visit = visit_get(clean($_GET, 'id'));
if (!$visit) {
    flash_set('error', 'That visit does not exist.');
    redirect('visits.php');
}

render_header('Visit #' . $visit['VISIT_ID'], 'visits');
?>
<div class="panel panel-accent">
    <dl class="facts">
        <dt>Patient</dt><dd>
            <?php if ($visit['PERSON_TYPE'] === 'Student'): ?>
                <strong><a href="student_view.php?id=<?php echo (int) $visit['PERSON_ID']; ?>"><?php echo h($visit['PATIENT']); ?></a></strong>
            <?php else: ?>
                <strong><?php echo h($visit['PATIENT']); ?></strong>
            <?php endif; ?>
            (<?php echo h($visit['PERSON_TYPE']); ?>)</dd>
        <dt>Date and time</dt><dd><?php echo h(format_date($visit['VISIT_DATE']) . ', ' . format_time($visit['VISIT_TIME'])); ?></dd>
        <dt>Concern</dt><dd><?php echo h($visit['CONCERN']); ?></dd>
        <dt>Visit type</dt>
        <dd>
            <?php foreach (visit_type_labels($visit) as $label) echo badge($label, 'info'); ?>
            <?php if (is_yes($visit['WAS_EARLYDISMISSED'])) echo badge('Sent home early', 'warn'); ?>
        </dd>
        <dt>Known allergies</dt>
        <dd>
            <?php if ($visit['ALLERGIES']): ?>
                <?php foreach ($visit['ALLERGIES'] as $a) echo badge($a['ALLERGY'], 'bad'); ?>
            <?php else: ?>
                <span class="hint">None on record</span>
            <?php endif; ?>
        </dd>
    </dl>
</div>

<?php if ($visit['CONSULTATION']): $c = $visit['CONSULTATION']; ?>
<div class="panel">
    <h2>Consultation</h2>
    <dl class="facts">
        <dt>Practitioner</dt><dd><?php echo h($c['PRACTITIONER']); ?></dd>
        <dt>Diagnosis</dt>
        <dd><?php echo $visit['DIAGNOSES'] ? h(implode('; ', array_map(function ($d) { return $d['DIAGNOSIS']; }, $visit['DIAGNOSES']))) : '<span class="hint">None recorded</span>'; ?></dd>
        <dt>Notes</dt><dd><?php echo h($c['PRACTITIONER_NOTES']); ?></dd>
    </dl>
</div>
<?php endif; ?>

<?php if ($visit['FIRST_AID']): $f = $visit['FIRST_AID']; ?>
<div class="panel">
    <h2>First aid</h2>
    <dl class="facts">
        <dt>Injury</dt><dd><?php echo h($f['INJURY_TYPE']); ?></dd>
        <dt>What happened</dt><dd><?php echo h($f['INCIDENT_DESCRIPTION']); ?></dd>
        <dt>Consciousness</dt><dd><?php echo h($f['CONSCIOUSNESS_STATUS']); ?></dd>
        <dt>Attended by</dt><dd><?php echo h($f['PRACTITIONER']); ?></dd>
        <dt>Student volunteer</dt><dd><?php echo $f['VOLUNTEER'] ? h($f['VOLUNTEER']) : '<span class="hint">None</span>'; ?></dd>
    </dl>
</div>
<?php endif; ?>

<?php if ($visit['ROUTINE_CHECK']): $r = $visit['ROUTINE_CHECK']; ?>
<div class="panel">
    <h2>Routine check</h2>
    <dl class="facts">
        <dt>Blood pressure</dt><dd><?php echo ($r['SYSTOLIC'] !== null && $r['DIASTOLIC'] !== null) ? h($r['SYSTOLIC'] . '/' . $r['DIASTOLIC'] . ' mmHg') : '-'; ?></dd>
        <dt>Temperature</dt><dd><?php echo $r['TEMPERATURE'] !== null ? h($r['TEMPERATURE'] . ' °C') : '-'; ?></dd>
        <dt>Pulse rate</dt><dd><?php echo $r['PULSE_RATE'] !== null ? h($r['PULSE_RATE'] . ' bpm') : '-'; ?></dd>
        <dt>Respiratory rate</dt><dd><?php echo $r['RESPIRATORY_RATE'] !== null ? h($r['RESPIRATORY_RATE'] . ' /min') : '-'; ?></dd>
        <dt>Remarks</dt><dd><?php echo h($r['REMARKS']); ?></dd>
        <dt>Checked by</dt><dd><?php echo h($r['PRACTITIONER']); ?></dd>
    </dl>
</div>
<?php endif; ?>

<?php if ($visit['TREATMENTS']): ?>
<div class="panel">
    <h2>Treatment given</h2>
    <div class="table-wrap"><table>
        <tr><th>Treatment</th><th>Details</th><th>By</th></tr>
        <?php foreach ($visit['TREATMENTS'] as $t): ?>
            <tr><td><?php echo h($t['TREATMENTTYPE_NAME']); ?></td><td><?php echo h($t['TREATMENT_DESCRIPTION']); ?></td><td><?php echo h($t['PRACTITIONER']); ?></td></tr>
        <?php endforeach; ?>
    </table></div>
</div>
<?php endif; ?>

<?php if ($visit['MEDICINE_REQUEST']): ?>
<div class="panel">
    <h2>Medicine request
        <?php
        $status = $visit['MEDICINE_REQUEST']['REQUEST_STATUS'];
        echo badge($status, $status === 'Fulfilled' ? 'ok' : ($status === 'Denied' ? 'bad' : 'warn'));
        ?>
    </h2>
    <div class="table-wrap"><table>
        <tr><th>Medicine</th><th class="num">Requested</th><th class="num">Dispensed</th><th></th></tr>
        <?php foreach ($visit['REQUEST_ITEMS'] as $i): ?>
            <tr>
                <td><?php echo h($i['MEDICINE_NAME']); ?></td>
                <td class="num"><?php echo (int) $i['QUANTITY_REQUESTED']; ?></td>
                <td class="num"><?php echo (int) $i['DISPENSED']; ?></td>
                <td>
                    <?php if ($i['DISPENSED'] < $i['QUANTITY_REQUESTED'] && $status !== 'Denied'): ?>
                        <a class="btn btn-quiet btn-small" href="dispense.php?item=<?php echo (int) $i['REQUESTITEM_ID']; ?>">Dispense</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table></div>
</div>
<?php endif; ?>

<p><a href="visits.php">&larr; Back to the visit log</a></p>
<?php render_footer(); ?>
