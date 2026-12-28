<?php

if (!isset($user, $master_account) || !$user->isLoggedIn() || !in_array($user->data()->id, $master_account)) {
    return;
}

include __DIR__ . '/plugin_info.php';
// Manager sets 0 before permanent deletion. Let delete.php clean up both tables together.
if (($usplugins[$plugin_name] ?? null) === 0) {
    return;
}

$db = DB::getInstance();
// deRegisterHooks uses the same DB handle and resets the preceding query's error.
try {
    $registrationFailed = $db->query('DELETE FROM us_plugins WHERE plugin = ?', [$plugin_name])->error();
} catch (PDOException $e) {
    $registrationFailed = true;
}

try {
    deRegisterHooks($plugin_name);
    $hooksFailed = $db->error();
} catch (PDOException $e) {
    $hooksFailed = true;
}

if ($registrationFailed || $hooksFailed) {
    $problem = 'getSettings cleanup is incomplete.';
    if ($registrationFailed) {
        $problem .= ' Could not remove the registration.';
    }
    if ($hooksFailed) {
        $problem .= ' Could not disable the hooks.';
    }
    usError($problem . ' Check the database, then activate and deactivate the plugin again.');
    Redirect::to($us_url_root . 'users/admin.php?view=plugins');
}
logger($user->data()->id, 'USPlugins', $plugin_name . ' deactivated');
