<?php
// Try connecting via different methods
$hosts = ['127.0.0.1', 'localhost'];
$users = ['root', 'villapu3_gede'];
$passwords = ['', 'root', 'CHANGE_ME', 'password'];
$db = 'villapu3_gede';

foreach ($hosts as $host) {
    foreach ($users as $user) {
        foreach ($passwords as $pass) {
            try {
                $pdo = new PDO("mysql:host=$host;port=3306;dbname=$db", $user, $pass, [
                    PDO::ATTR_TIMEOUT => 2,
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
                echo "SUCCESS: $host / $user / $pass\n";
                exit(0);
            } catch (PDOException $e) {
                // try next
            }
        }
    }
}

// Try without database name
foreach ($hosts as $host) {
    foreach ($users as $user) {
        foreach ($passwords as $pass) {
            try {
                $pdo = new PDO("mysql:host=$host;port=3306", $user, $pass, [
                    PDO::ATTR_TIMEOUT => 2,
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
                echo "SUCCESS (no db): $host / $user / $pass\n";
                exit(0);
            } catch (PDOException $e) {
                // try next
            }
        }
    }
}

echo "All attempts failed.\n";
