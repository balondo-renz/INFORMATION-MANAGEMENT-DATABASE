<?php
/**
 * Student health profiles: listing, reading one profile, validating and
 * saving (person + student + contacts + guardian + medical history).
 *
 * Each student has exactly ONE guardian (STUDENT.Guardian_ID), but one guardian
 * can look after several students (brothers and sisters share a guardian record).
 *
 * Weight, height, BMI, HFA and nutritional status live in NUTRITIONAL_RECORD:
 * one row per student per date measured, so the history is kept.
 * Height is typed in centimetres but stored in metres. BMI is calculated on save;
 * age is calculated from the birthdate when needed.
 */

function grade_levels()
{
    return array('Grade 7', 'Grade 8', 'Grade 9', 'Grade 10', 'Grade 11', 'Grade 12');
}

/** Height-for-Age results used in the school census. */
function hfa_options()
{
    return array('Severely Stunted', 'Stunted', 'Normal', 'Tall');
}

/** BMI classification used in the school census. */
function nutrition_status_options()
{
    return array('Severely Wasted', 'Wasted', 'Normal', 'Overweight', 'Obese');
}

/**
 * SQL fragment: joins each student (alias s) to his or her most recent
 * nutritional record (alias n). Students with no record get NULLs.
 */

function latest_nutrition_join()
{
    return "LEFT JOIN (
                SELECT Student_ID, MAX(Date_Measured) AS Date_Measured
                  FROM NUTRITIONAL_RECORD
                 GROUP BY Student_ID
           ) latest
           ON latest.Student_ID = s.Student_ID
           LEFT JOIN NUTRITIONAL_RECORD n
           ON n.Student_ID = latest.Student_ID
          AND n.Date_Measured = latest.Date_Measured";
}


/** Whole years between a YYYY-MM-DD birthdate and today. */
function age_from_birthdate($ymd)
{
    $birth = DateTime::createFromFormat('Y-m-d', $ymd);
    return $birth ? (int) $birth->diff(new DateTime(date('Y-m-d')))->y : 0;
}

/** Body Mass Index = kg / m^2, 2 decimals (string, so locale never changes the dot). */
function calculate_bmi($weightKg, $heightM)
{
    if (!$weightKg || !$heightM) {
        return null;
    }
    return number_format($weightKg / ($heightM * $heightM), 2, '.', '');
}

// ---- Reading ---------------------------------------------------------------

/** Students matching the filters, with BMI / HFA and an allergy count. */
function student_search($filters, $limit = 300)
{
    $where = array('1 = 1');
    $binds = array();

    if ($filters['q'] !== '') {
        $where[] = "UPPER(p.Firstname || ' ' || p.Lastname) LIKE :q";
        $binds[':q'] = '%' . strtoupper($filters['q']) . '%';
    }
    if ($filters['grade'] !== '') {
        $where[] = 's.Grade_Level = :grade';
        $binds[':grade'] = $filters['grade'];
    }

    return db_all(
        "SELECT * FROM (
             SELECT s.Student_ID,
                    p.Firstname || ' ' || p.Lastname AS NAME,
                    s.Grade_Level, s.Section,
                    TRUNC(MONTHS_BETWEEN(SYSDATE, p.Birthdate) / 12) AS AGE,
                    n.Weight, n.Height, n.BMI, n.HFA, n.Nutritional_Status,
                    (SELECT COUNT(*)
                       FROM MEDICAL_HISTORY mh
                       JOIN MH_ALLERGY a ON a.MedicalHistory_ID = mh.MedicalHistory_ID
                      WHERE mh.Person_ID = s.Student_ID) AS ALLERGY_COUNT
               FROM STUDENT s
               JOIN PERSON p ON p.Person_ID = s.Student_ID
               " . latest_nutrition_join() . "
              WHERE " . implode(' AND ', $where) . "
              ORDER BY LENGTH(s.Grade_Level), s.Grade_Level, s.Section, p.Lastname, p.Firstname
         ) WHERE ROWNUM <= " . (int) $limit, $binds
    );
}

