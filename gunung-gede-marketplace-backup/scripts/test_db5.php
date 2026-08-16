<?php
// On Windows, MariaDB may use a named pipe
// Try connecting with 'localhost' which uses pipe on Windows
$attempts = [
    // Named pipe
    ['host' => '.', 'user' => 'root', 'pass' => ''],
    ['host' => '.', 'user' => 'villapu3_gede', 'pass' => 'CHANGE_ME'],
    // localhost via socket
    ['host' => 'localhost:/tmp/mysql.sock', 'user' => 'root', 'pass' => ''],
    ['host' => 'localhost', 'user' => 'root', 'pass' => ''],
];

foreach ($attempts as $a) {
    try {
        $pdo = @new PDO("mysql:host={$a['host']};port=3306", $a['user'], $a['pass'], [
            PDO::ATTR_TIMEOUT => 3,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        echo "SUCCESS: {$a['host']} / {$a['user']}\n";
        exit(0);
    } catch (PDOException $e) {
        echo "FAIL: {$a['host']} / {$a['user']}: {$e->getMessage()}\n";
    } catch (Exception $e) {
        echo "FAIL: {$a['host']} / {$a['user']}: {$e->getMessage()}\n";
    }
}

// Check if there's a my.ini with password
$myIni = @file_get_contents('C:/xampp/mysql/bin/my.ini');
if ($myIni && preg_match('/password\s*=\s*"([^"]+)"/i', $myIni, $m)) {
    echo "Found password in my.ini: {$m[1]}\n";
}
if ($myIni && preg_match('/password\s*=\s*\'([^\']+)\'/i', $myIni, $m)) {
    echo "Found password in my.ini: {$m[1]}\n";
}
