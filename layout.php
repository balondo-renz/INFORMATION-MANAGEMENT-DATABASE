<?php
/**
 * Shared page frame: sidebar navigation, flash messages, footer.
 */

function nav_items()
{
    return array(
        'index'      => array('index.php',      'Dashboard'),
        'students'   => array('students.php',   'Student health profiles'),
        'visits'     => array('visits.php',     'Visit log'),
        'visit_new'  => array('visit_new.php',  'Record a visit'),
        'dispense'   => array('dispense.php',   'Dispense medicine'),
        'inventory'  => array('inventory.php',  'Medicine stock'),
    );
}

function render_header($title, $active = '')
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h($title . ' | ' . APP_NAME); ?></title>
    <link rel="icon" type="image/png" href="assets/NCSHS logo.png">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <img src="assets/NCSHS logo.png" alt="NCSHS Logo" class="sidebar-logo">

            <strong><?php echo h(APP_NAME); ?></strong>
            <span>Naga City Science High School</span>
        </div>
        <nav>
            <?php foreach (nav_items() as $key => $item): ?>
                <a href="<?php echo h($item[0]); ?>"<?php echo $key === $active ? ' class="active" aria-current="page"' : ''; ?>>
                    <?php echo h($item[1]); ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <main class="content">
        <h1><?php echo h($title); ?></h1>
        <?php foreach (flash_pull() as $flash): ?>
            <div class="notice notice-<?php echo h($flash['type']); ?>" role="status"><?php echo h($flash['message']); ?></div>
        <?php endforeach; ?>
<?php
}

function render_footer()
{
    ?>
    </main>
</div>
<script src="app.js"></script>
</body>
</html>
<?php
}

/** Prints a red box listing validation errors (no output when empty). */
function render_errors($errors)
{
    if (!$errors) {
        return;
    }
    echo '<div class="notice notice-error" role="alert"><strong>Please fix the following:</strong><ul>';
    foreach ($errors as $error) {
        echo '<li>' . h($error) . '</li>';
    }
    echo '</ul></div>';
}
