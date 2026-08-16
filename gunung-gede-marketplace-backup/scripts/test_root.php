<?php
try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3306", 'root', 'CHANGE_ME', [
        PDO::ATTR_TIMEOUT => 3,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    echo "SUCCESS! Root connected.\n\n";
    $dbs = $pdo->query("SHOW DATABASES");
    foreach ($dbs as $db) {
        echo "  - {$db[0]}\n";
    }
} catch (PDOException $e) {
    echo "FAIL: " . $e->getMessage() . "\n";
}
