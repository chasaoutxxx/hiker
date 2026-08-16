<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3306', 'root', 'CHANGE_ME', [
    PDO::ATTR_TIMEOUT => 3,
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$pdo->exec("CREATE USER IF NOT EXISTS 'villapu3_gede'@'localhost' IDENTIFIED BY 'CHANGE_ME'");
$pdo->exec("GRANT ALL PRIVILEGES ON villapu3_gede.* TO 'villapu3_gede'@'localhost'");
$pdo->exec("GRANT ALL PRIVILEGES ON *.* TO 'villapu3_gede'@'localhost' WITH GRANT OPTION");
$pdo->exec("FLUSH PRIVILEGES");

echo "User villapu3_gede created/updated OK\n";

// Test the new user
$test = new PDO('mysql:host=127.0.0.1;port=3306;dbname=villapu3_gede', 'villapu3_gede', 'CHANGE_ME', [
    PDO::ATTR_TIMEOUT => 3,
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
echo "Connection test with villapu3_gede: OK\n";
$tables = $test->query("SHOW TABLES");
$count = 0;
foreach ($tables as $t) { $count++; }
echo "Tables found: $count\n";
