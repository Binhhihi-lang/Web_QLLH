<?php

namespace App\Http\Requests\QuanLy;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Quản lý tài khoản người dùng (docs/04-api-contract.md §3).
 */
class NguoiDungRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $nguoiDung */
        $nguoiDung = $this->route('nguoiDung');
        $laCapNhat = $nguoiDung !== null;

        return [
            'name' => [$laCapNhat ? 'sometimes' : 'required', 'string', 'max:255'],
            'email' => [
                $laCapNhat ? 'sometimes' : 'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($nguoiDung?->id),
            ],
            'vai_tro' => [
                $laCapNhat ? 'sometimes' : 'required_without:assignments',
                'nullable',
                Rule::in(array_keys(User::VAI_TRO)),
            ],
            'assignments' => ['sometimes', 'array', 'min:1'],
            'assignments.*.role_id' => ['required', 'integer', 'exists:roles,id'],
            'assignments.*.khoa_id' => ['nullable', 'integer', 'exists:khoa,id'],
            'avatar_url' => ['sometimes', 'nullable', 'string', 'max:65000'],
            'trang_thai' => ['sometimes', 'boolean'],
        ];
    }
}
