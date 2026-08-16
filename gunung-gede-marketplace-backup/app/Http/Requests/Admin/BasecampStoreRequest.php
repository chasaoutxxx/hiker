<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BasecampStoreRequest extends FormRequest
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
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:basecamps,name',
            ],
            'code' => [
                'nullable',
                'string',
                'max:50',
                'unique:basecamps,code',
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
            ],
            'phone' => [
                'nullable',
                'string',
                'regex:/^(\+62|62|0)[0-9]{9,12}$/',
            ],
            'whatsapp' => [
                'nullable',
                'string',
                'regex:/^(\+62|62|0)[0-9]{9,12}$/',
            ],
            'phone_owner' => [
                'nullable',
                'string',
                'regex:/^(\+62|62|0)[0-9]{9,12}$/',
            ],
            'address' => [
                'required',
                'string',
                'max:500',
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'logo' => [
                'nullable',
                'image',
                'mimes:png,jpg,jpeg,webp',
                'max:5120',
            ],
            'cover_image' => [
                'nullable',
                'image',
                'mimes:png,jpg,jpeg,webp',
                'max:5120',
            ],
            'gallery_photos' => [
                'nullable',
                'array',
                'max:10',
            ],
            'gallery_photos.*' => [
                'image',
                'mimes:png,jpg,jpeg,webp',
                'max:5120',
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
                'confirmed',
            ],
            'email_login' => [
                'nullable',
                'email',
                'max:255',
                'unique:users,email',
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
            'code.unique' => 'Kode basecamp sudah terdaftar.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Format nomor telepon tidak valid.',
            'address.required' => 'Alamat wajib diisi.',
            'logo.required' => 'Logo wajib diupload.',
            'logo.image' => 'File harus berupa gambar.',
            'logo.mimes' => 'Logo harus berformat PNG, JPG, atau JPEG.',
            'logo.max' => 'Ukuran logo maksimal 2MB.',
            'logo.dimensions' => 'Dimensi logo minimal 200x200px dan maksimal 2000x2000px.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ];
    }
}
