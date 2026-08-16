<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $couponId = $this->route('id');
        
        return [
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('coupons', 'code')->ignore($couponId),
            ],
            'name' => [
                'required',
                'string',
                'max:100',
            ],
            'description' => [
                'nullable',
                'string',
                'max:500',
            ],
            'type' => [
                'required',
                'string',
                Rule::in(['percentage', 'fixed']),
            ],
            'value' => [
                'required',
                'numeric',
                'min:0',
                function ($attribute, $value, $fail) {
                    if ($this->input('type') === 'percentage' && $value > 100) {
                        $fail('Diskon persentase tidak boleh lebih dari 100%.');
                    }
                },
            ],
            'min_order' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'max_discount' => [
                'nullable',
                'numeric',
                'min:0',
            ],
            'starts_at' => [
                'nullable',
                'date',
            ],
            'expires_at' => [
                'nullable',
                'date',
                'after_or_equal:starts_at',
            ],
            'usage_limit' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'is_active' => [
                'nullable',
                'boolean',
            ],
            'trail_id' => [
                'nullable',
                'exists:trails,id',
            ],
            'basecamp_id' => [
                'nullable',
                'exists:basecamps,id',
            ],
        ];
    }

    /**
     * Get custom error messages.
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode kupon wajib diisi.',
            'code.regex' => 'Kode kupon hanya boleh huruf besar, angka, underscore, dan strip.',
            'code.unique' => 'Kode kupon sudah digunakan.',
            'name.required' => 'Nama kupon wajib diisi.',
            'type.required' => 'Tipe diskon wajib dipilih.',
            'value.required' => 'Nilai diskon wajib diisi.',
            'value.min' => 'Nilai diskon tidak boleh negatif.',
            'expires_at.after_or_equal' => 'Tanggal berakhir tidak boleh kurang dari tanggal mulai.',
            'usage_limit.min' => 'Batas pemakaian minimal 1.',
            'trail_id.exists' => 'Jalur pendakian tidak valid.',
            'basecamp_id.exists' => 'Basecamp tidak valid.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Convert code to uppercase
        if ($this->has('code')) {
            $this->merge(['code' => strtoupper($this->input('code'))]);
        }
    }
}
