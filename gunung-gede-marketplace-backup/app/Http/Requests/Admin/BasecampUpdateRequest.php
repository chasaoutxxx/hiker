<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BasecampUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $sanitizePhone = function (?string $val): ?string {
            if (empty($val)) return $val;
            return preg_replace('/[^\d+]/', '', $val);
        };

        $this->merge([
            'phone' => $sanitizePhone($this->phone),
            'whatsapp' => $sanitizePhone($this->whatsapp),
            'phone_owner' => $sanitizePhone($this->phone_owner),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $basecampId = $this->route('id');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('basecamps', 'name')->ignore($basecampId),
            ],
            'trail_id' => [
                'nullable',
                'exists:trails,id',
            ],
            'code' => [
                'nullable',
                'string',
                'max:50',
            ],
            'owner' => [
                'nullable',
                'string',
                'max:255',
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
            ],
            'email_login' => [
                'nullable',
                'email',
                'max:255',
            ],
            'phone' => [
                'nullable',
                'string',
                'max:50',
            ],
            'phone_owner' => [
                'nullable',
                'string',
                'max:50',
            ],
            'whatsapp' => [
                'nullable',
                'string',
                'max:50',
            ],
            'address' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'logo' => [
                'nullable',
                'image',
                'mimes:png,jpg,jpeg,webp,svg',
                'max:5120',
            ],
            'cover_image' => [
                'nullable',
                'image',
                'mimes:png,jpg,jpeg,webp',
                'max:10240',
            ],
            'gallery_photos' => [
                'nullable',
                'array',
                'max:20',
            ],
            'gallery_photos.*' => [
                'image',
                'mimes:png,jpg,jpeg,webp',
                'max:10240',
            ],
            'latitude' => [
                'nullable',
                'numeric',
                'between:-90,90',
            ],
            'longitude' => [
                'nullable',
                'numeric',
                'between:-180,180',
            ],
            'password' => [
                'nullable',
                'string',
                'min:8',
            ],
            'status' => [
                'nullable',
                'string',
            ],
        ];
    }

    /**
     * Get custom error messages.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama basecamp wajib diisi.',
            'name.unique' => 'Nama basecamp sudah terdaftar.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Format nomor telepon tidak valid.',
            'address.required' => 'Alamat wajib diisi.',
            'logo.image' => 'File harus berupa gambar.',
            'logo.mimes' => 'Logo harus berformat PNG, JPG, atau JPEG.',
            'logo.max' => 'Ukuran logo maksimal 2MB.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ];
    }
}
