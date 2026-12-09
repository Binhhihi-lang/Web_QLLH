import { ChuongTrinhMon, LoaiMonChuongTrinh } from '@core/services/chuong-trinh.service';

export function loaiCuaMon(m: ChuongTrinhMon): LoaiMonChuongTrinh {
  return m.loai_mon ?? (m.bat_buoc ? 'BAT_BUOC' : 'TU_CHON');
}

/**
 * Tín chỉ tối thiểu của một nhóm môn (một kỳ, hoặc cả chương trình).
 *
 * Khớp `App\Support\TongTinChiToiThieu` phía backend:
 * - môn điều kiện không cộng;
 * - mỗi cụm tự chọn (`nhom_tu_chon`) chỉ cộng phương án nhỏ nhất (`to_hop_tu_chon`);
 * - môn tự chọn không khai nhóm cộng hết (dữ liệu cũ).
 */
export function tongTinChiToiThieu(mon: ChuongTrinhMon[]): number {
  let batBuoc = 0;
  let le = 0;
  const cum = new Map<string, Map<string, number>>();

  for (const m of mon) {
    const tinChi = m.mon_hoc?.so_tin_chi ?? 0;
    const loai = loaiCuaMon(m);

    if (loai === 'DIEU_KIEN') continue;
    if (loai !== 'TU_CHON') {
      batBuoc += tinChi;
      continue;
    }

    const nhom = m.nhom_tu_chon;
    if (!nhom) {
      le += tinChi;
      continue;
    }

    const toHop = m.to_hop_tu_chon ?? '';
    const phuongAn = cum.get(nhom) ?? new Map<string, number>();
    phuongAn.set(toHop, (phuongAn.get(toHop) ?? 0) + tinChi);
    cum.set(nhom, phuongAn);
  }

  let nhomChon = 0;
  for (const phuongAn of cum.values()) {
    nhomChon += Math.min(...phuongAn.values());
  }

  return batBuoc + le + nhomChon;
}
