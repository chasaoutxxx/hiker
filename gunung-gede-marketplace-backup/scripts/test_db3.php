<?php
$attempts = [
    ['user' => 'gede_app', 'pass' => '', 'db' => 'villapu3_gede'],
    ['user' => 'gede_app', 'pass' => '', 'db' => 'gunung_gede_marketplace'],
    ['user' => 'root', 'pass' => '', 'db' => 'villapu3_gede'],
    ['user' => 'villapu3_gede', 'pass' => 'CHANGE_ME', 'db' => 'villapu3_gede'],
];

foreach ($attempts as $a) {
    try {
        $pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname={$a['db']}", $a['user'], $a['pass'], [
            PDO::ATTR_TIMEOUT => 3,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        echo "SUCCESS: {$a['user']} / {$a['pass']} / {$a['db']}\n";
    } catch (PDOException $e) {
        echo "FAIL: {$a['user']} / {$a['pass']} / {$a['db']}: " . $e->getMessage() . "\n";
    }
}

// Try to find any database
try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3306", 'root', '', [PDO::ATTR_TIMEOUT => 3, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo "Connected as root (no db). Listing databases:\n";
    foreach ($pdo->query("SHOW DATABASES") as $row) {
        echo "  - {$row[0]}\n";
    }
} catch (Exception $e) {
    echo "Root (no db) failed: " . $e->getMessage() . "\n";
}
