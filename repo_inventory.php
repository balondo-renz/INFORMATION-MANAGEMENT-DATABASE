<?php
/**
 * Inventory: stock per batch / medicine, pending requests, and dispensing.
 *
 * Stock is never stored. Remaining stock of a batch is always
 *     BATCH.Quantity_Received - SUM(MEDICINE_DISPENSEMENT.Quantity_Dispensed)
 * so it cannot drift out of sync with the dispensing records.
 */

// ---- Expiry helpers ----------------------------------------------------------

/** 'expired', 'soon' (inside the warning window) or 'ok'. */
function expiry_status($ymd)
{
    $today = new DateTime(date('Y-m-d'));
    $expiry = DateTime::createFromFormat('Y-m-d', $ymd);
    if (!$expiry) {
        return 'ok';
    }
    $days = (int) $today->diff($expiry)->format('%r%a');   // negative when already past
    if ($days < 0) {
        return 'expired';
    }
    return $days <= EXPIRY_WARNING_DAYS ? 'soon' : 'ok';
}

// ---- Stock overview --------------------------------------------------------

/**
 * One row per medicine (including medicines with no batch yet), each with its batches.
 *
 * Added keys on every medicine row:
 *   BATCHES   list of batch rows (REMAINING, EXPIRY_STATUS ...)
 *   USABLE    units in unexpired batches
 *   EXPIRED   units sitting in expired batches
 *   NEXT_EXPIRY  earliest expiry among batches that still have usable stock
 *   STOCK_STATUS  'out' | 'low' | 'ok'
 *   EXPIRING_SOON  true when usable stock expires inside the warning window
 */
function inventory_overview()
{
    $rows = db_all(
        "SELECT m.Medicine_ID, m.Medicine_Name, g.Generic_Name,
                b.Batch_ID, b.Batch_Number,
                TO_CHAR(b.Expiry_Date, 'YYYY-MM-DD') AS EXPIRY,
                b.Quantity_Received,
                b.Quantity_Received - NVL(x.Dispensed, 0) AS REMAINING
           FROM MEDICINE m
           JOIN GENERIC_MEDICINE g ON g.GenericMedicine_ID = m.GenericMedicine_ID
           LEFT JOIN BATCH b ON b.Medicine_ID = m.Medicine_ID
           LEFT JOIN (SELECT Batch_ID, SUM(Quantity_Dispensed) AS Dispensed
                        FROM MEDICINE_DISPENSEMENT
                       GROUP BY Batch_ID) x ON x.Batch_ID = b.Batch_ID
          ORDER BY m.Medicine_Name, b.Expiry_Date"
    );

    $medicines = array();
    foreach ($rows as $row) {
        $id = $row['MEDICINE_ID'];
        if (!isset($medicines[$id])) {
            $medicines[$id] = array(
                'MEDICINE_ID' => $id, 'MEDICINE_NAME' => $row['MEDICINE_NAME'], 'GENERIC_NAME' => $row['GENERIC_NAME'],
                'BATCHES' => array(), 'USABLE' => 0, 'EXPIRED' => 0, 'NEXT_EXPIRY' => null, 'EXPIRING_SOON' => false,
            );
        }
        if ($row['BATCH_ID'] === null) {
            continue;   // medicine has no batch yet
        }

        $row['EXPIRY_STATUS'] = expiry_status($row['EXPIRY']);
        $medicines[$id]['BATCHES'][] = $row;

        if ($row['EXPIRY_STATUS'] === 'expired') {
            $medicines[$id]['EXPIRED'] += $row['REMAINING'];
            continue;
        }
        $medicines[$id]['USABLE'] += $row['REMAINING'];
        if ($row['REMAINING'] > 0) {
            if ($medicines[$id]['NEXT_EXPIRY'] === null || $row['EXPIRY'] < $medicines[$id]['NEXT_EXPIRY']) {
                $medicines[$id]['NEXT_EXPIRY'] = $row['EXPIRY'];
            }
            if ($row['EXPIRY_STATUS'] === 'soon') {
                $medicines[$id]['EXPIRING_SOON'] = true;
            }
        }
    }

    foreach ($medicines as $id => $m) {
        if ($m['USABLE'] <= 0) {
            $medicines[$id]['STOCK_STATUS'] = 'out';
        } elseif ($m['USABLE'] <= LOW_STOCK_THRESHOLD) {
            $medicines[$id]['STOCK_STATUS'] = 'low';
        } else {
            $medicines[$id]['STOCK_STATUS'] = 'ok';
        }
    }
    return array_values($medicines);
}

