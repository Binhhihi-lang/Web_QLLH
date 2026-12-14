<?php

namespace App\Policies;

use App\Models\User;

class LichThiPolicy
{
    public function xemDanhSach(User $nguoiDung): bool
    {
        return true;
    }

    public function tao(User $nguoiDung): bool
    {
        return $nguoiDung->coQuyen('exams.manage');
    }

    public function xepTuDong(User $nguoiDung): bool
    {
        return $nguoiDung->coQuyen('exams.auto_schedule');
    }
}
