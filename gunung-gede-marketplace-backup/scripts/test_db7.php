<?php
$attempts = [
    ['host' => '127.0.0.1', 'user' => 'root', 'pass' => ''],
    ['host' => '127.0.0.1', 'user' => 'root', 'pass' => 'root'],
    ['host' => '127.0.0.1', 'user' => 'root', 'pass' => 'secret'],
    ['host' => 'localhost', 'user' => 'root', 'pass' => ''],
    ['host' => '127.0.0.1', 'user' => 'villapu3_gede', 'pass' => 'CHANGE_ME'],
    ['host' => 'localhost', 'user' => 'villapu3_gede', 'pass' => 'CHANGE_ME'],
];

foreach ($attempts as $a) {
    try {
        $pdo = @new PDO("mysql:host={$a['host']};port=3306", $a['user'], $a['pass'], [
            PDO::ATTR_TIMEOUT => 3,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        echo "SUCCESS: {$a['host']} / {$a['user']} / '{$a['pass']}'\n";
        $dbs = $pdo->query("SHOW DATABASES");
        foreach ($dbs as $db) {
            if ($db[0] == 'villapu3_gede') { echo "  *** Found villapu3_gede ***\n"; }
        }
        exit(0);
    } catch (PDOException $e) {
        echo "FAIL: {$a['host']} / {$a['user']} / '{$a['pass']}': {$e->getMessage()}\n";
    }
}
