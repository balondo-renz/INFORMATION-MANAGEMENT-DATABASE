<?php
/**
 * Small, page-independent helpers: escaping, flash messages, CSRF, formatting.
 */

/** Error that is safe to show to staff (validation / business-rule failures). */
class UserError extends Exception
{
}

// ---- Output ----------------------------------------------------------------

/** HTML-escape. Use on every value printed into a page. */
function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Array lookup with a default. */
function val($array, $key, $default = '')
{
    return isset($array[$key]) ? $array[$key] : $default;
}

/** 'Y'/'N' flag -> boolean. */
function is_yes($flag)
{
    return $flag === 'Y';
}

/** "2026-11-03" -> "Nov 3, 2026". */
function format_date($ymd)
{
    if (!$ymd) {
        return '';
    }
    $d = DateTime::createFromFormat('Y-m-d', $ymd);
    return $d ? $d->format('M j, Y') : $ymd;
}

/** "13:20" -> "1:20 PM". */
function format_time($hhmm)
{
    $t = DateTime::createFromFormat('H:i', $hhmm);
    return $t ? $t->format('g:i A') : $hhmm;
}

/** Builds <option> tags from rows. $selected is compared as a string. */
function options_html($rows, $valueKey, $labelKey, $selected = '', $placeholder = null)
{
    $html = '';
    if ($placeholder !== null) {
        $html .= '<option value="">' . h($placeholder) . '</option>';
    }
    foreach ($rows as $row) {
        $isSelected = ((string) $row[$valueKey] === (string) $selected) ? ' selected' : '';
        $html .= '<option value="' . h($row[$valueKey]) . '"' . $isSelected . '>'
               . h($row[$labelKey]) . '</option>';
    }
    return $html;
}

/** Colored label, e.g. badge('Low stock', 'warn'). */
function badge($text, $kind = 'neutral')
{
    return '<span class="badge badge-' . h($kind) . '">' . h($text) . '</span>';
}

// ---- Request ---------------------------------------------------------------

function is_post()
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

/** Trimmed string from $_POST / $_GET style arrays. */
function clean($array, $key)
{
    return isset($array[$key]) && !is_array($array[$key]) ? trim($array[$key]) : '';
}

// ---- Flash messages (shown once after a redirect) --------------------------

function flash_set($type, $message)
{
    $_SESSION['flash'][] = array('type' => $type, 'message' => $message);
}

function flash_pull()
{
    $messages = isset($_SESSION['flash']) ? $_SESSION['flash'] : array();
    unset($_SESSION['flash']);
    return $messages;
}

// ---- CSRF protection -------------------------------------------------------

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = md5(uniqid(mt_rand(), true));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

/** Call at the top of every POST handler. */
function csrf_verify()
{
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== val($_SESSION, 'csrf', null)) {
        header('HTTP/1.1 400 Bad Request');
        die('Invalid or expired form. Go back, refresh the page and try again.');
    }
}

// ---- Text <-> list helpers (one value per line in a textarea) --------------

/** "a\nb\n\na" -> array('a', 'b') (trimmed, blanks and duplicates removed). */
function split_lines($text)
{
    $lines = array();
    foreach (preg_split('/\r\n|\r|\n/', (string) $text) as $line) {
        $line = trim($line);
        if ($line !== '') {
            $lines[] = $line;
        }
    }
    return array_values(array_unique($lines));
}

/** array('a', 'b') -> "a\nb". */
function join_lines($items)
{
    return implode("\n", $items);
}
