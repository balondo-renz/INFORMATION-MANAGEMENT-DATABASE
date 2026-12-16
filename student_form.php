
<?php
/**
 * Add a student (no id) or update a student's health profile (?id=...).
 * Annual updates: open the profile, change the measurements, save.
 */
require_once __DIR__ . '/bootstrap.php';

$studentId = clean($_GET, 'id');
$isEdit = $studentId !== '';
$errors = array();
$showGuardianConfirmation = false;

if ($isEdit) {
    $profile = student_get($studentId);
    if (!$profile) {
        flash_set('error', 'That student does not exist.');
        redirect('students.php');
    }
    $old = student_form_from_profile($profile);
} else {
    $old = student_defaults();
}

if (is_post()) {
    csrf_verify();
    $old = student_input_from_post();
    $errors = student_validate($old, $isEdit ? $studentId : null);

    if (!$errors) {
        $confirmed = isset($old['guardian_change_confirmed']) &&
                     $old['guardian_change_confirmed'] === '1';

        $oldGuardianId = $isEdit ? $profile['GUARDIAN_ID'] : null;
        $newGuardianId = null;

        if ($isEdit) {
            if ($old['g_mode'] === 'existing') {
                $newGuardianId = $old['g_existing'];
            } elseif ($old['g_mode'] === 'keep') {
                $newGuardianId = $oldGuardianId;
            } else {
                $newGuardianId = 'new';
            }
        }

        $guardianIsBeingReplaced = $isEdit &&
            (string) $newGuardianId !== (string) $oldGuardianId;

        if ($guardianIsBeingReplaced && !$confirmed) {
            $showGuardianConfirmation = true;
        } else {
            try {
                $savedId = student_save($old, $isEdit ? $studentId : null);
                flash_set('success', $isEdit ? 'Profile updated.' : 'Student added.');
                redirect('student_view.php?id=' . (int) $savedId);
            } catch (UserError $e) {
                $errors[] = $e->getMessage();
            } catch (Exception $e) {
                $errors[] = 'The profile could not be saved: ' . $e->getMessage();
            }
        }
    }
}

$guardians = guardian_options();
$hasCurrentGuardian = $isEdit && $profile['GUARDIAN'];

$sharedGuardianCount = (
    $isEdit && isset($profile['SHARED_WITH']) &&
    is_array($profile['SHARED_WITH'])
) ? count($profile['SHARED_WITH']) : 0;

