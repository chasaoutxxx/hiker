<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\Recaptcha;

class ForgotPasswordRequest extends FormRequest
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
     */
    public function rules(): array
    {
        // Do NOT use "exists:users,email" here: it would reveal whether an
        // email is registered (account enumeration). Always respond the same way.
        $recaptchaRule = config('services.recaptcha.secret') ? 'required' : 'nullable';

        return [
            'email' => [
                'required',
                'string',
                'email:rfc',
            ],
            'g-recaptcha-response' => [
                $recaptchaRule,
                'string',
                new Recaptcha,
            ],
        ];
    }

    /**
     * Get custom error messages.
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'g-recaptcha-response.required' => 'Harap lakukan verifikasi reCAPTCHA terlebih dahulu.',
        ];
    }

    /**
     * Get custom attributes.
     */
    public function attributes(): array
    {
        return [
            'email' => 'alamat email',
        ];
    }
}
