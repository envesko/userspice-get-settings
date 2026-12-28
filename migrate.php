<?php

if (!isset($user, $master_account) || !$user->isLoggedIn() || !in_array($user->data()->id, $master_account)) {
    return;
}

// Match the stock parser's own helper and include path. Other callers can also have ZIP variables.
$getSettingsDownload = function_exists('usOpenTempZipFile')
    && is_string($mig ?? null) && realpath($mig) === __FILE__;
$getSettingsActivation = ($view ?? null) === 'plugins' && ($plugin ?? null) === 'getsettings' && !empty($activate);

// The Updates page includes other plugins in the same scope.
$getSettingsError = (static function ($expectActive) use ($user) {
    include __DIR__ . '/plugin_info.php';
    $db = DB::getInstance();
    $failure = 'Could not read the getSettings migration history.';
    try {
        $query = $db->query('SELECT id, updates FROM us_plugins WHERE plugin = ? AND status = ?', [$plugin_name, 'active']);
        if ($query->error() || $query->count() > 1) {
            return $failure;
        }
        if (!$query->count()) {
            return $expectActive ? $failure : null;
        }
        $registration = $query->first();
        $original = $registration->updates ?? '';
        $history = $original === '' ? [] : json_decode($original);
        if (!is_array($history)) {
            return 'The getSettings migration history is invalid. Repair it before retrying.';
        }
        if (in_array('00001', $history, true)) {
            return null;
        }
        $history[] = '00001';
        $updated = json_encode($history);
        if ($updated === false) {
            return 'Could not encode the getSettings migration history. Repair it before retrying.';
        }

        // 1.001 registered a file that never shipped. This also removes disabled copies.
        $failure = 'Could not remove the old getSettings login hook.';
        $db->query(
            'DELETE FROM us_plugin_hooks WHERE folder = ? AND page = ? AND position = ? AND hook = ?',
            [$plugin_name, 'login.php', 'bottom', 'hooks/loginbottom.php']
        );
        if ($db->error()) {
            return $failure;
        }

        // A retry can repeat the DELETE. Only mark the history we actually read.
        $failure = 'Could not record the getSettings migration.';
        $db->query(
            "UPDATE us_plugins SET updates = ?, last_check = ?
             WHERE id = ? AND status = ? AND COALESCE(updates, '') = ?",
            [$updated, date('Y-m-d H:i:s'), $registration->id, 'active', $original]
        );
        if ($db->error() || $db->count() !== 1) {
            return $failure;
        }
    } catch (PDOException $e) {
        return $failure;
    }

    logger($user->data()->id, 'Migrations', 'getsettings migration 00001 completed');
    return null;
})($getSettingsDownload || $getSettingsActivation);

if ($getSettingsError === null) {
    return;
}

if ($getSettingsDownload) {
    // The parser would otherwise remove its temporary ZIP and send success unconditionally.
    // Clean up only its verified download, including the users/parsers fallback.
    $tempDirs = [realpath(sys_get_temp_dir()), realpath($abs_us_root . $us_url_root . 'users/parsers')];
    if (is_string($zipFile ?? null) && is_file($zipFile) && !is_link($zipFile) && is_readable($zipFile)
        && in_array(realpath(dirname($zipFile)), $tempDirs, true)
        && preg_match('/^(?:userspice_[a-z0-9]+|use[0-9a-f]+\.tmp)(?:\.zip)?$/iD', basename($zipFile))
        && ($newCrc ?? null) === base64_encode(hash_file('sha256', $zipFile))) {
        @unlink($zipFile);
    }
    $getSettingsError .= ' Check the database, then retry the same package now with Update or Reload in Spice Shaker.';
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(['success' => false, 'error' => $getSettingsError]));
}

usError($getSettingsError . ' Check the database, then reapply the same version with Update or Reload in Spice Shaker.'
    . ' For manual installs, open Admin > Updates when the last check is more than three hours old.');
if ($getSettingsActivation) {
    // Stop the manager's success notice. Other includes can continue with the next plugin.
    Redirect::to($us_url_root . 'users/admin.php?view=plugins');
}