render_header($isEdit ? 'Update student profile' : 'Add student', 'students');
render_errors($errors);
?>
<form method="post" action="student_form.php<?php echo $isEdit ? '?id=' . (int) $studentId : ''; ?>" id="student-form">
    <?php echo csrf_field(); ?>

    <input type="hidden"
           name="guardian_change_confirmed"
           id="guardian_change_confirmed"
           value="<?php echo h(isset($old['guardian_change_confirmed']) ? $old['guardian_change_confirmed'] : '0'); ?>">

    <input type="hidden"
           name="guardian_confirmation_required"
           id="guardian_confirmation_required"
           value="<?php echo $showGuardianConfirmation ? '1' : '0'; ?>">

    <div class="panel">
        <h2>Student</h2>
        <div class="grid">
            <div><label for="first">First name</label>
                <input type="text" id="first" name="first" maxlength="50" value="<?php echo h($old['first']); ?>" required></div>
            <div><label for="middle">Middle name</label>
                <input type="text" id="middle" name="middle" maxlength="50" value="<?php echo h($old['middle']); ?>"></div>
            <div><label for="last">Last name</label>
                <input type="text" id="last" name="last" maxlength="50" value="<?php echo h($old['last']); ?>" required></div>
            <div><label for="sex">Sex</label>
                <select id="sex" name="sex" required>
                    <option value="">Choose</option>
                    <?php foreach (array('Male', 'Female') as $sex): ?>
                        <option<?php echo $old['sex'] === $sex ? ' selected' : ''; ?>><?php echo h($sex); ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div><label for="birthdate">Birthdate</label>
                <input type="date" id="birthdate" name="birthdate" value="<?php echo h($old['birthdate']); ?>" max="<?php echo h(date('Y-m-d')); ?>" required></div>
            <div><label for="grade">Grade level</label>
                <select id="grade" name="grade" required>
                    <option value="">Choose</option>
                    <?php foreach (grade_levels() as $g): ?>
                        <option<?php echo $old['grade'] === $g ? ' selected' : ''; ?>><?php echo h($g); ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div><label for="section">Section</label>
                <input type="text" id="section" name="section" maxlength="50" value="<?php echo h($old['section']); ?>" required></div>
            <div class="span-all"><label for="contacts">Contact numbers <span class="hint">(one per line)</span></label>
                <textarea id="contacts" name="contacts"><?php echo h($old['contacts']); ?></textarea></div>
        </div>
    </div>

    <div class="panel">
        <h2>Nutritional record <span class="hint">(optional)</span></h2>
        <p class="hint">Fill this in to add a new measurement; leave it empty to skip. BMI is calculated automatically. Saving again with the same date corrects that day's record, and earlier records are kept.</p>
        <?php if ($isEdit && !empty($profile['NUTRITION'])): $n = $profile['NUTRITION']; ?>
            <p class="hint">Latest record (<?php echo h(format_date($n['DATE_MEASURED'])); ?>):
                <?php echo h(round($n['WEIGHT'], 1)); ?> kg, <?php echo h(round($n['HEIGHT'] * 100)); ?> cm, BMI <?php echo $n['BMI'] !== null ? h(round($n['BMI'], 1)) : '-'; ?>.</p>
        <?php endif; ?>
        <div class="grid">
            <div><label for="measured">Date measured</label>
                <input type="date" id="measured" name="measured" value="<?php echo h($old['measured']); ?>" max="<?php echo h(date('Y-m-d')); ?>"></div>
            <div><label for="weight">Weight <span class="hint">kg</span></label>
                <input type="number" id="weight" name="weight" min="10" max="200" step="0.1" value="<?php echo h($old['weight']); ?>"></div>
            <div><label for="height_cm">Height <span class="hint">cm</span></label>
                <input type="number" id="height_cm" name="height_cm" min="80" max="250" step="1" value="<?php echo h($old['height_cm']); ?>"></div>
            <div><label for="status">Nutritional status <span class="hint">(BMI)</span></label>
                <select id="status" name="status">
                    <option value="">Not assessed</option>
                    <?php foreach (nutrition_status_options() as $o): ?>
                        <option<?php echo $old['status'] === $o ? ' selected' : ''; ?>><?php echo h($o); ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div><label for="hfa">Height-for-Age</label>
                <select id="hfa" name="hfa">
                    <option value="">Not assessed</option>
                    <?php foreach (hfa_options() as $o): ?>
                        <option<?php echo $old['hfa'] === $o ? ' selected' : ''; ?>><?php echo h($o); ?></option>
                    <?php endforeach; ?>
                </select></div>
        </div>
    </div>

    <div class="panel">
        <h2>Medical history</h2>
        <div class="grid">
            <div><label for="allergies">Allergies <span class="hint">(one per line)</span></label>
                <textarea id="allergies" name="allergies"><?php echo h($old['allergies']); ?></textarea></div>
            <div><label for="medications">Current medication <span class="hint">(one per line)</span></label>
                <textarea id="medications" name="medications"><?php echo h($old['medications']); ?></textarea></div>
            <div><label for="past">Past conditions <span class="hint">(one per line)</span></label>
                <textarea id="past" name="past"><?php echo h($old['past']); ?></textarea></div>
        </div>
    </div>

    <div class="panel">
        <h2>Guardian</h2>
        <p class="hint">Each student has one guardian. One guardian can look after several students, so brothers and sisters can share the same guardian record.</p>

        <div class="check-row" style="margin-bottom: 14px; flex-direction: column; gap: 8px;">
            <?php if ($hasCurrentGuardian): ?>
                <label><input type="radio" name="g_mode" value="keep"<?php echo $old['g_mode'] === 'keep' ? ' checked' : ''; ?>>
                    Keep the current guardian (the details below are saved to that guardian)</label>
            <?php endif; ?>
            <label><input type="radio" name="g_mode" value="existing"<?php echo $old['g_mode'] === 'existing' ? ' checked' : ''; ?>>
                Link to a guardian who is already in the system</label>
            <label><input type="radio" name="g_mode" value="new"<?php echo $old['g_mode'] === 'new' ? ' checked' : ''; ?>>
                Add a new guardian (use the details below)</label>
        </div>

        <div class="grid">
            <div class="span-all">
                <label for="g_existing">Existing guardian <span class="hint">(only used when "Link to a guardian" is selected)</span></label>
                <select id="g_existing" name="g_existing">
                    <?php echo options_html($guardians, 'GUARDIAN_ID', 'LABEL', $old['g_existing'], 'Choose a guardian'); ?>
                </select>
            </div>
            <div><label for="g_first">First name</label>
                <input type="text" id="g_first" name="g_first" maxlength="50" value="<?php echo h($old['g_first']); ?>"></div>
            <div><label for="g_middle">Middle name</label>
                <input type="text" id="g_middle" name="g_middle" maxlength="50" value="<?php echo h($old['g_middle']); ?>"></div>
            <div><label for="g_last">Last name</label>
                <input type="text" id="g_last" name="g_last" maxlength="50" value="<?php echo h($old['g_last']); ?>"></div>
            <div><label for="g_rel">Relationship to student</label>
                <input type="text" id="g_rel" name="g_rel" maxlength="50" placeholder="Mother, Father, Legal Guardian..." value="<?php echo h($old['g_rel']); ?>"></div>
            <div class="span-all"><label for="g_contacts">Contact numbers <span class="hint">(one per line)</span></label>
                <textarea id="g_contacts" name="g_contacts"><?php echo h($old['g_contacts']); ?></textarea></div>
        </div>
    </div>

    <div class="actions">
        <button type="submit" class="btn"><?php echo $isEdit ? 'Save changes' : 'Add student'; ?></button>
        <a class="btn btn-quiet" href="<?php echo $isEdit ? 'student_view.php?id=' . (int) $studentId : 'students.php'; ?>">Cancel</a>
    </div>
