<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnrollStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('role', 'student');
                }),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'student_ids.required' => 'Vui lòng chọn ít nhất một sinh viên để ghi danh.',
            'student_ids.min' => 'Vui lòng chọn ít nhất một sinh viên để ghi danh.',
            'student_ids.*.exists' => 'Danh sách có tài khoản không hợp lệ hoặc không phải sinh viên.',
        ];
    }
}
