<?php

if (!isset($user, $master_account) || !$user->isLoggedIn() || !in_array($user->data()->id, $master_account)) {
    return;
}

include __DIR__ . '/plugin_info.php';
$db = DB::getInstance();

// The manager includes install.php on every activation. Keep existing migration history.
$registration = $db->query('SELECT id FROM us_plugins WHERE plugin = ?', [$plugin_name]);
if (!$registration->error() && $registration->count() === 0) {
    if ($db->insert('us_plugins', ['plugin' => $plugin_name, 'status' => 'installed'])) {
        logger($user->data()->id, 'USPlugins', $plugin_name . ' installed');
    }
}
