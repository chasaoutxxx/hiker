<?php
$attempts = [
    ['host' => '127.0.0.1', 'user' => 'root', 'pass' => 'secret'],
    ['host' => 'localhost', 'user' => 'root', 'pass' => 'secret'],
];

foreach ($attempts as $a) {
    try {
        $pdo = @new PDO("mysql:host={$a['host']};port=3306", $a['user'], $a['pass'], [
            PDO::ATTR_TIMEOUT => 3,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        echo "SUCCESS: {$a['host']} / {$a['user']} / {$a['pass']}\n";
        // List databases
        foreach ($pdo->query("SHOW DATABASES") as $row) {
            echo "  - {$row[0]}\n";
        }
        exit(0);
    } catch (PDOException $e) {
        echo "FAIL: {$a['host']} / {$a['user']} / {$a['pass']}: {$e->getMessage()}\n";
    }
}
