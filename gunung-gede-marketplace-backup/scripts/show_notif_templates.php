<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Helpers\NotificationHelper;

$ref = new ReflectionClass(NotificationHelper::class);
$methods = $ref->getMethods(ReflectionMethod::IS_PUBLIC | ReflectionMethod::IS_STATIC);
$skip = ['fmtRp','bookingDetailAdmin','bookingDetailUser','sanitizeForWhatsApp','sanitizeAdminNotificationMessage','normalizePhone','sendTelegram','sendWhatsApp','dispatchBroadcast','notifyAdmins'];

echo "=== NOTIFIKASI YANG DIKIRIM ===\n\n";
foreach ($methods as $m) {
    $name = $m->name;
    if (in_array($name, $skip)) continue;
    echo "─────────────\n";
    echo "● {$name}()\n";
    echo "─────────────\n";

    // Read the source
    $file = $ref->getFileName();
    $lines = file($file);
    $startLine = $m->getStartLine() - 1;
    $endLine = $m->getEndLine();
    
    $inString = false;
    $msgs = [];
    for ($i = $startLine; $i < $endLine; $i++) {
        $line = $lines[$i];
        // Extract strings that look like messages
        if (preg_match('/\$message\s*=\s*["\'](.*?["\'])\s*;/', $line, $m2)) {
            $msgs[] = 'In-App: ' . strip_tags($m2[1]);
        }
        if (preg_match('/\$userWaMsg\s*=\s*["\'](.*?)["\']\s*;/s', $line, $m3)) {
            $msgs[] = 'WA User: ' . strip_tags($m3[1]);
        }
        if (preg_match('/\$fullMsg\s*=\s*["\'](.*?)["\']\s*;/s', $line, $m4)) {
            $msgs[] = 'WA/Tele Admin: ' . strip_tags($m4[1]);
        }
        if (preg_match('/\$shortMsg\s*=\s*["\'](.*?)["\']\s*;/s', $line, $m5)) {
            $msgs[] = 'WA Short: ' . strip_tags($m5[1]);
        }
        if (preg_match('/\$webMsg\s*=\s*["\'](.*?)["\']\s*;/s', $line, $m6)) {
            $msgs[] = 'Web Notif: ' . strip_tags($m6[1]);
        }
    }
    foreach ($msgs as $msg) {
        // Clean up
        $msg = preg_replace('/\{\$.*?\}/', '{...}', $msg);
        $msg = preg_replace('/\.\$.*?\./', '{...}', $msg);
        echo "  $msg\n";
    }

    // Show recipients
    $body = implode('', array_slice($lines, $startLine, $endLine - $startLine));
    $recipients = [];
    if (strpos($body, 'sendWhatsApp') !== false) $recipients[] = 'WA';
    if (strpos($body, 'sendTelegram') !== false) $recipients[] = 'Telegram';
    if (strpos($body, 'Notification::create') !== false) $recipients[] = 'In-App';
    if (strpos($body, 'Mail::to') !== false) $recipients[] = 'Email';
    if ($recipients) echo "  → Dikirim ke: " . implode(', ', $recipients) . "\n";
    echo "\n";
}
