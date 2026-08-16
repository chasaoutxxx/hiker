<?php

namespace App\Domain\Booking\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case MenungguKonfirmasi = 'menunggu_konfirmasi';
    case Confirmed = 'confirmed';
    case Lunas = 'lunas';
    case CheckedIn = 'checked_in';
    case Completed = 'completed';
    case Ditolak = 'ditolak';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::MenungguKonfirmasi => 'Menunggu Konfirmasi',
            self::Confirmed => 'Confirmed',
            self::Lunas => 'Lunas',
            self::CheckedIn => 'Check In',
            self::Completed => 'Selesai',
            self::Ditolak => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Confirmed, self::Lunas, self::CheckedIn]);
    }

    public function isPayable(): bool
    {
        return in_array($this, [self::Pending]);
    }

    public function isCancellable(): bool
    {
        return in_array($this, [self::Pending, self::MenungguKonfirmasi]);
    }

    public function isRescheduleable(): bool
    {
        return in_array($this, [self::Confirmed, self::Lunas]);
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, self::allowedTransitions()[$this->value] ?? []);
    }

    public static function allowedTransitions(): array
    {
        return [
            self::Pending->value => [self::MenungguKonfirmasi, self::Cancelled, self::Ditolak],
            self::MenungguKonfirmasi->value => [self::Confirmed, self::Lunas, self::Cancelled, self::Ditolak],
            self::Confirmed->value => [self::Lunas, self::CheckedIn, self::Completed, self::Cancelled],
            self::Lunas->value => [self::CheckedIn, self::Completed],
            self::CheckedIn->value => [self::Completed],
            self::Completed->value => [],
            self::Ditolak->value => [],
            self::Cancelled->value => [],
        ];
    }

    public static function labels(): array
    {
        $result = [];
        foreach (self::cases() as $case) {
            $result[$case->value] = $case->label();
        }
        return $result;
    }
}