// ---- Requests waiting to be dispensed ----------------------------------------

/** SQL fragment: request items still owed to the patient. */
function request_item_select()
{
    return "SELECT i.RequestItem_ID, i.Visit_ID, i.Medicine_ID, m.Medicine_Name,
                   i.Quantity_Requested,
                   NVL(d.Dispensed, 0) AS DISPENSED,
                   i.Quantity_Requested - NVL(d.Dispensed, 0) AS OUTSTANDING,
                   TO_CHAR(v.Visit_Date, 'YYYY-MM-DD') AS VISIT_DATE,
                   p.Firstname || ' ' || p.Lastname AS PATIENT,
                   r.Request_Status
              FROM MEDICINE_REQUEST_ITEM i
              JOIN MEDICINE_REQUEST r ON r.Visit_ID = i.Visit_ID
              JOIN VISIT v ON v.Visit_ID = i.Visit_ID
              JOIN PERSON p ON p.Person_ID = v.Person_ID
              JOIN MEDICINE m ON m.Medicine_ID = i.Medicine_ID
              LEFT JOIN (SELECT RequestItem_ID, SUM(Quantity_Dispensed) AS Dispensed
                           FROM MEDICINE_DISPENSEMENT
                          GROUP BY RequestItem_ID) d ON d.RequestItem_ID = i.RequestItem_ID";
}

/** Items that still have a quantity to hand out (denied requests excluded). */
function request_items_pending()
{
    return db_all(
        request_item_select() . "
          WHERE i.Quantity_Requested > NVL(d.Dispensed, 0)
            AND r.Request_Status <> 'Denied'
          ORDER BY v.Visit_Date, v.Visit_ID, i.RequestItem_ID"
    );
}

function request_item_get($itemId)
{
    return db_one(request_item_select() . ' WHERE i.RequestItem_ID = :id', array(':id' => $itemId));
}

/** Unexpired batches of a medicine that still have stock, earliest expiry first. */
function batches_available($medicineId)
{
    return db_all(
        "SELECT * FROM (
             SELECT b.Batch_ID, b.Batch_Number,
                    TO_CHAR(b.Expiry_Date, 'YYYY-MM-DD') AS EXPIRY,
                    b.Quantity_Received - NVL((SELECT SUM(d.Quantity_Dispensed)
                                                 FROM MEDICINE_DISPENSEMENT d
                                                WHERE d.Batch_ID = b.Batch_ID), 0) AS REMAINING
               FROM BATCH b
              WHERE b.Medicine_ID = :med
                AND b.Expiry_Date >= TRUNC(SYSDATE)
         ) WHERE REMAINING > 0
         ORDER BY EXPIRY", array(':med' => $medicineId)
    );
}

// ---- Dispensing --------------------------------------------------------------

/** Validates the dispense form. Returns a list of messages (empty = valid). */
function dispense_validate($in)
{
    $errors = array();
    if ($in['batch_id'] === '') {
        $errors[] = 'Choose the batch to take the medicine from.';
    }
    if (!preg_match('/^[1-9][0-9]{0,5}$/', $in['qty'])) {
        $errors[] = 'Enter a whole-number quantity above zero.';
    }
    if ($in['practitioner_id'] === '') {
        $errors[] = 'Choose who is dispensing.';
    }
    $date = DateTime::createFromFormat('Y-m-d', $in['date']);
    if (!$date || $date->format('Y-m-d') !== $in['date']) {
        $errors[] = 'Enter a valid date.';
    }
    if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $in['time'])) {
        $errors[] = 'Enter the time as HH:MM (24-hour).';
    }
    return $errors;
}

