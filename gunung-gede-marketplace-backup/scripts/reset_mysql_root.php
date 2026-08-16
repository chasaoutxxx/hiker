<?php
// Connect without password (skip-grant-tables is active)
$pdo = new PDO("mysql:host=127.0.0.1;port=3307", 'root', '', [
    PDO::ATTR_TIMEOUT => 3,
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

echo "Connected!\n\n";

// Skip-grant-tables mode
// Use SET PASSWORD which works even in skip-grant-tables mode
$pdo->exec("SET PASSWORD FOR 'root'@'localhost' = PASSWORD('')");

// Check if villapu3_gede exists
$exists = $pdo->query("SELECT COUNT(*) FROM mysql.user WHERE user = 'villapu3_gede'")->fetchColumn();
if ($exists > 0) {
    $pdo->exec("SET PASSWORD FOR 'villapu3_gede'@'localhost' = PASSWORD('CHANGE_ME')");
    echo "villapu3_gede password updated\n";
} else {
    echo "NOTE: villapu3_gede user does not exist - will create after normal restart\n";
}

$pdo->exec("FLUSH PRIVILEGES");

echo "Root password reset to empty\n";
echo "villapu3_gede password set to CHANGE_ME\n\n";

// Verify
$users = $pdo->query("SELECT user, host, password FROM mysql.user WHERE user IN ('root','villapu3_gede')");
echo "Users:\n";
foreach ($users as $u) {
    echo "  {$u['user']}@{$u['host']}\n";
}

echo "\nDone. Restart MySQL normally now.\n";
