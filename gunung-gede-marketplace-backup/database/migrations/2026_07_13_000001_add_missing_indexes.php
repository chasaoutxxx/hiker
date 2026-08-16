<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function hasIndex(string $table, string $index): bool
    {
        try {
            $indexes = Schema::getIndexes($table);
            foreach ($indexes as $idx) {
                if (($idx['name'] ?? '') === $index) {
                    return true;
                }
            }
            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function createIndexIfNotExists(string $table, string $index, array|string $columns): void
    {
        if (!$this->hasIndex($table, $index)) {
            Schema::table($table, function (Blueprint $t) use ($columns) {
                $t->index($columns);
            });
        }
    }

    public function up(): void
    {
        $this->createIndexIfNotExists('quotas', 'quotas_basecamp_id_date_index', ['basecamp_id', 'date']);
        $this->createIndexIfNotExists('quotas', 'quotas_is_active_index', 'is_active');
        $this->createIndexIfNotExists('notifications', 'notifications_user_id_is_read_index', ['user_id', 'is_read']);
        $this->createIndexIfNotExists('notifications', 'notifications_created_at_index', 'created_at');
        $this->createIndexIfNotExists('payments', 'payments_status_index', 'status');
        $this->createIndexIfNotExists('reviews', 'reviews_basecamp_id_is_published_index', ['basecamp_id', 'is_published']);
        $this->createIndexIfNotExists('user_devices', 'user_devices_user_id_index', 'user_id');
        $this->createIndexIfNotExists('booking_members', 'booking_members_booking_id_index', 'booking_id');
        $this->createIndexIfNotExists('booking_members', 'booking_members_is_leader_index', 'is_leader');
        $this->createIndexIfNotExists('wishlists', 'wishlists_user_id_index', 'user_id');
        $this->createIndexIfNotExists('tickets', 'tickets_booking_id_index', 'booking_id');
        $this->createIndexIfNotExists('activity_log', 'activity_log_subject_type_subject_id_index', ['subject_type', 'subject_id']);
        $this->createIndexIfNotExists('activity_log', 'activity_log_causer_id_index', 'causer_id');
    }

    public function down(): void
    {
        $indexes = [
            'quotas' => ['quotas_basecamp_id_date_index', 'quotas_is_active_index'],
            'notifications' => ['notifications_user_id_is_read_index', 'notifications_created_at_index'],
            'payments' => ['payments_status_index'],
            'reviews' => ['reviews_basecamp_id_is_published_index'],
            'user_devices' => ['user_devices_user_id_index'],
            'booking_members' => ['booking_members_booking_id_index', 'booking_members_is_leader_index'],
            'wishlists' => ['wishlists_user_id_index'],
            'tickets' => ['tickets_booking_id_index'],
            'activity_log' => ['activity_log_subject_type_subject_id_index', 'activity_log_causer_id_index'],
        ];

        foreach ($indexes as $table => $names) {
            foreach ($names as $index) {
                if ($this->hasIndex($table, $index)) {
                    Schema::table($table, function (Blueprint $t) use ($index) {
                        $t->dropIndex($index);
                    });
                }
            }
        }
    }
};
