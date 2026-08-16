<?php
$pdo = new PDO("mysql:host=127.0.0.1;port=3307", 'root', '', [
    PDO::ATTR_TIMEOUT => 3,
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

echo "Connected on port 3307 (skip-grant-tables)\n\n";

// Can't modify users, but can read them
$users = $pdo->query("SELECT user, host, plugin FROM mysql.user ORDER BY user");
echo "Current users:\n";
foreach ($users as $u) {
    echo "  {$u['user']}@{$u['host']} plugin={$u['plugin']}\n";
}

echo "\n---\n";
echo "Need to restart normally then fix from there.\n";
