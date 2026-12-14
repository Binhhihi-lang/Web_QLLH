<?php

namespace App\Http\Requests\QuanLy;

use Illuminate\Foundation\Http\FormRequest;

class XepLichThiTuDongRequest extends FormRequest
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
        return [
            'hoc_ky_id' => ['required', 'integer', 'exists:hoc_ky,id'],
            'tu_ngay' => ['required', 'date_format:Y-m-d'],
            'den_ngay' => ['required', 'date_format:Y-m-d', 'after_or_equal:tu_ngay'],
            'che_do' => ['required', 'string', 'in:PREVIEW,APPLY'],
            'dot_thi' => ['nullable', 'string', 'max:50'],
            'ghi_chu' => ['nullable', 'string', 'max:255'],
            'bo_qua_chu_nhat' => ['sometimes', 'boolean'],
            'xoa_lich_cu' => ['sometimes', 'boolean'],
            'khung_ca_thi' => ['sometimes', 'array', 'min:1', 'max:8'],
            'khung_ca_thi.*.tiet_bat_dau' => ['required', 'integer', 'between:1,15'],
            'khung_ca_thi.*.tiet_ket_thuc' => ['required', 'integer', 'between:1,15', 'gte:khung_ca_thi.*.tiet_bat_dau'],
        ];
    }
}