</form>

<div class="modal-overlay" id="guardian-confirmation" style="display: none;">
    <div class="modal-box">
        <h2 id="guardian-modal-title">
            <?php echo $sharedGuardianCount === 0 ? 'Replace Guardian?' : 'Replace Guardian?'; ?>
        </h2>

        <p id="guardian-modal-message">
            <?php if ($sharedGuardianCount === 0): ?>
                Replacing this guardian will permanently delete the old guardian record and its contact numbers because no other students are using it. Do you want to continue?
            <?php else: ?>
                The current guardian is also assigned to other students. Replacing this guardian will not delete the old guardian record because those students still use it. Do you want to continue?
            <?php endif; ?>
        </p>

        <div class="actions">
            <button type="button" class="btn btn-quiet" id="guardian-cancel">Cancel</button>
            <button type="button"
                    class="btn<?php echo $sharedGuardianCount === 0 ? ' btn-danger' : ''; ?>"
                    id="guardian-confirm">
                <?php echo $sharedGuardianCount === 0 ? 'Confirm Delete' : 'Confirm'; ?>
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('student-form');
    var existingGuardian = document.getElementById('g_existing');

    var existingRadio = document.querySelector('input[name="g_mode"][value="existing"]');
    var newRadio = document.querySelector('input[name="g_mode"][value="new"]');

    var guardianFields = [
        document.getElementById('g_first'),
        document.getElementById('g_middle'),
        document.getElementById('g_last'),
        document.getElementById('g_rel'),
        document.getElementById('g_contacts')
    ];

    function clearGuardianFields() {
        guardianFields.forEach(function (field) {
            field.value = '';
        });
    }

    // Selecting an existing guardian switches to existing mode.
    existingGuardian.addEventListener('change', function () {
        if (this.value !== '') {
            if (existingRadio) {
                existingRadio.checked = true;
            }
            clearGuardianFields();
        }
    });

    // Choosing an existing guardian clears the new guardian details.
    if (existingRadio) {
        existingRadio.addEventListener('change', function () {
            if (this.checked) {
                clearGuardianFields();
            }
        });
    }

    // Choosing a new guardian clears the existing guardian selection.
    if (newRadio) {
        newRadio.addEventListener('change', function () {
            if (this.checked) {
                existingGuardian.value = '';
                clearGuardianFields();
            }
        });
    }

    // Typing guardian details automatically selects new guardian mode.
    guardianFields.forEach(function (field) {
        field.addEventListener('input', function () {
            if (newRadio) {
                newRadio.checked = true;
            }
            existingGuardian.value = '';
        });
    });

    // Show the confirmation modal when the server detects a guardian replacement.
    var confirmationRequired = document.getElementById('guardian_confirmation_required');
    var confirmationField = document.getElementById('guardian_change_confirmed');
    var modal = document.getElementById('guardian-confirmation');
    var confirmButton = document.getElementById('guardian-confirm');
    var cancelButton = document.getElementById('guardian-cancel');

    if (confirmationRequired && confirmationRequired.value === '1') {
        modal.style.display = 'flex';
    }

    confirmButton.addEventListener('click', function () {
        confirmationField.value = '1';
        form.submit();
    });

    cancelButton.addEventListener('click', function () {
        modal.style.display = 'none';
    });
})();
</script>

<?php render_footer(); ?>
