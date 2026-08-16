<?php
$attempts = [
    ['host' => '127.0.0.1', 'user' => 'root', 'pass' => ''],
    ['host' => '127.0.0.1', 'user' => 'root', 'pass' => 'root'],
    ['host' => '127.0.0.1', 'user' => 'root', 'pass' => 'CHANGE_ME'],
    ['host' => '127.0.0.1', 'user' => 'villapu3_gede', 'pass' => 'CHANGE_ME'],
    ['host' => '127.0.0.1', 'user' => 'villapu3_gede', 'pass' => ''],
];

foreach ($attempts as $a) {
    try {
        $pdo = @new PDO("mysql:host={$a['host']};port=3306", $a['user'], $a['pass'], [
            PDO::ATTR_TIMEOUT => 3,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        echo "SUCCESS: {$a['user']} / '{$a['pass']}'\n";
        // Show databases
        $dbs = $pdo->query("SHOW DATABASES");
        foreach ($dbs as $db) {
            echo "  - {$db[0]}\n";
        }
        exit(0);
    } catch (PDOException $e) {
        echo "FAIL: {$a['user']} / '{$a['pass']}': {$e->getMessage()}\n";
    }
}
