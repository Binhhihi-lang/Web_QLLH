<?php

namespace App\Http\Requests\QuanLy;

use App\Models\MonHoc;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MonHocRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var MonHoc|null $monHoc */
        $monHoc = $this->route('monHoc');

        return [
            'ma_mon' => ['required', 'string', 'max:20', Rule::unique('mon_hoc', 'ma_mon')->ignore($monHoc?->id)],
            'khoa_id' => ['nullable', 'integer', Rule::exists('khoa', 'id')->whereNull('deleted_at')],
            'ten_mon' => ['required', 'string', 'max:255', Rule::unique('mon_hoc', 'ten_mon')->ignore($monHoc?->id)],
            'so_tin_chi' => ['required', 'integer', 'between:1,10'],
            'so_tiet_ly_thuyet' => ['sometimes', 'integer', 'between:0,300'],
            'so_tiet_thuc_hanh' => ['sometimes', 'integer', 'between:0,300'],
            'loai_hoc_phan' => ['sometimes', 'string', Rule::in(MonHoc::LOAI_HOC_PHAN)],
            'mo_ta' => ['nullable', 'string'],
            'trang_thai' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ma_mon.unique' => 'Mã môn học đã tồn tại.',
            'ten_mon.unique' => 'Tên môn học đã tồn tại. Các học phần nối tiếp cần đặt tên phân biệt (ví dụ: Vật lý 1, Vật lý 2).',
        ];
    }
}