/**
 * Census by grade level, based on each student's most recent nutritional record.
 * Returns array(array('GRADE'=>.., 'TOTAL'=>.., 'AVG_BMI'=>.., 'HFA'=>array(label=>n), 'STATUS'=>array(label=>n)), ...)
 */
function student_census()
{
    $rows = db_all(
        "SELECT s.Grade_Level, n.BMI, n.HFA, n.Nutritional_Status
           FROM STUDENT s
           " . latest_nutrition_join() . "
          ORDER BY LENGTH(s.Grade_Level), s.Grade_Level"
    );

    $census = array();
    $bmiSum = $bmiCount = array();
    foreach ($rows as $r) {
        $g = $r['GRADE_LEVEL'];
        if (!isset($census[$g])) {
            $census[$g] = array('GRADE' => $g, 'TOTAL' => 0, 'AVG_BMI' => null, 'HFA' => array(), 'STATUS' => array());
            $bmiSum[$g] = 0;
            $bmiCount[$g] = 0;
        }
        $census[$g]['TOTAL']++;

        $hfa = $r['HFA'] === null ? 'Not assessed' : $r['HFA'];
        $status = $r['NUTRITIONAL_STATUS'] === null ? 'Not assessed' : $r['NUTRITIONAL_STATUS'];
        $census[$g]['HFA'][$hfa] = (isset($census[$g]['HFA'][$hfa]) ? $census[$g]['HFA'][$hfa] : 0) + 1;
        $census[$g]['STATUS'][$status] = (isset($census[$g]['STATUS'][$status]) ? $census[$g]['STATUS'][$status] : 0) + 1;

        if ($r['BMI'] !== null) {
            $bmiSum[$g] += $r['BMI'];
            $bmiCount[$g]++;
        }
    }
    foreach ($census as $g => $row) {
        if ($bmiCount[$g] > 0) {
            $census[$g]['AVG_BMI'] = round($bmiSum[$g] / $bmiCount[$g], 1);
        }
    }
    return array_values($census);
}

/** All guardians, for the "link to an existing guardian" drop-down. */
function guardian_options()
{
    $guardians = db_all(
        "SELECT Guardian_ID,
                Firstname,
                Lastname,
                Relationship_to_Student
           FROM GUARDIAN
          ORDER BY Lastname, Firstname"
    );

    foreach ($guardians as &$guardian) {
        $guardianId = (int) $guardian['GUARDIAN_ID'];

        $students = db_all(
            "SELECT p.Firstname, p.Lastname
            FROM STUDENT s
            JOIN PERSON p
                ON p.Person_ID = s.Student_ID
            WHERE s.Guardian_ID = $guardianId
            ORDER BY p.Lastname, p.Firstname"
        );

        $studentNames = array();

        foreach ($students as $student) {
            $studentNames[] = $student['FIRSTNAME'];
        }

        $children = count($studentNames) > 0
            ? implode(', ', $studentNames)
            : 'No students';

        $guardian['LABEL'] =
            $guardian['FIRSTNAME'] . ' ' .
            $guardian['LASTNAME'] . ' (' .
            $guardian['RELATIONSHIP_TO_STUDENT'] . ' | ' .
            $children . ')';
    }

    unset($guardian);

    return $guardians;
}

/**
 * Checks whether a guardian with the same first name, middle name,
 * last name, relationship, and contact numbers already exists.
 */
function guardian_already_exists($in)
{
    $matches = db_all(
        "SELECT Guardian_ID
           FROM GUARDIAN
          WHERE UPPER(TRIM(Firstname)) = UPPER(TRIM(:first))
            AND NVL(UPPER(TRIM(Middlename)), CHR(1)) = NVL(UPPER(TRIM(:middle)), CHR(1))
            AND UPPER(TRIM(Lastname)) = UPPER(TRIM(:last))
            AND UPPER(TRIM(Relationship_to_Student)) = UPPER(TRIM(:rel))",
        array(
            ':first'  => $in['g_first'],
            ':middle' => $in['g_middle'],
            ':last'   => $in['g_last'],
            ':rel'    => $in['g_rel']
        )
    );

    // Normalize and sort the submitted contact numbers.
    $submittedContacts = array();

    foreach (split_lines($in['g_contacts']) as $number) {
        $submittedContacts[] = preg_replace('/\D/', '', $number);
    }

    sort($submittedContacts);

    // Compare the contact numbers of each matching guardian.
    foreach ($matches as $match) {
        $existingContacts = array();

        $contacts = db_all(
            'SELECT Contact_Number
               FROM GUARDIAN_CONTACT_NUMBER
              WHERE Guardian_ID = :g',
            array(':g' => $match['GUARDIAN_ID'])
        );

        foreach ($contacts as $contact) {
            $existingContacts[] = preg_replace('/\D/', '', $contact['CONTACT_NUMBER']);
        }

        sort($existingContacts);

        if ($submittedContacts === $existingContacts) {
            return true;
        }
    }

    return false;
}


