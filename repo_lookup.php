<?php
/**
 * Read-only lists used to fill drop-downs.
 */

/** Everyone who can visit the clinic (students and employees). */
function lookup_persons()
{
    return db_all(
        "SELECT p.Person_ID,
                p.Firstname || ' ' || p.Lastname || ' (' || p.Person_Type ||
                CASE WHEN s.Grade_Level IS NOT NULL
                     THEN ', ' || s.Grade_Level || ' ' || s.Section END || ')' AS LABEL
           FROM PERSON p
           LEFT JOIN STUDENT s ON s.Student_ID = p.Person_ID
          ORDER BY p.Lastname, p.Firstname"
    );
}

/** Employees flagged as medical practitioners. */
function lookup_practitioners()
{
    return db_all(
        "SELECT mp.Employee_ID,
                p.Firstname || ' ' || p.Lastname || ' - ' || NVL(mp.Specialization, 'Practitioner') AS LABEL
           FROM MEDICAL_PRACTITIONER mp
           JOIN PERSON p ON p.Person_ID = mp.Employee_ID
          ORDER BY p.Lastname"
    );
}

function lookup_students()
{
    return db_all(
        "SELECT s.Student_ID,
                p.Firstname || ' ' || p.Lastname || ' (' || s.Grade_Level || ' ' || s.Section || ')' AS LABEL
           FROM STUDENT s
           JOIN PERSON p ON p.Person_ID = s.Student_ID
          ORDER BY p.Lastname, p.Firstname"
    );
}

function lookup_medicines()
{
    return db_all(
        "SELECT m.Medicine_ID,
                m.Medicine_Name,
                NVL(SUM(b.Quantity_Received - NVL(d.Dispensed, 0)), 0) AS AVAILABLE_STOCK
           FROM MEDICINE m
           LEFT JOIN BATCH b
                  ON b.Medicine_ID = m.Medicine_ID
                 AND b.Expiry_Date >= TRUNC(SYSDATE)
           LEFT JOIN (
                SELECT Batch_ID,
                       SUM(Quantity_Dispensed) AS Dispensed
                  FROM MEDICINE_DISPENSEMENT
                 GROUP BY Batch_ID
           ) d ON d.Batch_ID = b.Batch_ID
          GROUP BY m.Medicine_ID, m.Medicine_Name
          ORDER BY m.Medicine_Name"
    );
}

function lookup_treatment_types()
{
    return db_all('SELECT TreatmentType_ID, TreatmentType_Name FROM TREATMENT_TYPE ORDER BY TreatmentType_Name');
}
