<?php

namespace App\Console\Commands;

use App\Models\LopHocPhan;
use Illuminate\Console\Command;

class DongBoSiSoLopCommand extends Command
{
    protected $signature = 'qllh:sync-si-so {--id=* : Chỉ đồng bộ các lop_hoc_phan_id chỉ định}';

    protected $description = 'Đồng bộ cột lop_hoc_phan.si_so_hien_tai từ bảng dang_ky_hoc_phan (ACTIVE).';

    public function handle(): int
    {
        $ids = array_values(array_filter(array_map('intval', (array) $this->option('id'))));
        $soDong = LopHocPhan::dongBoSiSoHienTai($ids !== [] ? $ids : null);

        $this->info("Đã đồng bộ si_so_hien_tai cho {$soDong} lớp học phần.");

        return self::SUCCESS;
    }
}
