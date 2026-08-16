<?php

namespace App\Domain\Booking\Models;

use App\Domain\Ticket\Models\Ticket;
use Illuminate\Database\Eloquent\Model;

class BookingMember extends Model
{
    protected $fillable = [
        'booking_id', 'name', 'nik', 'phone', 'gender', 'ktp_path',
        'health_certificate_path', 'address', 'emergency_contact_name',
        'emergency_contact_phone', 'emergency_contact_relation', 'is_leader',
    ];

    protected function casts(): array
    {
        return ['is_leader' => 'boolean'];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function ticket()
    {
        return $this->hasOne(Ticket::class, 'booking_member_id');
    }

    private static function normalizePhone(?string $phone): ?string
    {
        if (empty($phone)) return $phone;
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }
        return $phone;
    }

    public function setPhoneAttribute(?string $value): void
    {
        $this->attributes['phone'] = self::normalizePhone($value);
    }

    public function setEmergencyContactPhoneAttribute(?string $value): void
    {
        $this->attributes['emergency_contact_phone'] = self::normalizePhone($value);
    }
}