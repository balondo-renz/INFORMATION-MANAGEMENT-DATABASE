<?php

define('DB_USER', 'username ng database');          // schema that owns the C2D tables
define('DB_PASS', 'password ng database');
define('DB_DSN',  'localhost/XE');    // host/service name

// ---- Application -----------------------------------------------------------
define('APP_NAME',              'NCSHS Clinic');
define('LOW_STOCK_THRESHOLD',   50);  // usable units at or below this = "Low stock"
define('EXPIRY_WARNING_DAYS',   90);  // batches expiring within this window are flagged

date_default_timezone_set('Asia/Manila');
