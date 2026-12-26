<?php

namespace App\Http\Requests\QuanLy;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class MenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $vaiTroHopLe = array_keys(Menu::VAI_TRO);
        if (Schema::hasTable('roles')) {
            $vaiTroHopLe = array_values(array_unique(array_merge(
                $vaiTroHopLe,
                Role::query()->pluck('ma_vai_tro')->all(),
            )));
        }

        $quyenRules = ['string', 'max:100'];
        if (Schema::hasTable('permissions')) {
            $quyenHopLe = Permission::query()->pluck('ma_quyen')->all();
            if ($quyenHopLe !== []) {
                $quyenRules[] = Rule::in($quyenHopLe);
            }
        }

        return [
            'ten' => ['required', 'string', 'max:100'],
            'url' => [
                'required',
                'string',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $this->urlHopLe($value)) {
                        $fail('URL phải là đường dẫn nội bộ, fragment hoặc địa chỉ HTTP(S).');
                    }
                },
            ],
            'vi_tri' => ['required', 'string', Rule::in(array_keys(Menu::VI_TRI))],
            'nhom' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Mảng mã vai trò RBAC được thấy mục; null/rỗng = không giới hạn theo vai trò.
            'vai_tro' => ['sometimes', 'nullable', 'array'],
            'vai_tro.*' => ['string', Rule::in($vaiTroHopLe)],
            // Mảng mã quyền RBAC yêu cầu; null/rỗng = không giới hạn theo quyền.
            'quyen' => ['sometimes', 'nullable', 'array'],
            'quyen.*' => $quyenRules,
            'thu_tu' => ['sometimes', 'integer'],
            'trang_thai' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Mảng rỗng và null cùng nghĩa "không giới hạn" — chuẩn hóa về null.
        foreach (['vai_tro', 'quyen'] as $truong) {
            $giaTri = $this->input($truong);
            if (! is_array($giaTri)) {
                continue;
            }
            $loc = array_values(array_unique(array_filter($giaTri, fn ($v) => is_string($v) && trim($v) !== '')));
            $this->merge([$truong => $loc === [] ? null : $loc]);
        }
    }

    private function urlHopLe(mixed $value): bool
    {
        if (! is_string($value) || preg_match('/[\x00-\x20\\\\]/', $value)) {
            return false;
        }

        if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            return true;
        }

        if (str_starts_with($value, '#')) {
            return true;
        }

        $scheme = parse_url($value, PHP_URL_SCHEME);

        return in_array(strtolower((string) $scheme), ['http', 'https'], true)
            && filter_var($value, FILTER_VALIDATE_URL) !== false;
    }
}
