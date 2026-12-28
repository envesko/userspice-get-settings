<?php

if (!isset($user, $master_account) || !$user->isLoggedIn() || !in_array($user->data()->id, $master_account)) {
    return;
}

include __DIR__ . '/plugin_info.php';
$db = DB::getInstance();

// An inactive upgrade can still have a legacy hook or an uninstalled registration.
$started = false;
$deleteError = 'Could not start the getSettings deletion transaction.';
try {
    $started = $db->beginTransaction();
    if ($started) {
        $deleteError = 'Could not remove the getSettings registration.';
        $db->query('DELETE FROM us_plugins WHERE plugin = ?', [$plugin_name]);
        if (!$db->error()) {
            $deleteError = 'Could not remove the getSettings hooks.';
            $db->query('DELETE FROM us_plugin_hooks WHERE folder = ?', [$plugin_name]);
        }
        if (!$db->error()) {
            $deleteError = 'Could not complete the getSettings deletion transaction.';
            if ($db->commit()) {
                return;
            }
        }
    }
} catch (PDOException $e) {
    // Native prepare and transaction failures can throw instead of setting DB::error().
}

try {
    if ($started && $db->inTransaction()) {
        $db->rollBack();
    }
} finally {
    // Manager already wrote 0. Returning would remove the files and announce success.
    $usplugins[$plugin_name] = 2;
    write_php_ini($usplugins, $abs_us_root . $us_url_root . 'usersc/plugins/plugins.ini.php');
    usError($deleteError . ' The plugin files were kept. Check the database, then choose Delete again.');
    Redirect::to($us_url_root . 'users/admin.php?view=plugins');
}
