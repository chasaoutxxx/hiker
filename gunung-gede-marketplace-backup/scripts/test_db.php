<?php
$host = '127.0.0.1';
$port = 3306;
$db = 'villapu3_gede';

$attempts = [
    ['user' => 'root', 'pass' => ''],
    ['user' => 'root', 'pass' => 'root'],
    ['user' => 'root', 'pass' => 'password'],
    ['user' => 'root', 'pass' => 'admin'],
    ['user' => 'villapu3_gede', 'pass' => 'CHANGE_ME'],
];

foreach ($attempts as $a) {
    try {
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db", $a['user'], $a['pass'], [
            PDO::ATTR_TIMEOUT => 2,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        echo "SUCCESS: {$a['user']} / {$a['pass']}\n";
        exit(0);
    } catch (PDOException $e) {
        echo "FAIL: {$a['user']} / {$a['pass']}: {$e->getMessage()}\n";
    }
}
echo "\nNo valid credentials found.\n";
