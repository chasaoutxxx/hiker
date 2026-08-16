<?php

namespace Tests\Unit;

use App\Helpers\NotificationHelper;
use PHPUnit\Framework\TestCase;

class NotificationHelperTest extends TestCase
{
    public function test_basecamp_admin_notifications_strip_money_values(): void
    {
        $method = new \ReflectionMethod(NotificationHelper::class, 'sanitizeAdminNotificationMessage');
        $method->setAccessible(true);

        $message = 'Booking baru: ABC123 - Mitra - Rp 250.000';
        $result = $method->invoke(null, $message, true);

        $this->assertSame('Booking baru: ABC123 - Mitra', $result);
    }

    public function test_super_admin_notifications_keep_money_values(): void
    {
        $method = new \ReflectionMethod(NotificationHelper::class, 'sanitizeAdminNotificationMessage');
        $method->setAccessible(true);

        $message = 'Booking baru: ABC123 - Mitra - Rp 250.000';
        $result = $method->invoke(null, $message, false);

        $this->assertSame('Booking baru: ABC123 - Mitra - Rp 250.000', $result);
    }
}
