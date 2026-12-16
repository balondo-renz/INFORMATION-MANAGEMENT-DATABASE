<?php
/**
 * Loaded at the top of every page: session, config, helpers, data access, layout.
 */
session_start();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/repo_lookup.php';
require_once __DIR__ . '/repo_visits.php';
require_once __DIR__ . '/repo_students.php';
require_once __DIR__ . '/repo_inventory.php';
require_once __DIR__ . '/layout.php';
