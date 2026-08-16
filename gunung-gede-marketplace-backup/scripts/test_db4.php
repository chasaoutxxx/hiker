<?php
// Try connecting via localhost (socket) vs 127.0.0.1 (TCP)
$attempts = [
    ['host' => 'localhost', 'user' => 'root', 'pass' => ''],
    ['host' => 'localhost', 'user' => 'root', 'pass' => 'CHANGE_ME'],
    ['host' => 'localhost', 'user' => 'villapu3_gede', 'pass' => 'CHANGE_ME'],
    ['host' => '127.0.0.1', 'user' => 'root', 'pass' => ''],
    ['host' => '127.0.0.1', 'user' => 'villapu3_gede', 'pass' => 'CHANGE_ME'],
];

foreach ($attempts as $a) {
    try {
        $pdo = new PDO("mysql:host={$a['host']};port=3306", $a['user'], $a['pass'], [
            PDO::ATTR_TIMEOUT => 3,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        echo "SUCCESS: {$a['host']} / {$a['user']}\n";
        exit(0);
    } catch (PDOException $e) {
        echo "FAIL: {$a['host']} / {$a['user']}: {$e->getMessage()}\n";
    }
}

echo "\nNeed to find a way to reset MySQL root password.\n";
