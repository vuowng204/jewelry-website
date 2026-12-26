<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelOrderRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            // [HỦY ĐƠN 3] Lý do được để trống; nếu có thì tối đa 255 ký tự, bằng độ dài cột trong database.
            'cancel_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cancel_reason.max' => 'Lý do hủy tối đa 255 ký tự.',
        ];
    }
}
