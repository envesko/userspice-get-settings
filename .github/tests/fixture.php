<?php

// One CLI process per request so a redirect or JSON exit really stops the caller.
if (PHP_SAPI !== 'cli' || $argc !== 3) {
    exit(1);
}

// Match the shared UserSpice result/error state. Native prepare failures can throw.
class DB
{
    private bool $failed = false;
    private array $rows = [];
    private int $count = 0;

    public function __construct(public PDO $pdo) {}
    public static function getInstance() { return $GLOBALS['db']; }
    public function beginTransaction() { return $this->pdo->beginTransaction(); }
    public function commit() { return $this->pdo->commit(); }
    public function inTransaction() { return $this->pdo->inTransaction(); }
    public function rollBack() { return $this->pdo->rollBack(); }
    public function error() { return $this->failed; }
    public function count() { return $this->count; }
    public function first() { return $this->rows[0] ?? []; }

    public function query($sql, $params)
    {
        $this->failed = false;
        $this->rows = [];
        $this->count = 0;
        $statement = $this->pdo->prepare($sql);
        try {
            $statement->execute($params);
            $this->rows = $statement->fetchAll(PDO::FETCH_OBJ);
            $this->count = $statement->columnCount() ? count($this->rows) : $statement->rowCount();
        } catch (PDOException $e) {
            $this->failed = true;
        }
        return $this;
    }
}

function deRegisterHooks($plugin)
{
    DB::getInstance()->query('UPDATE us_plugin_hooks SET disabled = 1 WHERE folder = ?', [$plugin]);
}

function logger($id, $type, $note)
{
    DB::getInstance()->query('INSERT INTO events VALUES (?, ?)', [$type, $note]);
}

function usError($message)
{
    logger(0, 'flash', $message);
}

function write_php_ini($plugins, $file)
{
    logger(0, 'ini', $plugins['getsettings']);
}

class Redirect
{
    public static function to($url) { exit('redirect ' . $url); }
}

$db = new DB(new PDO('sqlite:' . $argv[1]));
$user = new class {
    public function isLoggedIn() { return true; }
    public function data() { return (object) ['id' => 1]; }
};
$master_account = [1];
$abs_us_root = sys_get_temp_dir();
$us_url_root = '/';
$plugin = 'getsettings';
$dir = dirname(__DIR__, 2);
$action = $argv[2];

if ($action === 'download') {
    function usOpenTempZipFile() {}
    $mig = $dir . '/migrate.php';
    $zipFile = tempnam(sys_get_temp_dir(), 'userspice_');
    file_put_contents($zipFile, 'synthetic download');
    $newCrc = base64_encode(hash_file('sha256', $zipFile));
    register_shutdown_function(static function () use ($zipFile) {
        if (is_file($zipFile)) {
            throw new RuntimeException('Downloader temporary file was left behind');
        }
    });
    include $mig;
    unlink($zipFile);
    exit(json_encode(['success' => true, 'url' => '/configure']));
}

$view = 'plugins';
if ($action === 'delete' || $action === 'deactivate') {
    $usplugins = [$plugin => $action === 'delete' ? 0 : 2];
    include $dir . '/uninstall.php';
    if ($action === 'delete') {
        include $dir . '/delete.php';
    }
    exit('manager success');
}

if ($action === 'activate') {
    $activate = 'Activate';
    include $dir . '/migrate.php';
    exit('manager success');
}

// A nested include can have the same request parameters without being a download.
$view = 'updates';
$_POST = ['type' => 'plugin', 'reserved' => $plugin];
$mig = $dir . '/migrate.php';
include $mig;
echo 'continued';
