<?php
/**
 * Thin wrapper around OCI8.
 *
 * Every statement runs with OCI_NO_AUTO_COMMIT, so nothing is saved until
 * db_transaction() commits. Reads and writes therefore behave the same way
 * and a failed write is always rolled back.
 *
 * Bind variables use Oracle's named style:  WHERE Visit_ID = :id
 * and are passed as array(':id' => 5).
 */

/** Opens (once) and returns the Oracle connection. */
function db_connect()
{
    static $conn = null;
    if ($conn !== null) {
        return $conn;
    }

    $conn = @oci_connect(DB_USER, DB_PASS, DB_DSN, 'AL32UTF8');
    if (!$conn) {
        $e = oci_error();
        die('Cannot connect to Oracle: ' . htmlspecialchars($e['message']));
    }
    return $conn;
}

/** Returns the Oracle error text for a statement (or for the connection). */
function db_error_message($resource = null)
{
    $e = $resource ? oci_error($resource) : oci_error();
    return $e ? $e['message'] : 'Unknown database error';
}

/** Parses, binds and executes a statement. Returns the statement handle. */
function db_run($sql, $binds = array())
{
    $stmt = oci_parse(db_connect(), $sql);
    if (!$stmt) {
        throw new Exception(db_error_message(db_connect()));
    }

    foreach ($binds as $name => $ignored) {
        oci_bind_by_name($stmt, $name, $binds[$name], -1);
    }

    if (!oci_execute($stmt, OCI_NO_AUTO_COMMIT)) {
        $message = db_error_message($stmt);
        oci_free_statement($stmt);
        throw new Exception($message);
    }
    return $stmt;
}

/** SELECT -> array of rows. Column names are UPPERCASE keys. */
function db_all($sql, $binds = array())
{
    $stmt = db_run($sql, $binds);
    $rows = array();
    while (($row = oci_fetch_assoc($stmt)) !== false) {
        $rows[] = $row;
    }
    oci_free_statement($stmt);
    return $rows;
}

/** SELECT -> first row, or null when nothing matches. */
function db_one($sql, $binds = array())
{
    $rows = db_all($sql, $binds);
    return $rows ? $rows[0] : null;
}

/** INSERT / UPDATE / DELETE -> number of affected rows. */
function db_exec($sql, $binds = array())
{
    $stmt = db_run($sql, $binds);
    $count = oci_num_rows($stmt);
    oci_free_statement($stmt);
    return $count;
}

/** Next value of a sequence, e.g. db_next_id('SEQ_VISIT'). */
function db_next_id($sequence)
{
    if (!preg_match('/^[A-Z_]+$/', $sequence)) {
        throw new Exception('Invalid sequence name.');
    }
    $row = db_one('SELECT ' . $sequence . '.NEXTVAL AS ID FROM DUAL');
    return (int) $row['ID'];
}

/**
 * Runs $callback inside one transaction: commit on success,
 * rollback (and re-throw) on any exception.
 */
function db_transaction($callback)
{
    try {
        $result = call_user_func($callback);
        if (!oci_commit(db_connect())) {
            throw new Exception(db_error_message(db_connect()));
        }
        return $result;
    } catch (Exception $e) {
        oci_rollback(db_connect());
        throw $e;
    }
}