/** The Guardian_ID currently linked to a student, or null. */
function student_current_guardian_id($studentId)
{
    $row = db_one('SELECT Guardian_ID FROM STUDENT WHERE Student_ID = :s', array(':s' => $studentId));
    return $row ? $row['GUARDIAN_ID'] : null;
}

/** The medical-history folder used by the interface (the oldest one of the person), or null. */
function student_history_id($personId)
{
    $row = db_one(
        'SELECT * FROM (SELECT MedicalHistory_ID FROM MEDICAL_HISTORY WHERE Person_ID = :id ORDER BY MedicalHistory_ID)
          WHERE ROWNUM = 1', array(':id' => $personId));
    return $row ? $row['MEDICALHISTORY_ID'] : null;
}

/** Full profile of one student, or null if the student does not exist. */
function student_get($studentId)
{
    $b = array(':id' => $studentId);

    $s = db_one(
        "SELECT s.Student_ID, p.Firstname, p.Middlename, p.Lastname, p.Sex,
                TO_CHAR(p.Birthdate, 'YYYY-MM-DD') AS BIRTHDATE,
                s.Grade_Level, s.Section, s.Guardian_ID
           FROM STUDENT s
           JOIN PERSON p ON p.Person_ID = s.Student_ID
          WHERE s.Student_ID = :id", $b);
    if (!$s) {
        return null;
    }

    $s['AGE'] = age_from_birthdate($s['BIRTHDATE']);

    // Nutritional records, newest first; NUTRITION is the latest one (or null).
    $s['NUTRITION_HISTORY'] = db_all(
        "SELECT TO_CHAR(Date_Measured, 'YYYY-MM-DD') AS DATE_MEASURED, Weight, Height, BMI, HFA, Nutritional_Status
           FROM NUTRITIONAL_RECORD WHERE Student_ID = :id ORDER BY Date_Measured DESC", $b);
    $s['NUTRITION'] = $s['NUTRITION_HISTORY'] ? $s['NUTRITION_HISTORY'][0] : null;

    $s['CONTACTS'] = array();
    foreach (db_all('SELECT Contact_Number FROM PERSON_CONTACT_NUMBER WHERE Person_ID = :id ORDER BY Contact_Number', $b) as $r) {
        $s['CONTACTS'][] = $r['CONTACT_NUMBER'];
    }

    // The one guardian, plus any brothers / sisters who share the same guardian record.
    $g = array(':g' => $s['GUARDIAN_ID']);
    $s['GUARDIAN'] = db_one(
        'SELECT Guardian_ID, Firstname, Middlename, Lastname, Relationship_to_Student
           FROM GUARDIAN WHERE Guardian_ID = :g', $g);
    $s['GUARDIAN_CONTACTS'] = array();
    foreach (db_all('SELECT Contact_Number FROM GUARDIAN_CONTACT_NUMBER WHERE Guardian_ID = :g ORDER BY Contact_Number', $g) as $r) {
        $s['GUARDIAN_CONTACTS'][] = $r['CONTACT_NUMBER'];
    }
    $s['SHARED_WITH'] = db_all(
        "SELECT st.Student_ID, p.Firstname || ' ' || p.Lastname AS NAME
           FROM STUDENT st
           JOIN PERSON p ON p.Person_ID = st.Student_ID
          WHERE st.Guardian_ID = :g AND st.Student_ID <> :id
          ORDER BY p.Lastname, p.Firstname", array(':g' => $s['GUARDIAN_ID'], ':id' => $studentId));

    $s['ALLERGIES'] = $s['MEDICATIONS'] = $s['PAST'] = array();
    $historyId = student_history_id($studentId);
    if ($historyId !== null) {
        $h = array(':h' => $historyId);
        foreach (db_all('SELECT Allergy FROM MH_ALLERGY WHERE MedicalHistory_ID = :h ORDER BY Allergy', $h) as $r) {
            $s['ALLERGIES'][] = $r['ALLERGY'];
        }
        foreach (db_all('SELECT Medication FROM MH_MEDICATION WHERE MedicalHistory_ID = :h ORDER BY Medication', $h) as $r) {
            $s['MEDICATIONS'][] = $r['MEDICATION'];
        }
        foreach (db_all('SELECT Past_Medical_History FROM MH_PAST_MEDICAL_HISTORY WHERE MedicalHistory_ID = :h ORDER BY Past_Medical_History', $h) as $r) {
            $s['PAST'][] = $r['PAST_MEDICAL_HISTORY'];
        }
    }

    $s['VISITS'] = db_all(
        "SELECT * FROM (
             SELECT Visit_ID, TO_CHAR(Visit_Date, 'YYYY-MM-DD') AS VISIT_DATE, Concern
               FROM VISIT WHERE Person_ID = :id
              ORDER BY Visit_Date DESC, Visit_ID DESC
         ) WHERE ROWNUM <= 5", $b);

    return $s;
}

// ---- Form input ------------------------------------------------------------

/** Empty form for a new student. g_mode says what to do with the guardian: new | existing | keep. */
function student_defaults()
{
    return array(
        'first' => '', 'middle' => '', 'last' => '', 'sex' => '', 'birthdate' => '',
        'grade' => '', 'section' => '',
        'measured' => date('Y-m-d'), 'weight' => '', 'height_cm' => '', 'hfa' => '', 'status' => '',
        'contacts' => '', 'allergies' => '', 'medications' => '', 'past' => '',
        'g_mode' => 'new', 'g_existing' => '',
        'g_first' => '', 'g_middle' => '', 'g_last' => '', 'g_rel' => '', 'g_contacts' => '', 'guardian_change_confirmed' => '0',
    );
}

/** Turns a stored profile (student_get) into form values. */
function student_form_from_profile($s)
{
    $in = student_defaults();
    $in['first']     = $s['FIRSTNAME'];
    $in['middle']    = (string) $s['MIDDLENAME'];
    $in['last']      = $s['LASTNAME'];
    $in['sex']       = $s['SEX'];
    $in['birthdate'] = $s['BIRTHDATE'];
    $in['grade']     = $s['GRADE_LEVEL'];
    $in['section']   = $s['SECTION'];
    if ($s['NUTRITION']) {
        $in['measured'] = $s['NUTRITION']['DATE_MEASURED'];
        $in['weight']   = $s['NUTRITION']['WEIGHT'];
        $in['height_cm'] = $s['NUTRITION']['HEIGHT'] === null
            ? ''
            : number_format($s['NUTRITION']['HEIGHT'] * 100, 2, '.', '');
        $in['hfa']      = $s['NUTRITION']['HFA'];
        $in['status']   = $s['NUTRITION']['NUTRITIONAL_STATUS'];
    }
    $in['contacts']    = join_lines($s['CONTACTS']);
    $in['allergies']   = join_lines($s['ALLERGIES']);
    $in['medications'] = join_lines($s['MEDICATIONS']);
    $in['past']        = join_lines($s['PAST']);

    if ($s['GUARDIAN']) {
        $in['g_mode']     = 'keep';
        $in['g_first']    = $s['GUARDIAN']['FIRSTNAME'];
        $in['g_middle']   = (string) $s['GUARDIAN']['MIDDLENAME'];
        $in['g_last']     = $s['GUARDIAN']['LASTNAME'];
        $in['g_rel']      = $s['GUARDIAN']['RELATIONSHIP_TO_STUDENT'];
        $in['g_contacts'] = join_lines($s['GUARDIAN_CONTACTS']);
    }
    return $in;
}

/** Reads the submitted form. */
function student_input_from_post()
{
    $in = student_defaults();
    foreach (array('first', 'middle', 'last', 'sex', 'birthdate', 'grade', 'section', 'measured', 'weight', 'height_cm', 'hfa', 'status',
                   'g_existing', 'g_first', 'g_middle', 'g_last', 'g_rel') as $f) {
        $in[$f] = clean($_POST, $f);
    }
    foreach (array('contacts', 'allergies', 'medications', 'past', 'g_contacts') as $f) {
        $in[$f] = isset($_POST[$f]) && !is_array($_POST[$f]) ? (string) $_POST[$f] : '';
    }
    $mode = clean($_POST, 'g_mode');
    $in['g_mode'] = in_array($mode, array('new', 'existing', 'keep'), true) ? $mode : 'new';
    $in['guardian_change_confirmed'] = clean($_POST, 'guardian_change_confirmed');
    return $in;
}

// ---- Validation ------------------------------------------------------------

/** Contact numbers: digits, spaces, + and -, 7 to 20 characters (column is VARCHAR(20)). */
function validate_contacts($lines, $label, &$errors)
{
    foreach ($lines as $number) {
        if (!preg_match('/^[0-9+\- ]{7,20}$/', $number)) {
            $errors[] = $label . ': "' . $number . '" is not a valid contact number.';
            return;
        }
    }
}

/** True when any nutritional field was filled in (the date alone does not count). */
function nutrition_entered($in)
{
    return $in['weight'] !== '' || $in['height_cm'] !== '' || $in['hfa'] !== '' || $in['status'] !== '';
}

/**
 * $studentId is the student being edited, or null when adding a new one
 * (so a student is never reported as a duplicate of themselves).
 */
function student_validate($in, $studentId = null)
{
    $errors = array();

    // -- Person
    if ($in['first'] === '' || strlen($in['first']) > 50) { $errors[] = 'Enter the first name (50 characters maximum).'; }
    if ($in['last']  === '' || strlen($in['last'])  > 50) { $errors[] = 'Enter the last name (50 characters maximum).'; }
    if (strlen($in['middle']) > 50) { $errors[] = 'The middle name is too long (50 characters maximum).'; }
    if (!in_array($in['sex'], array('Male', 'Female'), true)) { $errors[] = 'Choose the sex.'; }

    $birth = DateTime::createFromFormat('Y-m-d', $in['birthdate']);
    if (!$birth || $birth->format('Y-m-d') !== $in['birthdate']) {
        $errors[] = 'Enter a valid birthdate.';
    } else {
        $age = age_from_birthdate($in['birthdate']);
        if ($birth > new DateTime(date('Y-m-d')) || $age < 5 || $age > 30) {
            $errors[] = 'The birthdate gives an age outside 5 to 30 years.';
        }

        // Same first name + last name + birthdate = same person: do not create a second record.
        if ($in['first'] !== '' && $in['last'] !== '') {
            $existing = db_one(
                "SELECT Person_ID FROM PERSON
                  WHERE UPPER(TRIM(Firstname)) = UPPER(:first)
                    AND UPPER(TRIM(Lastname))  = UPPER(:last)
                    AND Birthdate = TO_DATE(:birth, 'YYYY-MM-DD')
                    AND Person_ID <> :self",
                array(':first' => $in['first'], ':last' => $in['last'],
                      ':birth' => $in['birthdate'], ':self' => $studentId === null ? 0 : $studentId));
            if ($existing) {
                $errors[] = 'A person with this name and birthdate is already recorded (ID ' . $existing['PERSON_ID']
                          . '). Open that profile instead of adding a new one.';
            }
        }
    }

    // -- School and measurements
    if (!in_array($in['grade'], grade_levels(), true)) { $errors[] = 'Choose the grade level.'; }
    if ($in['section'] === '' || strlen($in['section']) > 50) { $errors[] = 'Enter the section (50 characters maximum).'; }

    // -- Nutritional record (optional; only checked when something was entered)
    if (nutrition_entered($in)) {
        if ($in['weight'] === '' || !is_numeric($in['weight']) || $in['weight'] < 10 || $in['weight'] > 200) {
            $errors[] = 'Weight must be between 10 and 200 kg.';
        }
        if ($in['height_cm'] === '' || !is_numeric($in['height_cm']) || $in['height_cm'] < 80 || $in['height_cm'] > 250) {
            $errors[] = 'Height must be between 80 and 250 cm.';
        }
        if ($in['hfa'] !== '' && !in_array($in['hfa'], hfa_options(), true)) {
            $errors[] = 'Choose a valid Height-for-Age result.';
        }
        if ($in['status'] !== '' && !in_array($in['status'], nutrition_status_options(), true)) {
            $errors[] = 'Choose a valid nutritional status.';
        }
        $measured = DateTime::createFromFormat('Y-m-d', $in['measured']);
        if (!$measured || $measured->format('Y-m-d') !== $in['measured']) {
            $errors[] = 'Enter a valid date measured.';
        } elseif ($in['measured'] > date('Y-m-d')) {
            $errors[] = 'The date measured cannot be in the future.';
        } elseif ($birth && $measured < $birth) {
            $errors[] = 'The date measured cannot be before the birthdate.';
        }
    }

    // -- Contacts and medical history
    validate_contacts(split_lines($in['contacts']), 'Student contact', $errors);
    foreach (array('allergies' => 'Allergy', 'medications' => 'Medication') as $f => $label) {
        foreach (split_lines($in[$f]) as $line) {
            if (strlen($line) > 100) { $errors[] = $label . ' entries must be 100 characters or fewer.'; break; }
        }
    }
    foreach (split_lines($in['past']) as $line) {
        if (strlen($line) > 150) { $errors[] = 'Past medical history entries must be 150 characters or fewer.'; break; }
    }

    // -- Guardian: exactly one per student
    if ($in['g_mode'] === 'existing') {
        if ($in['g_existing'] === '' || !db_one('SELECT 1 AS X FROM GUARDIAN WHERE Guardian_ID = :g', array(':g' => $in['g_existing']))) {
            $errors[] = 'Choose the existing guardian from the list.';
        }
    } else {
        if ($in['g_mode'] === 'keep' && ($studentId === null || student_current_guardian_id($studentId) === null)) {
            $errors[] = 'This student has no guardian to keep. Add a new guardian instead.';
        }
        if ($in['g_first'] === '' || $in['g_last'] === '' || $in['g_rel'] === '') {
            $errors[] = 'Guardian: first name, last name and relationship are all required.';
        }
        if (strlen($in['g_first']) > 50 || strlen($in['g_middle']) > 50 || strlen($in['g_last']) > 50 || strlen($in['g_rel']) > 50) {
            $errors[] = 'Guardian: each field is limited to 50 characters.';
        }
        validate_contacts(split_lines($in['g_contacts']), 'Guardian contact', $errors);
        // Check for a duplicate only when adding a new guardian.
        if (
            $in['g_mode'] === 'new' &&
            $in['g_first'] !== '' &&
            $in['g_last'] !== '' &&
            $in['g_rel'] !== '' &&
            !$errors
        ) {
            if (guardian_already_exists($in)) {
                $errors[] = 'This guardian already exists. Please select the existing guardian instead.';
            }
        }
    }

    return $errors;
}

// ---- Saving ----------------------------------------------------------------

/** Creates (studentId = null) or updates a student. Returns the Student_ID. */
function student_save($in, $studentId = null)
{
    return db_transaction(function () use ($in, $studentId) {

        // Get the student's current guardian before making changes.
        $oldGuardianId = $studentId === null
            ? null
            : student_current_guardian_id($studentId);

        // Save or select the new guardian.
        $guardianId = student_save_guardian($in, $studentId);

        $deleteOldGuardian = false;

        // Check whether the guardian is being replaced.
        if (
            $oldGuardianId !== null &&
            (string) $oldGuardianId !== (string) $guardianId
        ) {
            // Require confirmation before replacing the guardian.
            if ($in['guardian_change_confirmed'] !== '1') {
                throw new UserError(
                    'Please confirm the guardian replacement before saving.'
                );
            }

            // Check whether other students are still assigned to the old guardian.
            $remainingStudents = db_one(
                'SELECT COUNT(*) AS N
                   FROM STUDENT
                  WHERE Guardian_ID = :g
                    AND Student_ID <> :s',
                array(':g' => $oldGuardianId, ':s' => $studentId)
            );

            // Delete the old guardian only if no other students use the record.
            $deleteOldGuardian = (int) $remainingStudents['N'] === 0;
        }

        $personBinds = array(
            ':first' => $in['first'],
            ':middle' => $in['middle'],
            ':last' => $in['last'],
            ':sex' => $in['sex'],
            ':birth' => $in['birthdate'],
        );

        $studentBinds = array(
            ':grade' => $in['grade'],
            ':section' => $in['section'],
            ':guardian' => $guardianId,
        );

        if ($studentId === null) {

            $studentId = db_next_id('SEQ_PERSON');

            db_exec(
                "INSERT INTO PERSON
                    (Person_ID, Firstname, Middlename, Lastname, Sex, Birthdate, Person_Type)
                 VALUES
                    (:id, :first, :middle, :last, :sex,
                     TO_DATE(:birth, 'YYYY-MM-DD'), 'Student')",
                array_merge(array(':id' => $studentId), $personBinds)
            );

            db_exec(
                'INSERT INTO STUDENT
                    (Student_ID, Grade_Level, Section, Guardian_ID)
                 VALUES
                    (:id, :grade, :section, :guardian)',
                array_merge(array(':id' => $studentId), $studentBinds)
            );

        } else {

            db_exec(
                "UPDATE PERSON
                    SET Firstname = :first,
                        Middlename = :middle,
                        Lastname = :last,
                        Sex = :sex,
                        Birthdate = TO_DATE(:birth, 'YYYY-MM-DD')
                  WHERE Person_ID = :id",
                array_merge(array(':id' => $studentId), $personBinds)
            );

            db_exec(
                'UPDATE STUDENT
                    SET Grade_Level = :grade,
                        Section = :section,
                        Guardian_ID = :guardian
                  WHERE Student_ID = :id',
                array_merge(array(':id' => $studentId), $studentBinds)
            );
        }

        // Delete the old guardian only when no other students are assigned to them.
        if ($deleteOldGuardian) {

            db_exec(
                'DELETE FROM GUARDIAN_CONTACT_NUMBER
                  WHERE Guardian_ID = :g',
                array(':g' => $oldGuardianId)
            );

            db_exec(
                'DELETE FROM GUARDIAN
                  WHERE Guardian_ID = :g',
                array(':g' => $oldGuardianId)
            );
        }

        student_save_contacts($studentId, $in['contacts']);

        // Keep Version 6's nutritional-record history.
        student_save_nutrition($studentId, $in);

        student_save_history($studentId, $in);

        return $studentId;
    });
}

/**
 * Works out which guardian the student will point to and saves it:
 *   existing -> link to a guardian that is already in the database (nothing changes there)
 *   keep     -> update the details of the guardian the student already has
 *   new      -> insert a new guardian
 * Returns the Guardian_ID.
 */
function student_save_guardian($in, $studentId)
{
    if ($in['g_mode'] === 'existing') {
        if (!db_one('SELECT 1 AS X FROM GUARDIAN WHERE Guardian_ID = :g', array(':g' => $in['g_existing']))) {
            throw new UserError('The chosen guardian no longer exists.');
        }
        return $in['g_existing'];
    }

    $fields = array(':first' => $in['g_first'], ':middle' => $in['g_middle'], ':last' => $in['g_last'], ':rel' => $in['g_rel']);

    if ($in['g_mode'] === 'keep') {
        $guardianId = $studentId === null ? null : student_current_guardian_id($studentId);
        if ($guardianId === null) {
            throw new UserError('This student has no guardian to keep.');
        }
        db_exec(
            'UPDATE GUARDIAN SET Firstname = :first, Middlename = :middle, Lastname = :last,
                                 Relationship_to_Student = :rel
              WHERE Guardian_ID = :g', array_merge($fields, array(':g' => $guardianId)));
    } else {
        $guardianId = db_next_id('SEQ_GUARDIAN');
        db_exec(
            'INSERT INTO GUARDIAN (Guardian_ID, Firstname, Middlename, Lastname, Relationship_to_Student)
             VALUES (:g, :first, :middle, :last, :rel)', array_merge($fields, array(':g' => $guardianId)));
    }

    db_exec('DELETE FROM GUARDIAN_CONTACT_NUMBER WHERE Guardian_ID = :g', array(':g' => $guardianId));
    foreach (split_lines($in['g_contacts']) as $number) {
        db_exec('INSERT INTO GUARDIAN_CONTACT_NUMBER (Guardian_ID, Contact_Number) VALUES (:g, :n)',
                array(':g' => $guardianId, ':n' => $number));
    }
    return $guardianId;
}

/**
 * Adds a nutritional record for the date measured. If the student already has a record
 * for that date it is corrected instead (the key is student + date). Does nothing when
 * no nutritional value was entered. BMI is calculated here.
 */
function student_save_nutrition($studentId, $in)
{
    if (!nutrition_entered($in)) {
        return;
    }
    $weight = number_format($in['weight'], 2, '.', '');
    $height = number_format($in['height_cm'] / 100, 2, '.', '');
    $binds = array(
        ':s' => $studentId, ':d' => $in['measured'], ':w' => $weight, ':h' => $height,
        ':bmi' => calculate_bmi($weight, $height), ':hfa' => $in['hfa'], ':st' => $in['status'],   // '' is stored as NULL
    );

    $updated = db_exec(
        "UPDATE NUTRITIONAL_RECORD
            SET Weight = :w, Height = :h, BMI = :bmi, HFA = :hfa, Nutritional_Status = :st
          WHERE Student_ID = :s AND Date_Measured = TO_DATE(:d, 'YYYY-MM-DD')", $binds);

    if ($updated === 0) {
        db_exec(
            "INSERT INTO NUTRITIONAL_RECORD (Student_ID, Date_Measured, Weight, Height, BMI, HFA, Nutritional_Status)
             VALUES (:s, TO_DATE(:d, 'YYYY-MM-DD'), :w, :h, :bmi, :hfa, :st)", $binds);
    }
}

/** Replaces the student's own contact numbers. */
function student_save_contacts($studentId, $text)
{
    db_exec('DELETE FROM PERSON_CONTACT_NUMBER WHERE Person_ID = :id', array(':id' => $studentId));
    foreach (split_lines($text) as $number) {
        db_exec('INSERT INTO PERSON_CONTACT_NUMBER (Person_ID, Contact_Number) VALUES (:id, :n)',
                array(':id' => $studentId, ':n' => $number));
    }
}

/** Replaces allergies, medications and past medical history (creates the history folder if needed). */
function student_save_history($studentId, $in)
{
    $lists = array(
        'MH_ALLERGY'              => array('Allergy',              split_lines($in['allergies'])),
        'MH_MEDICATION'           => array('Medication',           split_lines($in['medications'])),
        'MH_PAST_MEDICAL_HISTORY' => array('Past_Medical_History', split_lines($in['past'])),
    );

    $historyId = student_history_id($studentId);
    $hasAny = count($lists['MH_ALLERGY'][1]) + count($lists['MH_MEDICATION'][1]) + count($lists['MH_PAST_MEDICAL_HISTORY'][1]) > 0;

    if ($historyId === null && !$hasAny) {
        return;   // nothing to store
    }
    if ($historyId === null) {
        $historyId = db_next_id('SEQ_MEDICAL_HISTORY');
        db_exec('INSERT INTO MEDICAL_HISTORY (MedicalHistory_ID, Person_ID) VALUES (:h, :p)',
                array(':h' => $historyId, ':p' => $studentId));
    }

    foreach ($lists as $table => $def) {          // table / column names come from the fixed list above
        db_exec('DELETE FROM ' . $table . ' WHERE MedicalHistory_ID = :h', array(':h' => $historyId));
        foreach ($def[1] as $value) {
            db_exec('INSERT INTO ' . $table . ' (MedicalHistory_ID, ' . $def[0] . ') VALUES (:h, :v)',
                    array(':h' => $historyId, ':v' => $value));
        }
    }
}
