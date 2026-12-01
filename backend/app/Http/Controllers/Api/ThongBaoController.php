<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class ThongBaoController extends Controller
{
    use ApiResponseTrait;

    public function index(Request $request): JsonResponse
    {
        $duLieu = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $phanTrang = $request->user()->notifications()
            ->latest()
            ->paginate($duLieu['per_page'] ?? 20);

        return $this->success([
            'items' => collect($phanTrang->items())->map(fn (DatabaseNotification $thongBao) => $this->dinhDang($thongBao))->all(),
            'phan_trang' => [
                'trang_hien_tai' => $phanTrang->currentPage(),
                'trang_cuoi' => $phanTrang->lastPage(),
                'moi_trang' => $phanTrang->perPage(),
                'tong_so' => $phanTrang->total(),
            ],
        ]);
    }

    public function soChuaDoc(Request $request): JsonResponse
    {
        return $this->success(['so_luong' => $request->user()->unreadNotifications()->count()]);
    }

    public function danhDauDaDoc(Request $request, string $notification): JsonResponse
    {
        $thongBao = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $thongBao->markAsRead();

        return $this->success($this->dinhDang($thongBao->fresh()), 'Đã đánh dấu thông báo đã đọc.');
    }

    public function danhDauTatCaDaDoc(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $this->success(['so_luong' => 0], 'Đã đánh dấu tất cả thông báo đã đọc.');
    }

    /** @return array<string, mixed> */
    private function dinhDang(DatabaseNotification $thongBao): array
    {
        return [
            'id' => $thongBao->id,
            'ma_loai' => $thongBao->data['ma_loai'] ?? 'HE_THONG',
            'tieu_de' => $thongBao->data['tieu_de'] ?? 'Thông báo',
            'noi_dung' => $thongBao->data['noi_dung'] ?? '',
            'duong_dan' => $thongBao->data['duong_dan'] ?? null,
            'du_lieu' => $thongBao->data['du_lieu'] ?? [],
            'da_doc' => $thongBao->read_at !== null,
            'tao_luc' => $thongBao->created_at?->toISOString(),
        ];
    }
}
