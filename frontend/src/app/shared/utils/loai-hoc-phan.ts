import { LoaiHocPhan } from '@core/models/dao-tao.model';
import { BadgeSac } from '@shared/ui/status-badge';

const NHAN_LOAI_HOC_PHAN: Record<LoaiHocPhan, string> = {
  LY_THUYET: 'Lý thuyết',
  THUC_HANH: 'Thực hành',
  DO_AN: 'Đồ án tốt nghiệp',
  THUC_TAP: 'Thực tập tốt nghiệp',
};

const SAC_LOAI_HOC_PHAN: Record<LoaiHocPhan, BadgeSac> = {
  LY_THUYET: 'neutral',
  THUC_HANH: 'success',
  DO_AN: 'warning',
  THUC_TAP: 'info',
};

export function nhanLoaiHocPhan(loai?: LoaiHocPhan | string | null): string {
  if (!loai) return 'Lý thuyết';
  return NHAN_LOAI_HOC_PHAN[loai as LoaiHocPhan] ?? 'Lý thuyết';
}

export function sacLoaiHocPhan(loai?: LoaiHocPhan | string | null): BadgeSac {
  if (!loai) return 'neutral';
  return SAC_LOAI_HOC_PHAN[loai as LoaiHocPhan] ?? 'neutral';
}
