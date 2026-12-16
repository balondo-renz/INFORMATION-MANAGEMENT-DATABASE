<?php
/** Student health profiles: searchable list plus the grade-level census. */
require_once __DIR__ . '/bootstrap.php';

$filters = array('q' => clean($_GET, 'q'), 'grade' => clean($_GET, 'grade'));
$students = student_search($filters);
$census = student_census();

render_header('Student health profiles', 'students');
?>
<form method="get" class="panel filters" style="grid-template-columns: 2fr 1fr auto auto;">
    <div><label for="q">Student name</label>
        <input type="text" id="q" name="q" value="<?php echo h($filters['q']); ?>"></div>
    <div><label for="grade">Grade level</label>
        <select id="grade" name="grade">
            <option value="">All grades</option>
            <?php foreach (grade_levels() as $g): ?>
                <option<?php echo $filters['grade'] === $g ? ' selected' : ''; ?>><?php echo h($g); ?></option>
            <?php endforeach; ?>
        </select></div>
    <button class="btn" type="submit">Search</button>
    <a class="btn btn-quiet" href="student_form.php">Add student</a>
</form>

<div class="panel">
    <?php if (!$students): ?>
        <p class="empty">No students match.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <tr><th>Student</th><th>Grade and section</th><th class="num">Age</th><th class="num">Weight (kg)</th><th class="num">Height (cm)</th><th class="num">BMI</th><th>Nutritional status</th><th>HFA</th><th>Alerts</th><th></th></tr>
            <?php foreach ($students as $s): ?>
                <tr>
                    <td><?php echo h($s['NAME']); ?></td>
                    <td><?php echo h($s['GRADE_LEVEL'] . ' - ' . $s['SECTION']); ?></td>
                    <td class="num"><?php echo h($s['AGE']); ?></td>
                    <td class="num"><?php echo $s['WEIGHT'] !== null ? h(round($s['WEIGHT'], 1)) : '-'; ?></td>
                    <td class="num"><?php echo $s['HEIGHT'] !== null ? h(round($s['HEIGHT'] * 100)) : '-'; ?></td>
                    <td class="num"><?php echo $s['BMI'] !== null ? h(round($s['BMI'], 1)) : '-'; ?></td>
                    <td><?php echo $s['NUTRITIONAL_STATUS'] !== null ? h($s['NUTRITIONAL_STATUS']) : badge('Not assessed', 'neutral'); ?></td>
                    <td><?php echo $s['HFA'] !== null ? h($s['HFA']) : badge('Not assessed', 'neutral'); ?></td>
                    <td><?php if ($s['ALLERGY_COUNT'] > 0) echo badge($s['ALLERGY_COUNT'] . ' allergy', 'bad'); ?></td>
                    <td><a class="btn btn-quiet btn-small" href="student_view.php?id=<?php echo (int) $s['STUDENT_ID']; ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
        </table></div>
    <?php endif; ?>
</div>

<div class="panel">
    <h2>Nutritional census by grade level</h2>
    <p class="hint">Based on each student's most recent nutritional record. BMI is calculated from weight and height.</p>
    <?php if (!$census): ?>
        <p class="empty">No students recorded yet.</p>
    <?php else: ?>
        <?php
        $censusTables = array(
            'Body Mass Index (nutritional status)' => array('STATUS', array_merge(nutrition_status_options(), array('Not assessed'))),
            'Height-for-Age (HFA)'                 => array('HFA',    array_merge(hfa_options(), array('Not assessed'))),
        );
        foreach ($censusTables as $title => $def):
            list($key, $columns) = $def;
        ?>
            <h3 style="margin-top: 14px;"><?php echo h($title); ?></h3>
            <div class="table-wrap"><table>
                <tr><th>Grade level</th><th class="num">Students</th><th class="num">Average BMI</th>
                    <?php foreach ($columns as $c): ?><th class="num"><?php echo h($c); ?></th><?php endforeach; ?></tr>
                <?php foreach ($census as $row): ?>
                    <tr>
                        <td><?php echo h($row['GRADE']); ?></td>
                        <td class="num"><?php echo (int) $row['TOTAL']; ?></td>
                        <td class="num"><?php echo $row['AVG_BMI'] !== null ? h($row['AVG_BMI']) : '-'; ?></td>
                        <?php foreach ($columns as $c): ?>
                            <td class="num"><?php echo isset($row[$key][$c]) ? (int) $row[$key][$c] : 0; ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </table></div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php render_footer(); ?>
