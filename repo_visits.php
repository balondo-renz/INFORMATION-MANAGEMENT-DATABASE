<?php
/**
 * Visits: searching, reading one visit with all its details,
 * validating the "new visit" form and saving it.
 */

// Visit types as stored in VISIT (flag column => label shown to staff).
function visit_type_columns()
{
    return array(
        'consultation'     => array('col' => 'Is_Consultation',     'label' => 'Consultation'),
        'medicine_request' => array('col' => 'Is_Medicine_Request', 'label' => 'Medicine request'),
        'first_aid'        => array('col' => 'Is_First_Aid',        'label' => 'First aid'),
        'routine_check'    => array('col' => 'Is_Routine_Check',    'label' => 'Routine check'),
    );
}

/** Labels of the types flagged on a visit row, e.g. array('Consultation', 'First aid'). */
function visit_type_labels($row)
{
    $labels = array();
    foreach (visit_type_columns() as $type) {
        if (is_yes($row[strtoupper($type['col'])])) {
            $labels[] = $type['label'];
        }
    }
    return $labels;
}

// ---- Reading ---------------------------------------------------------------

/** Most recent visits (dashboard). */
function visit_recent($limit)
{
    return visit_search(array('q' => '', 'from' => '', 'to' => '', 'type' => ''), $limit);
}

/**
 * Search visits. $filters: q (name or concern), from / to (YYYY-MM-DD), type (key of visit_type_columns).
 */
function visit_search($filters, $limit = 200)
{
    $where = array('1 = 1');
    $binds = array();

    if ($filters['q'] !== '') {
        $where[] = "(UPPER(p.Firstname || ' ' || p.Lastname) LIKE :q1 OR UPPER(v.Concern) LIKE :q2)";
        $binds[':q1'] = '%' . strtoupper($filters['q']) . '%';
        $binds[':q2'] = '%' . strtoupper($filters['q']) . '%';
    }
    if ($filters['from'] !== '') {
        $where[] = "v.Visit_Date >= TO_DATE(:dfrom, 'YYYY-MM-DD')";
        $binds[':dfrom'] = $filters['from'];
    }
    if ($filters['to'] !== '') {
        $where[] = "v.Visit_Date <= TO_DATE(:dto, 'YYYY-MM-DD')";
        $binds[':dto'] = $filters['to'];
    }
    $types = visit_type_columns();
    if ($filters['type'] !== '' && isset($types[$filters['type']])) {
        $where[] = 'v.' . $types[$filters['type']]['col'] . " = 'Y'";   // column comes from the whitelist above
    }

    $sql = "SELECT * FROM (
                SELECT v.Visit_ID,
                       TO_CHAR(v.Visit_Date, 'YYYY-MM-DD') AS VISIT_DATE,
                       v.Visit_Time,
                       p.Firstname || ' ' || p.Lastname AS PATIENT,
                       p.Person_Type,
                       v.Concern,
                       v.Was_EarlyDismissed,
                       v.Is_Consultation, v.Is_Medicine_Request, v.Is_First_Aid, v.Is_Routine_Check
                  FROM VISIT v
                  JOIN PERSON p ON p.Person_ID = v.Person_ID
                 WHERE " . implode(' AND ', $where) . "
                 ORDER BY v.Visit_Date DESC, v.Visit_Time DESC, v.Visit_ID DESC
            ) WHERE ROWNUM <= " . (int) $limit;

    return db_all($sql, $binds);
}

/**
 * One visit with everything attached to it. Returns null if the visit does not exist.
 */