/**
 * Records one dispensing and updates the request status, all in one transaction.
 * The batch row is locked first so two staff members cannot take the same stock.
 * Throws UserError when a business rule is broken.
 */
function dispense_item($itemId, $in)
{
    db_transaction(function () use ($itemId, $in) {
        // 1. Lock the batch, then read the figures we depend on.
        $batch = db_one(
            "SELECT Batch_ID, Medicine_ID, TO_CHAR(Expiry_Date, 'YYYY-MM-DD') AS EXPIRY
               FROM BATCH WHERE Batch_ID = :b FOR UPDATE", array(':b' => $in['batch_id']));
        $item = request_item_get($itemId);

        if (!$batch || !$item) {
            throw new UserError('The request item or batch no longer exists.');
        }
        if ($batch['MEDICINE_ID'] != $item['MEDICINE_ID']) {
            throw new UserError('That batch is a different medicine from the one requested.');
        }
        if (expiry_status($batch['EXPIRY']) === 'expired') {
            throw new UserError('That batch has expired and cannot be dispensed.');
        }
        if ($item['REQUEST_STATUS'] === 'Denied') {
            throw new UserError('This request was denied.');
        }
        if (!db_one('SELECT 1 AS X FROM MEDICAL_PRACTITIONER WHERE Employee_ID = :e', array(':e' => $in['practitioner_id']))) {
            throw new UserError('Only a medical practitioner can dispense medicine.');
        }

        $remaining = db_one(
            'SELECT b.Quantity_Received - NVL((SELECT SUM(d.Quantity_Dispensed)
                                                 FROM MEDICINE_DISPENSEMENT d
                                                WHERE d.Batch_ID = b.Batch_ID), 0) AS REMAINING
               FROM BATCH b WHERE b.Batch_ID = :b', array(':b' => $in['batch_id']));

        $qty = (int) $in['qty'];
        if ($qty > (int) $item['OUTSTANDING']) {
            throw new UserError('Only ' . $item['OUTSTANDING'] . ' unit(s) are still owed on this request.');
        }
        if ($qty > (int) $remaining['REMAINING']) {
            throw new UserError('That batch only has ' . $remaining['REMAINING'] . ' unit(s) left.');
        }

        // 2. Record the dispensing.
        db_exec(
            "INSERT INTO MEDICINE_DISPENSEMENT (MedicineDispensing_ID, RequestItem_ID, Batch_ID,
                                              Date_Issued, Time_Issued, Quantity_Dispensed, Employee_ID)
             VALUES (:id, :item, :batch, TO_DATE(:d, 'YYYY-MM-DD'), :t, :qty, :emp)",
            array(':id' => db_next_id('SEQ_DISPENSING'), ':item' => $itemId, ':batch' => $in['batch_id'],
                  ':d' => $in['date'], ':t' => $in['time'], ':qty' => $qty, ':emp' => $in['practitioner_id'])
        );

        // 3. Fulfilled when every item is covered, otherwise partially fulfilled.
        db_exec(
            "UPDATE MEDICINE_REQUEST r
                SET r.Request_Status =
                    CASE WHEN (SELECT COUNT(*)
                                 FROM MEDICINE_REQUEST_ITEM i
                                WHERE i.Visit_ID = r.Visit_ID
                                  AND i.Quantity_Requested >
                                      NVL((SELECT SUM(d.Quantity_Dispensed)
                                             FROM MEDICINE_DISPENSEMENT d
                                            WHERE d.RequestItem_ID = i.RequestItem_ID), 0)) = 0
                         THEN 'Fulfilled'
                         ELSE 'Partially Fulfilled' END
              WHERE r.Visit_ID = :v", array(':v' => $item['VISIT_ID'])
        );
    });
}
