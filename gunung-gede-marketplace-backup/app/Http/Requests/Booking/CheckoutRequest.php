<?php

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;
use App\Domain\Settings\Models\Setting;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxAhead = (int) Setting::getValue('max_booking_days_ahead', 30);

        return [
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'check_in_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:' . now()->addDays($maxAhead)->toDateString()],
            'group_size' => ['required', 'integer', 'min:1'],

            'members' => ['required', 'array', 'min:1'],
            'members.0.name' => ['required', 'string', 'max:255'],
            'members.0.nik' => ['required', 'string', 'regex:/^[0-9]{16}$/'],
            'members.0.phone' => ['required', 'string', 'max:20'],
            'members.0.gender' => ['required', 'string', 'in:male,female'],
            'members.0.address' => ['required', 'string', 'max:500'],
            'members.0.emergency_contact_name' => ['required', 'string', 'max:255'],
            'members.0.emergency_contact_phone' => ['required', 'string', 'max:20'],
            'members.0.emergency_contact_relation' => ['required', 'string', 'max:255'],

            'members.0.ktp' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],
            'members.0.health_certificate' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:3072'],

            'rentals' => ['nullable', 'array'],
            'rentals.*.rental_item_id' => ['nullable', 'integer', 'exists:rental_items,id'],
            'rentals.*.quantity' => ['nullable', 'integer', 'min:0'],

            'coupon_code' => ['nullable', 'string', 'max:50'],
            'use_cashback' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],

            'agree_terms' => ['required', 'accepted'],

            'is_basecamp_locked' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($this->filled('fax_number')) {
                $validator->errors()->add('fax_number', 'Invalid request.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'package_id.required' => 'Paket pendakian wajib dipilih.',
            'package_id.exists' => 'Paket pendakian tidak valid.',
            'check_in_date.required' => 'Tanggal pendakian wajib dipilih.',
            'check_in_date.after_or_equal' => 'Tanggal pendakian tidak boleh sebelum hari ini.',
            'check_in_date.before_or_equal' => 'Kuota belum ada. Pemesanan maksimal ' . (int) \App\Domain\Settings\Models\Setting::getValue('max_booking_days_ahead', 30) . ' hari ke depan.',
            'group_size.required' => 'Jumlah pendaki wajib diisi.',
            'group_size.min' => 'Minimal 1 pendaki.',

            'members.required' => 'Data ketua kelompok wajib diisi.',
            'members.0.name.required' => 'Nama ketua kelompok wajib diisi.',
            'members.0.name.max' => 'Nama ketua kelompok maksimal 255 karakter.',
            'members.0.nik.required' => 'NIK ketua kelompok wajib diisi.',
            'members.0.nik.regex' => 'NIK harus 16 digit angka.',
            'members.0.phone.required' => 'Nomor telepon ketua kelompok wajib diisi.',
            'members.0.gender.required' => 'Jenis kelamin wajib dipilih.',
            'members.0.gender.in' => 'Jenis kelamin tidak valid.',
            'members.0.address.required' => 'Alamat ketua kelompok wajib diisi.',
            'members.0.emergency_contact_name.required' => 'Nama kontak darurat wajib diisi.',
            'members.0.emergency_contact_phone.required' => 'Nomor kontak darurat wajib diisi.',
            'members.0.emergency_contact_relation.required' => 'Hubungan kontak darurat wajib diisi.',

            'members.0.ktp.required' => 'Foto KTP ketua kelompok wajib diunggah.',
            'members.0.ktp.image' => 'KTP harus berupa file gambar.',
            'members.0.ktp.mimes' => 'Format KTP harus jpeg, png, jpg, atau webp.',
            'members.0.ktp.max' => 'Ukuran KTP maksimal 3MB.',
            'members.0.health_certificate.image' => 'Surat keterangan sehat harus berupa file gambar.',
            'members.0.health_certificate.mimes' => 'Format surat keterangan sehat harus jpeg, png, jpg, atau webp.',
            'members.0.health_certificate.max' => 'Ukuran surat keterangan sehat maksimal 3MB.',

            'coupon_code.exists' => 'Kode kupon tidak ditemukan.',

            'agree_terms.required' => 'Anda harus menyetujui syarat dan ketentuan.',
            'agree_terms.accepted' => 'Anda harus menyetujui syarat dan ketentuan.',
        ];
    }
}