function visit_get($visitId)
{
    $b = array(':id' => $visitId);

    $visit = db_one(
        "SELECT v.Visit_ID, v.Person_ID,
                TO_CHAR(v.Visit_Date, 'YYYY-MM-DD') AS VISIT_DATE,
                v.Visit_Time, v.Concern, v.Was_EarlyDismissed,
                v.Is_Consultation, v.Is_Medicine_Request, v.Is_First_Aid, v.Is_Routine_Check,
                p.Firstname || ' ' || p.Lastname AS PATIENT, p.Person_Type
           FROM VISIT v
           JOIN PERSON p ON p.Person_ID = v.Person_ID
          WHERE v.Visit_ID = :id", $b);
    if (!$visit) {
        return null;
    }

    $visit['ALLERGIES'] = db_all(
        "SELECT a.Allergy
           FROM MEDICAL_HISTORY mh
           JOIN MH_ALLERGY a ON a.MedicalHistory_ID = mh.MedicalHistory_ID
          WHERE mh.Person_ID = :pid
          ORDER BY a.Allergy", array(':pid' => $visit['PERSON_ID']));

    $visit['CONSULTATION'] = db_one(
        "SELECT c.Practitioner_Notes, pe.Firstname || ' ' || pe.Lastname AS PRACTITIONER
           FROM CONSULTATION c
           JOIN PERSON pe ON pe.Person_ID = c.Employee_ID
          WHERE c.Visit_ID = :id", $b);

    $visit['DIAGNOSES'] = db_all(
        'SELECT Diagnosis FROM PRACTITIONER_DIAGNOSIS WHERE Visit_ID = :id ORDER BY Diagnosis', $b);

    $visit['FIRST_AID'] = db_one(
        "SELECT f.Injury_Type, f.Incident_Description, f.Consciousness_Status,
                pe.Firstname || ' ' || pe.Lastname AS PRACTITIONER,
                vs.Firstname || ' ' || vs.Lastname AS VOLUNTEER
           FROM FIRST_AID f
           JOIN PERSON pe ON pe.Person_ID = f.Employee_ID
           LEFT JOIN PERSON vs ON vs.Person_ID = f.Student_ID
          WHERE f.Visit_ID = :id", $b);

    $visit['ROUTINE_CHECK'] = db_one(
        "SELECT r.Systolic, r.Diastolic, r.Temperature, r.Pulse_Rate, r.Respiratory_Rate, r.Remarks,
                pe.Firstname || ' ' || pe.Lastname AS PRACTITIONER
           FROM ROUTINE_CHECK r
           JOIN PERSON pe ON pe.Person_ID = r.Employee_ID
          WHERE r.Visit_ID = :id", $b);

    $visit['MEDICINE_REQUEST'] = db_one(
        'SELECT Request_Status FROM MEDICINE_REQUEST WHERE Visit_ID = :id', $b);

    $visit['REQUEST_ITEMS'] = db_all(
        "SELECT i.RequestItem_ID, m.Medicine_Name, i.Quantity_Requested,
                NVL((SELECT SUM(d.Quantity_Dispensed)
                       FROM MEDICINE_DISPENSEMENT d
                      WHERE d.RequestItem_ID = i.RequestItem_ID), 0) AS DISPENSED
           FROM MEDICINE_REQUEST_ITEM i
           JOIN MEDICINE m ON m.Medicine_ID = i.Medicine_ID
          WHERE i.Visit_ID = :id
          ORDER BY i.RequestItem_ID", $b);

    $visit['TREATMENTS'] = db_all(
        "SELECT tt.TreatmentType_Name, t.Treatment_Description,
                pe.Firstname || ' ' || pe.Lastname AS PRACTITIONER
           FROM TREATMENT t
           JOIN TREATMENT_TYPE tt ON tt.TreatmentType_ID = t.TreatmentType_ID
           JOIN PERSON pe ON pe.Person_ID = t.Employee_ID
          WHERE t.Visit_ID = :id
          ORDER BY t.Treatment_ID", $b);

    return $visit;
}

// ---- New-visit form: input, validation, saving -----------------------------

/** Starting values for an empty form. */
function visit_defaults()
{
    return array(
        'person_id' => '', 'visit_date' => date('Y-m-d'), 'visit_time' => date('H:i'),
        'concern' => '', 'early_dismissed' => false, 'types' => array(),
        'practitioner_id' => '',
        'notes' => '', 'diagnoses' => array(),
        'items' => array(),
        'fa_injury' => '', 'fa_desc' => '', 'fa_conscious' => 'Alert', 'fa_student' => '',
        'rc_sys' => '', 'rc_dia' => '', 'rc_temp' => '', 'rc_pulse' => '', 'rc_resp' => '', 'rc_remarks' => '',
        'tr_type' => '', 'tr_desc' => '',
    );
}

/** Reads and normalises the submitted form. */
function visit_input_from_post()
{
    $in = visit_defaults();

    $in['person_id']       = clean($_POST, 'person_id');
    $in['visit_date']      = clean($_POST, 'visit_date');
    $in['visit_time']      = clean($_POST, 'visit_time');
    $in['concern']         = clean($_POST, 'concern');
    $in['early_dismissed'] = isset($_POST['early_dismissed']);
    $in['practitioner_id'] = clean($_POST, 'practitioner_id');

    // Only keep type keys we know about.
    $posted = isset($_POST['types']) && is_array($_POST['types']) ? $_POST['types'] : array();
    $in['types'] = array_values(array_intersect($posted, array_keys(visit_type_columns())));

    // Consultation
    $in['notes'] = clean($_POST, 'notes');
    foreach (preg_split('/\r\n|\r|\n/', val($_POST, 'diagnoses', '')) as $line) {
        $line = trim($line);
        if ($line !== '') {
            $in['diagnoses'][] = $line;
        }
    }
    $in['diagnoses'] = array_values(array_unique($in['diagnoses']));

    // Medicine request items (parallel arrays from the form)
    $meds = isset($_POST['req_medicine']) && is_array($_POST['req_medicine']) ? $_POST['req_medicine'] : array();
    $qtys = isset($_POST['req_qty'])      && is_array($_POST['req_qty'])      ? $_POST['req_qty']      : array();
    foreach ($meds as $i => $medicineId) {
        $medicineId = trim($medicineId);
        $qty = isset($qtys[$i]) ? trim($qtys[$i]) : '';
        if ($medicineId !== '' || $qty !== '') {
            $in['items'][] = array('medicine_id' => $medicineId, 'qty' => $qty);
        }
    }

    // First aid, routine check, treatment
    foreach (array('fa_injury', 'fa_desc', 'fa_conscious', 'fa_student',
                   'rc_sys', 'rc_dia', 'rc_temp', 'rc_pulse', 'rc_resp', 'rc_remarks',
                   'tr_type', 'tr_desc') as $field) {
        $in[$field] = clean($_POST, $field);
    }

    return $in;
}

/** Returns a list of error messages (empty array = valid). */
function visit_validate($in)
{
    $errors = array();
    $has = function ($type) use ($in) {
        return in_array($type, $in['types'], true);
    };

    // -- Visit header
    if ($in['person_id'] === '' || !db_one('SELECT 1 AS X FROM PERSON WHERE Person_ID = :id', array(':id' => $in['person_id']))) {
        $errors[] = 'Choose the patient.';
    }

    $date = DateTime::createFromFormat('Y-m-d', $in['visit_date']);
    if (!$date || $date->format('Y-m-d') !== $in['visit_date']) {
        $errors[] = 'Enter a valid visit date.';
    } elseif ($in['visit_date'] > date('Y-m-d')) {
        $errors[] = 'The visit date cannot be in the future.';
    }

    if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $in['visit_time'])) {
        $errors[] = 'Enter the visit time as HH:MM (24-hour).';
    }
    if ($in['concern'] === '') {
        $errors[] = 'Enter the patient\'s concern.';
    } elseif (strlen($in['concern']) > 500) {
        $errors[] = 'The concern is too long (500 characters maximum).';
    }
    if (!$in['types']) {
        $errors[] = 'Tick at least one visit type.';
    }

    // -- Practitioner is needed by every type except a medicine request
    $needsPractitioner = $has('consultation') || $has('first_aid') || $has('routine_check') || $in['tr_type'] !== '';
    if ($needsPractitioner && $in['practitioner_id'] === '') {
        $errors[] = 'Choose the attending practitioner.';
    }
    if ($in['practitioner_id'] !== '' && !db_one('SELECT 1 AS X FROM MEDICAL_PRACTITIONER WHERE Employee_ID = :e', array(':e' => $in['practitioner_id']))) {
        $errors[] = 'The attending practitioner must be a medical practitioner.';
    }

    // -- Consultation
    if ($has('consultation')) {
        if (strlen($in['notes']) > 1000) {
            $errors[] = 'Practitioner notes are too long (1000 characters maximum).';
        }
        foreach ($in['diagnoses'] as $diagnosis) {
            if (strlen($diagnosis) > 200) {
                $errors[] = 'Each diagnosis must be 200 characters or fewer.';
                break;
            }
        }
    }

    // -- Medicine request
    if ($has('medicine_request')) {
        if (!$in['items']) {
            $errors[] = 'Add at least one requested medicine.';
        }
        $seen = array();
        foreach ($in['items'] as $item) {
            if ($item['medicine_id'] === '' || !preg_match('/^[1-9][0-9]{0,5}$/', $item['qty'])) {
                $errors[] = 'Each requested medicine needs a medicine and a whole-number quantity above zero.';
                break;
            }
            if (isset($seen[$item['medicine_id']])) {
                $errors[] = 'A medicine is listed twice in the request.';
                break;
            }
            $seen[$item['medicine_id']] = true;
        }
    }

    // -- First aid
    if ($has('first_aid')) {
        if ($in['fa_injury'] === '') {
            $errors[] = 'Enter the injury type for the first aid record.';
        }
        if (!in_array($in['fa_conscious'], array('Alert', 'Verbal', 'Pain', 'Unresponsive'), true)) {
            $errors[] = 'Choose the consciousness status.';
        }
    }

    // -- Routine check
    if ($has('routine_check')) {
        $vitals = array($in['rc_sys'], $in['rc_dia'], $in['rc_temp'], $in['rc_pulse'], $in['rc_resp']);
        if (count(array_filter($vitals, 'strlen')) === 0) {
            $errors[] = 'Enter at least one measurement for the routine check.';
        }
        foreach (array('rc_sys' => 'Systolic', 'rc_dia' => 'Diastolic', 'rc_pulse' => 'Pulse rate', 'rc_resp' => 'Respiratory rate') as $f => $label) {
            if ($in[$f] !== '' && !preg_match('/^[0-9]{1,3}$/', $in[$f])) {
                $errors[] = $label . ' must be a whole number up to 3 digits.';
            }
        }
        if ($in['rc_sys'] !== '' && $in['rc_dia'] !== '' && (int) $in['rc_sys'] <= (int) $in['rc_dia']) {
            $errors[] = 'Systolic pressure must be higher than diastolic pressure.';
        }
        if ($in['rc_temp'] !== '' && (!is_numeric($in['rc_temp']) || $in['rc_temp'] < 30 || $in['rc_temp'] > 45)) {
            $errors[] = 'Temperature must be between 30 and 45 degrees Celsius.';
        }
    }

    // -- Treatment (optional)
    if ($in['tr_type'] !== '' && $in['tr_desc'] === '') {
        $errors[] = 'Describe the treatment given.';
    }

    return $errors;
}

/**
 * Saves the visit and every record attached to it in a single transaction.
 * Returns the new Visit_ID.
 */
function visit_create($in)
{
    return db_transaction(function () use ($in) {
        $has = function ($type) use ($in) {
            return in_array($type, $in['types'], true);
        };
        $flag = function ($type) use ($has) {
            return $has($type) ? 'Y' : 'N';
        };

        $visitId = db_next_id('SEQ_VISIT');

        db_exec(
            "INSERT INTO VISIT (Visit_ID, Person_ID, Visit_Date, Visit_Time, Concern, Was_EarlyDismissed,
                                Is_Consultation, Is_Medicine_Request, Is_First_Aid, Is_Routine_Check)
             VALUES (:id, :person, TO_DATE(:vdate, 'YYYY-MM-DD'), :vtime, :concern, :early,
                     :cons, :medreq, :fa, :rc)",
            array(
                ':id' => $visitId, ':person' => $in['person_id'],
                ':vdate' => $in['visit_date'], ':vtime' => $in['visit_time'],
                ':concern' => $in['concern'], ':early' => $in['early_dismissed'] ? 'Y' : 'N',
                ':cons' => $flag('consultation'), ':medreq' => $flag('medicine_request'),
                ':fa' => $flag('first_aid'), ':rc' => $flag('routine_check'),
            )
        );

        if ($has('consultation')) {
            db_exec(
                'INSERT INTO CONSULTATION (Visit_ID, Practitioner_Notes, Employee_ID) VALUES (:id, :notes, :emp)',
                array(':id' => $visitId, ':notes' => $in['notes'], ':emp' => $in['practitioner_id'])
            );
            foreach ($in['diagnoses'] as $diagnosis) {
                db_exec(
                    'INSERT INTO PRACTITIONER_DIAGNOSIS (Visit_ID, Diagnosis) VALUES (:id, :dx)',
                    array(':id' => $visitId, ':dx' => $diagnosis)
                );
            }
        }

        if ($has('first_aid')) {
            db_exec(
                'INSERT INTO FIRST_AID (Visit_ID, Injury_Type, Incident_Description, Consciousness_Status, Student_ID, Employee_ID)
                 VALUES (:id, :injury, :descr, :conscious, :student, :emp)',
                array(
                    ':id' => $visitId, ':injury' => $in['fa_injury'], ':descr' => $in['fa_desc'],
                    ':conscious' => $in['fa_conscious'], ':student' => $in['fa_student'],   // '' is stored as NULL
                    ':emp' => $in['practitioner_id'],
                )
            );
        }

        if ($has('routine_check')) {
            db_exec(
                'INSERT INTO ROUTINE_CHECK (Visit_ID, Systolic, Diastolic, Temperature, Pulse_Rate, Respiratory_Rate, Remarks, Employee_ID)
                 VALUES (:id, :sys, :dia, :temp, :pulse, :resp, :remarks, :emp)',
                array(
                    ':id' => $visitId, ':sys' => $in['rc_sys'], ':dia' => $in['rc_dia'],
                    ':temp' => $in['rc_temp'], ':pulse' => $in['rc_pulse'], ':resp' => $in['rc_resp'],
                    ':remarks' => $in['rc_remarks'], ':emp' => $in['practitioner_id'],
                )
            );
        }

        if ($has('medicine_request')) {
            db_exec(
                "INSERT INTO MEDICINE_REQUEST (Visit_ID, Request_Status) VALUES (:id, 'Pending')",
                array(':id' => $visitId)
            );
            foreach ($in['items'] as $item) {
                db_exec(
                    'INSERT INTO MEDICINE_REQUEST_ITEM (RequestItem_ID, Visit_ID, Medicine_ID, Quantity_Requested)
                     VALUES (:item, :id, :med, :qty)',
                    array(':item' => db_next_id('SEQ_REQUEST_ITEM'), ':id' => $visitId,
                          ':med' => $item['medicine_id'], ':qty' => $item['qty'])
                );
            }
        }

        if ($in['tr_type'] !== '') {
            db_exec(
                'INSERT INTO TREATMENT (Treatment_ID, Visit_ID, TreatmentType_ID, Treatment_Description, Employee_ID)
                 VALUES (:tid, :id, :type, :descr, :emp)',
                array(':tid' => db_next_id('SEQ_TREATMENT'), ':id' => $visitId, ':type' => $in['tr_type'],
                      ':descr' => $in['tr_desc'], ':emp' => $in['practitioner_id'])
            );
        }

        return $visitId;
    });
}
