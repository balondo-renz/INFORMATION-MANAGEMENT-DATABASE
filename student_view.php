<?php
/** One student's health profile. */
require_once __DIR__ . '/bootstrap.php';

$s = student_get(clean($_GET, 'id'));
if (!$s) {
    flash_set('error', 'That student does not exist.');
    redirect('students.php');
}
$fullName = trim($s['FIRSTNAME'] . ' ' . $s['MIDDLENAME'] . ' ' . $s['LASTNAME']);

/** Prints a list of values as badges, or a muted "None on record". */
function badges_or_none($items, $kind)
{
    if (!$items) {
        return '<span class="hint">None on record</span>';
    }
    $html = '';
    foreach ($items as $item) {
        $html .= badge($item, $kind);
    }
    return $html;
}

render_header($fullName, 'students');
?>
<div class="actions" style="margin: -8px 0 16px;">
    <a class="btn" href="student_form.php?id=<?php echo (int) $s['STUDENT_ID']; ?>">Update profile</a>
    <a class="btn btn-quiet" href="visit_new.php">Record a visit</a>
</div>

<div class="panel panel-accent">
    <h2>Student</h2>
    <dl class="facts">
        <dt>Grade and section</dt><dd><?php echo h($s['GRADE_LEVEL'] . ' - ' . $s['SECTION']); ?></dd>
        <dt>Sex</dt><dd><?php echo h($s['SEX']); ?></dd>
        <dt>Birthdate</dt><dd><?php echo h(format_date($s['BIRTHDATE'])); ?> (age <?php echo h($s['AGE']); ?>)</dd>
        <dt>Contact numbers</dt><dd><?php echo $s['CONTACTS'] ? h(implode(', ', $s['CONTACTS'])) : '<span class="hint">None on record</span>'; ?></dd>
    </dl>
</div>

<div class="panel">
    <h2>Nutritional status</h2>
    <?php if (!$s['NUTRITION']): ?>
        <p class="empty">No measurements yet. <a href="student_form.php?id=<?php echo (int) $s['STUDENT_ID']; ?>">Add one</a>.</p>
    <?php else: $n = $s['NUTRITION']; ?>
        <dl class="facts">
            <dt>Measured on</dt><dd><?php echo h(format_date($n['DATE_MEASURED'])); ?></dd>
            <dt>Weight</dt><dd><?php echo h(round($n['WEIGHT'], 1)); ?> kg</dd>
            <dt>Height</dt><dd><?php echo h(round($n['HEIGHT'] * 100)); ?> cm</dd>
            <dt>BMI</dt><dd><?php echo $n['BMI'] !== null ? h(round($n['BMI'], 1)) : '-'; ?></dd>
            <dt>Nutritional status</dt><dd><?php echo $n['NUTRITIONAL_STATUS'] !== null ? h($n['NUTRITIONAL_STATUS']) : '<span class="hint">Not assessed</span>'; ?></dd>
            <dt>Height-for-Age</dt><dd><?php echo $n['HFA'] !== null ? h($n['HFA']) : '<span class="hint">Not assessed</span>'; ?></dd>
        </dl>

        <?php if (count($s['NUTRITION_HISTORY'])): ?>
            <h3 style="margin-top: 16px;">Measurement history</h3>
            <div class="table-wrap"><table>
                <tr><th>Date</th><th class="num">Weight (kg)</th><th class="num">Height (cm)</th><th class="num">BMI</th><th>Status</th><th>HFA</th></tr>
                <?php foreach ($s['NUTRITION_HISTORY'] as $row): ?>
                    <tr>
                        <td><?php echo h(format_date($row['DATE_MEASURED'])); ?></td>
                        <td class="num"><?php echo h(round($row['WEIGHT'], 1)); ?></td>
                        <td class="num"><?php echo h(round($row['HEIGHT'] * 100)); ?></td>
                        <td class="num"><?php echo $row['BMI'] !== null ? h(round($row['BMI'], 1)) : '-'; ?></td>
                        <td><?php echo $row['NUTRITIONAL_STATUS'] !== null ? h($row['NUTRITIONAL_STATUS']) : '-'; ?></td>
                        <td><?php echo $row['HFA'] !== null ? h($row['HFA']) : '-'; ?></td>
                    </tr>
                <?php endforeach; ?>
            </table></div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="panel">
    <h2>Medical history</h2>
    <dl class="facts">
        <dt>Allergies</dt><dd><?php echo badges_or_none($s['ALLERGIES'], 'bad'); ?></dd>
        <dt>Current medication</dt><dd><?php echo badges_or_none($s['MEDICATIONS'], 'info'); ?></dd>
        <dt>Past conditions</dt><dd><?php echo badges_or_none($s['PAST'], 'neutral'); ?></dd>
    </dl>
</div>

<div class="panel">
    <h2>Guardian</h2>
    <?php if (!$s['GUARDIAN']): ?>
        <p class="empty">No guardian on record.</p>
    <?php else: $g = $s['GUARDIAN']; ?>
        <dl class="facts">
            <dt>Name</dt><dd><?php echo h(trim($g['FIRSTNAME'] . ' ' . $g['MIDDLENAME'] . ' ' . $g['LASTNAME'])); ?></dd>
            <dt>Relationship</dt><dd><?php echo h($g['RELATIONSHIP_TO_STUDENT']); ?></dd>
            <dt>Contact numbers</dt><dd><?php echo $s['GUARDIAN_CONTACTS'] ? h(implode(', ', $s['GUARDIAN_CONTACTS'])) : '<span class="hint">None on record</span>'; ?></dd>
            <?php if ($s['SHARED_WITH']): ?>
                <dt>Also guardian of</dt>
                <dd><?php foreach ($s['SHARED_WITH'] as $sibling): ?>
                    <a href="student_view.php?id=<?php echo (int) $sibling['STUDENT_ID']; ?>"><?php echo h($sibling['NAME']); ?></a>
                <?php endforeach; ?></dd>
            <?php endif; ?>
        </dl>
    <?php endif; ?>
</div>

<div class="panel">
    <h2>Recent clinic visits</h2>
    <?php if (!$s['VISITS']): ?>
        <p class="empty">No clinic visits yet.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <tr><th>Date</th><th>Concern</th><th></th></tr>
            <?php foreach ($s['VISITS'] as $v): ?>
                <tr>
                    <td><?php echo h(format_date($v['VISIT_DATE'])); ?></td>
                    <td><?php echo h($v['CONCERN']); ?></td>
                    <td><a class="btn btn-quiet btn-small" href="visit_view.php?id=<?php echo (int) $v['VISIT_ID']; ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
        </table></div>
    <?php endif; ?>
</div>

<p><a href="students.php">&larr; Back to student profiles</a></p>
<?php render_footer(); ?>
