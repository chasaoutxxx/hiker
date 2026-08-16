<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use App\Rules\Recaptcha;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $recaptchaRule = config('services.recaptcha.secret') ? 'required' : 'nullable';

        return [
            'email' => [
                'required',
                'string',
                'max:255',
            ],
            'password' => [
                'required',
                'string',
            ],
            'remember' => [
                'nullable',
                'boolean',
            ],
            'g-recaptcha-response' => [
                $recaptchaRule,
                'string',
                new Recaptcha,
            ],
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Email atau Nomor WA wajib diisi.',
            'email.max' => 'Email / Nomor WA maksimal 255 karakter.',
            'password.required' => 'Password wajib diisi.',
            'g-recaptcha-response.required' => 'Harap lakukan verifikasi reCAPTCHA terlebih dahulu.',
        ];
    }

    /**
     * Get custom attribute names for error messages.
     */
    public function attributes(): array
    {
        return [
            'email' => 'email atau nomor whatsapp',
            'password' => 'kata sandi',
        ];
    }
}
