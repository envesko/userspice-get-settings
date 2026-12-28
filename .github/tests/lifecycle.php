<?php

// Run with php .github/tests/lifecycle.php (CLI, PDO SQLite, proc_open).
if (PHP_SAPI !== 'cli') {
    exit;
}

function check($ok, $case)
{
    if (!$ok) {
        throw new RuntimeException($case);
    }
    echo "PASS $case\n";
}

function request($action)
{
    global $sql, $path;
    $sql->exec('DELETE FROM events');
    $proc = proc_open([PHP_BINARY, __DIR__ . '/fixture.php', $path, $action], [1 => ['pipe', 'w']], $pipes);
    $response = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    if (proc_close($proc) !== 0) {
        throw new RuntimeException("Failed fixture request: $action");
    }
    return $action === 'download' ? json_decode($response, true, 512, JSON_THROW_ON_ERROR) : $response;
}

function seed($status = 'uninstalled')
{
    global $sql;
    $sql->exec("DELETE FROM us_plugins; DELETE FROM us_plugin_hooks;
        INSERT INTO us_plugin_hooks VALUES ('getsettings', 'login.php', 'bottom', 'hooks/loginbottom.php', 0)");
    $sql->prepare("INSERT INTO us_plugins VALUES (7, 'getsettings', ?, ?, '2000-01-01 00:00:00')")
        ->execute([$status, '["prior",7]']);
}

function refuse($name, $operation)
{
    global $sql;
    $sql->exec("CREATE TRIGGER $name BEFORE $operation BEGIN SELECT RAISE(ABORT, 'fixture refusal'); END");
}

function value($query)
{
    global $sql;
    return $sql->query($query)->fetchColumn();
}

function events($type)
{
    global $sql;
    $query = $sql->prepare('SELECT note FROM events WHERE type = ?');
    $query->execute([$type]);
    return $query->fetchAll(PDO::FETCH_COLUMN);
}

$file = tmpfile();
$path = stream_get_meta_data($file)['uri'];
$sql = new PDO('sqlite:' . $path);
$sql->exec('CREATE TABLE us_plugins (id INTEGER PRIMARY KEY, plugin, status, updates, last_check);
    CREATE TABLE us_plugin_hooks (folder, page, position, hook, disabled);
    CREATE TABLE events (type, note)');
$manager = 'redirect /users/admin.php?view=plugins';

seed();
check(request('updates') === 'continued' && !events('flash') && !events('Migrations')
    && value('SELECT updates FROM us_plugins') === '["prior",7]'
    && value('SELECT COUNT(*) FROM us_plugin_hooks') === 1,
    'Inactive registration stays untouched during a nested migration check');

// Either table can already be empty. With both rows present a failed second delete must roll back.
foreach ([['us_plugins', 1, 0], ['us_plugin_hooks', 0, 1], ['us_plugin_hooks', 1, 1]] as [$table, $registrations, $hooks]) {
    seed();
    if (!$registrations) {
        $sql->exec('DELETE FROM us_plugins');
    }
    if (!$hooks) {
        $sql->exec('DELETE FROM us_plugin_hooks');
    }
    refuse('blocked', "DELETE ON $table");
    $response = request('delete');
    $flash = events('flash');
    check($response === $manager && events('ini') === ['2'] && !events('USPlugins')
        && count($flash) === 1 && str_contains($flash[0], 'files were kept') && str_contains($flash[0], 'Delete again')
        && str_contains($flash[0], 'registration') === ($table === 'us_plugins')
        && str_contains($flash[0], 'hooks') === ($table === 'us_plugin_hooks')
        && value('SELECT COUNT(*) FROM us_plugins') === $registrations && value('SELECT COUNT(*) FROM us_plugin_hooks') === $hooks,
        "Refused $table deletion identifies the cause, keeps the listing and rows, and prevents success");
    $sql->exec('DROP TRIGGER blocked');
    check(request('delete') === 'manager success' && !events('flash')
        && !value('SELECT COUNT(*) FROM us_plugins') && !value('SELECT COUNT(*) FROM us_plugin_hooks'),
        'Direct Delete retry clears both tables');
}

foreach ([[true, false], [false, true], [true, true]] as [$registration, $hooks]) {
    seed();
    if ($registration) {
        refuse('registration', 'DELETE ON us_plugins');
    }
    if ($hooks) {
        refuse('hooks', 'UPDATE ON us_plugin_hooks');
    }
    $response = request('deactivate');
    $flash = events('flash');
    check($response === $manager && count($flash) === 1 && !events('USPlugins')
        && str_contains($flash[0], 'registration') === $registration
        && str_contains($flash[0], 'hooks') === $hooks
        && value('SELECT COUNT(*) FROM us_plugins') === (int) $registration
        && value('SELECT disabled FROM us_plugin_hooks') === (int) !$hooks,
        'Independent cleanup and accurate errors for ' . trim(($registration ? 'registration ' : '') . ($hooks ? 'hooks' : '')));
    $sql->exec('DROP TRIGGER IF EXISTS registration; DROP TRIGGER IF EXISTS hooks');
    // Recreate the state at entry to migrate.php after Manager registers/reactivates the plugin.
    $sql->exec("INSERT OR IGNORE INTO us_plugins VALUES (7, 'getsettings', 'installed', NULL, CURRENT_TIMESTAMP);
        UPDATE us_plugins SET status='active'");
    check(request('activate') === 'manager success' && !events('flash')
        && !value('SELECT COUNT(*) FROM us_plugin_hooks')
        && value('SELECT updates FROM us_plugins') === ($registration ? '["prior",7,"00001"]' : '["00001"]')
        && request('deactivate') === 'manager success' && !events('flash') && !value('SELECT COUNT(*) FROM us_plugins'),
        'Reactivation completes the pending migration and deactivation recovers');
}

foreach (['hook', 'history', 'invalid', 'read', 'conflict'] as $fault) {
    seed('active');
    $checked = value('SELECT last_check FROM us_plugins');
    $history = '["prior",7]';
    if ($fault === 'invalid') {
        $sql->exec("UPDATE us_plugins SET updates='0'");
    } elseif ($fault === 'read') {
        $sql->exec('ALTER TABLE us_plugins RENAME TO unavailable');
    } elseif ($fault === 'conflict') {
        $history = '["prior",7,"other"]';
        $sql->exec("CREATE TRIGGER blocked AFTER DELETE ON us_plugin_hooks BEGIN
            UPDATE us_plugins SET updates='[\"prior\",7,\"other\"]'; END");
    } else {
        refuse('blocked', $fault === 'hook' ? 'DELETE ON us_plugin_hooks' : 'UPDATE ON us_plugins');
    }
    $reply = request('download');
    if ($fault === 'read') {
        $sql->exec('ALTER TABLE unavailable RENAME TO us_plugins');
    }
    check($reply['success'] === false && !isset($reply['url']) && str_contains($reply['error'], 'Reload in Spice Shaker')
        && !events('flash') && !events('Migrations')
        && value('SELECT last_check FROM us_plugins') === $checked
        && value('SELECT updates FROM us_plugins') === ($fault === 'invalid' ? '0' : $history),
        "$fault failure sends one retryable JSON error without a marker, completion log or flash");
    if ($fault === 'hook') {
        foreach (['activate' => $manager, 'updates' => 'continued'] as $action => $expectedResponse) {
            $response = request($action);
            $flash = events('flash');
            check($response === $expectedResponse && count($flash) === 1 && !events('Migrations')
                && str_contains($flash[0], 'Update or Reload in Spice Shaker')
                && str_contains($flash[0], 'Admin > Updates') && str_contains($flash[0], 'more than three hours')
                && !preg_match('/retry activation|deactivat/i', $flash[0])
                && value('SELECT status FROM us_plugins') === 'active' && value('SELECT updates FROM us_plugins') === $history,
                "$action preserves active status and history and offers both available migration retries");
        }
    }
    $sql->exec('DROP TRIGGER IF EXISTS blocked');
    if ($fault === 'invalid') {
        $sql->exec("UPDATE us_plugins SET updates='[\"prior\",7]'");
    }
    $expected = [...json_decode($history), '00001'];
    foreach ([1, 0] as $logs) {
        check(request('download')['success'] === true && count(events('Migrations')) === $logs
            && json_decode(value('SELECT updates FROM us_plugins')) === $expected
            && !value('SELECT COUNT(*) FROM us_plugin_hooks'),
            "$fault recovery and repeat preserve history with $logs new completion log(s)");
    }
}
