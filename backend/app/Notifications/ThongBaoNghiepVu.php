<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ThongBaoNghiepVu extends Notification
{
    use Queueable;

    /**
     * @param  array<string, int|string|bool|null>  $duLieu
     */
    public function __construct(
        private readonly string $maLoai,
        private readonly string $tieuDe,
        private readonly string $noiDung,
        private readonly ?string $duongDan = null,
        private readonly array $duLieu = [],
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'ma_loai' => $this->maLoai,
            'tieu_de' => $this->tieuDe,
            'noi_dung' => $this->noiDung,
            'duong_dan' => $this->duongDan,
            'du_lieu' => $this->duLieu,
        ];
    }
}
