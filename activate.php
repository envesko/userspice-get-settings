<?php

if (!isset($user, $master_account) || !$user->isLoggedIn() || !in_array($user->data()->id, $master_account)) {
    return;
}

include __DIR__ . '/plugin_info.php';
$db = DB::getInstance();

if (!$db->update('us_plugins', ['plugin', '=', $plugin_name], ['status' => 'active'])
    || !pluginActive($plugin_name, true)) {
    // The manager enables the helper before installation and ignores include return values.
    $db->update('us_plugins', ['plugin', '=', $plugin_name], ['status' => 'uninstalled']);
    $usplugins[$plugin_name] = 2;
    write_php_ini($usplugins, $abs_us_root . $us_url_root . 'usersc/plugins/plugins.ini.php');
    usError('getSettings could not be activated. Check the plugin registration and try again.');
    logger($user->data()->id, 'USPlugins', $plugin_name . ' activation failed');
    Redirect::to($us_url_root . 'users/admin.php?view=plugins');
}

logger($user->data()->id, 'USPlugins', $plugin_name . ' activated');
