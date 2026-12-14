import { Component, computed, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { forkJoin, of } from 'rxjs';
import { catchError } from 'rxjs/operators';
import { AuthService } from '@core/auth/auth.service';
import { LichHocTomTat, LopHocPhan } from '@core/models/dao-tao.model';
import { ChuongTrinhDaoTao, ChuongTrinhMon, ChuongTrinhService } from '@core/services/chuong-trinh.service';
import { BuoiLich, LichHocService } from '@core/services/lich-hoc.service';
import { LopHocPhanService, TuyChon } from '@core/services/lop-hoc-phan.service';
import { DangKyService } from '@features/hoc-vu/dang-ky/dang-ky.service';
import { DiemService } from '@features/hoc-vu/diem/diem.service';
import { AppAlert } from '@shared/ui/app-alert';
import { AppButton } from '@shared/ui/app-button';
import { AppToastService } from '@shared/ui/app-toast.service';
import { EmptyState } from '@shared/ui/empty-state';
import { LoadingState } from '@shared/ui/loading';
import { PageHeader } from '@shared/ui/page-header';
import { BadgeSac, StatusBadge } from '@shared/ui/status-badge';
import { nhanLoaiHocPhan, sacLoaiHocPhan } from '@shared/utils/loai-hoc-phan';

type Tab = 'moi' | 'hoc-lai' | 'cai-thien';
type TinhTrangTrung = 'trung' | 'khong' | 'chua-ro';
type CaHoc = 'sang' | 'chieu' | 'toi';

interface OTrongTkb {
  id: string;
  maLopHp: string;
  tenMon: string;
  tiet: string;
  phong: string;
  loai: 'da-dang-ky' | 'xem-truoc' | 'trung-lich';
}

interface ThongTinCaiThien {
  diemChu: string | null;
  diemTongKet: number | null;
  diemHe4: number | null;
}

interface HocKyChon extends TuyChon {
  nam_hoc?: string;
  trang_thai?: string;
  ky_thu?: number;
  dang_mo_dang_ky?: boolean;
}

/**
 * Sinh viên đăng ký học phần — SCR-32.
 *
 * Đổi so với bản cũ: danh sách KHÔNG liệt kê lớp nữa mà liệt kê MÔN của kỳ
 * hiện tại trong chương trình đào tạo (mockup `docs/design/ctdt-va-quyen-buoi-hoc.html` §06).
 * Bấm một dòng môn mới mở ra các lớp đang mở của môn đó.
 *
 * Vì sao lọc theo chương trình: một học kỳ có hàng trăm lớp của mọi ngành và
 * mọi khóa. Liệt kê hết thì sinh viên phải tự tìm môn của mình giữa danh sách
 * không liên quan — và dễ đăng ký nhầm lớp của khóa khác.
 */
@Component({
  selector: 'app-dang-ky-hoc-phan',
  standalone: true,
  imports: [AppAlert, AppButton, EmptyState, LoadingState, PageHeader, RouterLink, StatusBadge],
  template: `
    <app-page-header
      title="Đăng ký học phần"
      description="Chọn môn của kỳ hiện tại trong chương trình, rồi chọn lớp để đăng ký."
    >
      @if (kyDangChon(); as ky) {
        <div class="nhan-ky-hien-tai">
          <span class="cham-xanh"></span>
          <span>Đợt đăng ký: <b>{{ ky.label }}</b></span>
        </div>
      }
    </app-page-header>

    @if (sinhVien()) {
      <p class="sinh-vien">{{ sinhVien() }}</p>
    }

    @if (loi()) {
      <app-alert muc="danger">{{ loi() }}</app-alert>
    }
    @if (thongBao()) {
      <app-alert muc="success">{{ thongBao() }}</app-alert>
    }

    @if (dangTaiHocKy()) {
      <app-loading-state label="Đang tải đợt đăng ký…" />
    } @else if (!coDotDangKy()) {
      <app-empty-state
        icon="event_busy"
        title="Hiện chưa có đợt đăng ký học phần nào đang mở"
        description="Đợt đăng ký học phần chưa bắt đầu hoặc đã kết thúc. Bạn có thể xem lại danh sách các học phần đã đăng ký."
      >
        <app-button variant="primary" routerLink="/dang-ky-cua-toi">
          <span class="material-icons" aria-hidden="true">list_alt</span>
          Xem học phần đã đăng ký
        </app-button>
      </app-empty-state>
    } @else {
      @if (ctdt(); as ct) {
        @if (daHoanThanhChuongTrinh()) {
          <app-alert muc="success">
            Bạn thuộc chương trình <b>{{ tenChuongTrinh(ct) }}</b>
            ({{ ct.so_nam ?? 4 }} năm — {{ soKyToiDa() }} học kỳ).
            Bạn đã hoàn thành toàn bộ các học phần trong chương trình đào tạo và không còn môn nợ cần đăng ký.
          </app-alert>
        } @else if (daQuaChuongTrinhChinhKhoa()) {
          <app-alert muc="warning">
            Bạn thuộc chương trình <b>{{ tenChuongTrinh(ct) }}</b> — đã kết thúc lộ trình chính khóa
            <b>{{ soKyToiDa() }} học kỳ</b>, hiện còn <b>{{ soMonNo() }} môn</b> chưa hoàn thành / cần học lại.
            Vui lòng đăng ký lớp trả nợ môn tại tab <b>Học lại</b> hoặc đăng ký nâng điểm tại tab <b>Học cải thiện</b>.
            @if (kyDangChon(); as ky) {
              @if (ky.trang_thai === 'UPCOMING') {
                Đợt đăng ký đang mở nếu còn trong thời hạn.
              } @else {
                Học kỳ đã bắt đầu — chỉ xem lại.
              }
            }
          </app-alert>
        } @else {
          <app-alert muc="info">
            Bạn thuộc chương trình <b>{{ tenChuongTrinh(ct) }}</b>
            @if (kyThuCt() !== null) {
              — đang ở <b>học kỳ thứ {{ kyThuCt() }}</b> (lộ trình {{ soKyToiDa() }} kỳ) của chương trình
              @if (kyThuCt() === soKyToiDa()) {
                <span>(kỳ cuối: Thực tập và Đồ án tốt nghiệp)</span>
              }.
            } @else {
              (lộ trình {{ soKyToiDa() }} kỳ).
            }
            @if (monHocLai().length > 0) {
              Hiện còn <b>{{ monHocLai().length }} môn</b> cần học lại ở tab Học lại.
            }
            @if (kyDangChon(); as ky) {
              @if (ky.trang_thai === 'UPCOMING') {
                Đợt đăng ký đang mở nếu còn trong thời hạn.
              } @else {
                Học kỳ đã bắt đầu — chỉ xem lại.
              }
            }
          </app-alert>
        }
      } @else if (!dangTaiCt()) {
        <app-alert muc="warning">
          Tài khoản của bạn chưa được gán chương trình đào tạo, nên chưa có danh sách môn gợi ý.
          Liên hệ phòng đào tạo để được xếp chương trình.
        </app-alert>
      }

      <div class="thanh-tab" role="tablist" aria-label="Hình thức đăng ký">
        @if (kyDangChon()?.ky_thu !== 3 && (!daQuaChuongTrinhChinhKhoa() || daHoanThanhChuongTrinh())) {
          <button
            type="button"
            role="tab"
            [class.chon]="tab() === 'moi'"
            [attr.aria-selected]="tab() === 'moi'"
            (click)="doiTab('moi')"
          >
            {{ nhanTabTienDo() }}
          </button>
        }
        @if (!daHoanThanhChuongTrinh()) {
          <button
            type="button"
            role="tab"
            [class.chon]="tab() === 'hoc-lai'"
            [attr.aria-selected]="tab() === 'hoc-lai'"
            (click)="doiTab('hoc-lai')"
          >
            Học lại
            @if (monHocLai().length > 0) {
              <span class="dem-tab">{{ monHocLai().length }}</span>
            }
          </button>
          <button
            type="button"
            role="tab"
            [class.chon]="tab() === 'cai-thien'"
            [attr.aria-selected]="tab() === 'cai-thien'"
            (click)="doiTab('cai-thien')"
          >
            Học cải thiện
            @if (monCaiThien().length > 0) {
              <span class="dem-tab">{{ monCaiThien().length }}</span>
            }
          </button>
        }
      </div>

    @if (dangTaiCt()) {
      <app-loading-state label="Đang tải chương trình đào tạo…" />
    } @else if (tab() === 'moi') {
      @if (daHoanThanhChuongTrinh()) {
        <app-empty-state
          icon="workspace_premium"
          title="Bạn đã hoàn thành chương trình đào tạo"
          description="Bạn đã hoàn thành đủ lộ trình các học kỳ của chương trình đào tạo và không còn học phần nào nợ hoặc chưa đạt."
        >
          <div class="hanh-dong-hoan-thanh">
            <app-button variant="primary" routerLink="/diem-cua-toi">
              <span class="material-icons" aria-hidden="true">grading</span>
              Xem kết quả học tập
            </app-button>
            <app-button variant="secondary" routerLink="/dang-ky-cua-toi">
              <span class="material-icons" aria-hidden="true">list_alt</span>
              Xem học phần đã đăng ký
            </app-button>
          </div>
        </app-empty-state>
      } @else {
        <div class="dau-bang">
          <h3>
            {{ kyThuCt() !== null ? 'Môn của kỳ ' + kyThuCt() : 'Môn theo tiến độ' }} — chọn môn để xem lớp
          </h3>
        </div>

        @if (monCuaKy().length === 0) {
          <app-empty-state
            icon="menu_book"
            title="Kỳ này chưa có môn trong chương trình"
            description="Chương trình của bạn chưa được gán môn cho kỳ này. Liên hệ phòng đào tạo nếu bạn thấy thiếu."
          />
        } @else {
          <div class="bang-cuon">
            <table class="bang-mon">
              <thead>
                <tr>
                  <th>Môn học/học phần</th>
                  <th class="can-phai">Số tín chỉ</th>
                </tr>
              </thead>
              <tbody>
                @for (m of monCuaKy(); track m.mon_hoc.id) {
                  <tr
                    class="dong-chon"
                    [class.dang-chon]="monDangChon()?.mon_hoc?.id === m.mon_hoc.id"
                    tabindex="0"
                    (click)="chonMon(m)"
                    (keydown.enter)="chonMon(m)"
                  >
                    <td>
                      <span class="ma-mon">{{ m.mon_hoc.ma_mon }}</span>
                      <span class="ten-mon">{{ m.mon_hoc.ten_mon }}</span>
                      @if (m.mon_hoc.loai_hoc_phan && m.mon_hoc.loai_hoc_phan !== 'LY_THUYET') {
                        <span class="the-loai-inline">
                          <app-status-badge [mau]="sacLoai(m.mon_hoc.loai_hoc_phan)" [label]="nhanLoai(m.mon_hoc.loai_hoc_phan)" />
                        </span>
                      }
                      @if (m.mon_hoc.chi_nhap_diem_tong_ket) {
                        <small class="gv-phu">Chỉ nhập điểm tổng kết</small>
                      }
                    </td>
                    <td class="can-phai">{{ m.mon_hoc.so_tin_chi }}</td>
                  </tr>
                }
              </tbody>
            </table>
          </div>
        }
      }
    } @else if (tab() === 'cai-thien') {
      <div class="dau-bang">
        <h3>Học cải thiện (môn đã đạt dưới điểm C)</h3>
      </div>

      @if (dangTaiDiem()) {
        <app-loading-state label="Đang tải kết quả học tập…" />
      } @else if (monCaiThien().length === 0) {
        <app-empty-state
          icon="trending_up"
          title="Không có môn nào dưới điểm C"
          description="Bạn không có môn đạt điểm D hoặc D+ cần học cải thiện trong các học kỳ đã có điểm."
        />
      } @else {
        <p class="goi-y">
          @if (kyDangChon()?.ky_thu === 3) {
            Học kỳ 3 chỉ đăng ký các lớp nguyện vọng lẻ do quản trị viên mở. Chọn môn bên dưới để xem lớp đang mở.
          } @else {
            Các môn dưới đây bạn đã đạt nhưng điểm tổng kết dưới C (D / D+). Chọn môn để xem lớp đang mở học cải thiện.
          }
        </p>
        <div class="bang-cuon">
          <table class="bang-mon">
            <thead>
              <tr>
                <th>Môn học/học phần</th>
                <th>Điểm hiện tại</th>
                <th class="can-phai">Số tín chỉ</th>
              </tr>
            </thead>
            <tbody>
              @for (item of monCaiThien(); track item.mon.mon_hoc.id) {
                <tr
                  class="dong-chon"
                  [class.dang-chon]="monDangChon()?.mon_hoc?.id === item.mon.mon_hoc.id"
                  tabindex="0"
                  (click)="chonMon(item.mon)"
                  (keydown.enter)="chonMon(item.mon)"
                >
                  <td>
                    <span class="ma-mon">{{ item.mon.mon_hoc.ma_mon }}</span>
                    <span class="ten-mon">{{ item.mon.mon_hoc.ten_mon }}</span>
                    @if (item.mon.mon_hoc.loai_hoc_phan && item.mon.mon_hoc.loai_hoc_phan !== 'LY_THUYET') {
                      <span class="the-loai-inline">
                        <app-status-badge [mau]="sacLoai(item.mon.mon_hoc.loai_hoc_phan)" [label]="nhanLoai(item.mon.mon_hoc.loai_hoc_phan)" />
                      </span>
                    }
                    @if (item.mon.mon_hoc.chi_nhap_diem_tong_ket) {
                      <small class="gv-phu">Chỉ nhập điểm tổng kết</small>
                    }
                  </td>
                  <td>
                    <span class="ma-mon">{{ item.diem.diemChu ?? 'D' }}</span>
                    @if (item.diem.diemTongKet !== null) {
                      <span> ({{ item.diem.diemTongKet }})</span>
                    }
                  </td>
                  <td class="can-phai">{{ item.mon.mon_hoc.so_tin_chi }}</td>
                </tr>
              }
            </tbody>
          </table>
        </div>
      }
    } @else {
      @if (dangTaiDiem()) {
        <app-loading-state label="Đang tải kết quả học tập…" />
      } @else if (monHocLai().length === 0) {
        <app-empty-state
          icon="task_alt"
          title="Không có môn nào chưa đạt"
          description="Bạn không có môn nào cần học lại trong các học kỳ đã kết thúc."
        />
      } @else {
        <p class="goi-y">
          @if (kyDangChon()?.ky_thu === 3) {
            Học kỳ 3 chỉ đăng ký các lớp nguyện vọng lẻ do quản trị viên mở. Chọn môn chưa đạt bên dưới để xem lớp đang mở.
          } @else {
            Các môn dưới đây bạn chưa đạt. Chọn một môn để xem lớp học ghép khóa dưới đang mở trong học kỳ này.
          }
        </p>
        <div class="bang-cuon">
          <table class="bang-mon">
            <thead>
              <tr>
                <th>Môn học/học phần</th>
                <th class="can-phai">Số tín chỉ</th>
              </tr>
            </thead>
            <tbody>
              @for (m of monHocLai(); track m.mon_hoc.id) {
                <tr
                  class="dong-chon"
                  [class.dang-chon]="monDangChon()?.mon_hoc?.id === m.mon_hoc.id"
                  tabindex="0"
                  (click)="chonMon(m)"
                  (keydown.enter)="chonMon(m)"
                >
                  <td>
                    <span class="ma-mon">{{ m.mon_hoc.ma_mon }}</span>
                    <span class="ten-mon">{{ m.mon_hoc.ten_mon }}</span>
                    @if (m.mon_hoc.loai_hoc_phan && m.mon_hoc.loai_hoc_phan !== 'LY_THUYET') {
                      <span class="the-loai-inline">
                        <app-status-badge [mau]="sacLoai(m.mon_hoc.loai_hoc_phan)" [label]="nhanLoai(m.mon_hoc.loai_hoc_phan)" />
                      </span>
                    }
                    @if (m.mon_hoc.chi_nhap_diem_tong_ket) {
                      <small class="gv-phu">Chỉ nhập điểm tổng kết</small>
                    }
                  </td>
                  <td class="can-phai">{{ m.mon_hoc.so_tin_chi }}</td>
                </tr>
              }
            </tbody>
          </table>
        </div>
      }
    }
  }

    @if (monDangChon(); as m) {
      <section class="panel" aria-label="Danh sách lớp học phần đang mở">
        <div class="panel-dau">
          <div>
            <b>{{ m.mon_hoc.ten_mon }}</b>
            <span class="mono">
              {{ m.mon_hoc.ma_mon }} · {{ m.mon_hoc.so_tin_chi }} tín chỉ ·
              {{ m.bat_buoc ? 'bắt buộc' : 'tự chọn' }} · {{ nhanLoai(m.mon_hoc.loai_hoc_phan) }}
              @if (m.mon_hoc.chi_nhap_diem_tong_ket) { · chỉ điểm tổng kết }
            </span>
          </div>
          <app-button variant="secondary" size="sm" (click)="dongPanel()">
            <span class="material-icons" aria-hidden="true">close</span>
            Đóng
          </app-button>
        </div>

        <div class="panel-than">
          @if (laMonDoAnTotNghiep(m) && monHocLai().length > 0) {
            <app-alert muc="warning">
              Bạn hiện còn <b>{{ monHocLai().length }} môn chưa đạt</b>. Theo quy định, sinh viên bắt buộc phải trả nợ hết môn trước khi đăng ký Đồ án tốt nghiệp.
            </app-alert>
          }

          <h4>Lớp học phần đang mở trong {{ kyDangChon()?.label || 'học kỳ đã chọn' }}</h4>

          @if (dangTaiLop()) {
            <app-loading-state label="Đang tải lớp…" padding="20px 0" />
          } @else if (lopCuaMon().length === 0) {
            <p class="trong">Học kỳ này chưa có lớp nào cho môn này.</p>
          } @else {
            <div class="bang-cuon">
              <table class="bang-lop">
                <thead>
                  <tr>
                    <th class="can-giua">STT</th>
                    <th>Mã LHP</th>
                    <th>Tên lớp học phần</th>
                    <th>Lớp dự kiến</th>
                    <th class="can-phai">Sĩ số tối đa</th>
                    <th class="can-phai">Đã đăng ký</th>
                    <th>Trạng thái</th>
                  </tr>
                </thead>
                <tbody>
                  @for (l of lopCuaMon(); track l.id; let idx = $index) {
                    @let badge = trangThaiBadge(l);
                    <tr
                      class="dong-chon"
                      [class.dang-chon]="lopDangChon()?.id === l.id"
                      tabindex="0"
                      (click)="chonLop(l)"
                      (keydown.enter)="chonLop(l)"
                    >
                      <td class="can-giua">{{ idx + 1 }}</td>
                      <td class="mono">{{ l.ma_lop_hp }}</td>
                      <td>
                        <div class="ten-lhp">{{ l.mon_hoc.ten_mon }}</div>
                        <small class="gv-phu">{{ l.giang_vien ? l.giang_vien.ho_ten : 'Chưa phân công giảng viên' }}</small>
                      </td>
                      <td>{{ lopDuKien(l) }}</td>
                      <td class="can-phai">{{ l.si_so_toi_da }}</td>
                      <td class="can-phai">{{ l.si_so_hien_tai }}</td>
                      <td>
                        <app-status-badge [value]="badge.value" [mau]="badge.mau" [label]="badge.label" />
                      </td>
                    </tr>
                  }
                </tbody>
              </table>
            </div>
            <p class="chu-thich">
              Nhấp vào một dòng lớp học phần để xem chi tiết lịch học và đối chiếu thời khóa biểu bên dưới.
            </p>
          }
        </div>
      </section>

      @if (lopDangChon(); as lop) {
        <section class="panel card-lich" aria-label="Chi tiết lịch học và thời khóa biểu">
          <div class="panel-dau">
            <div>
              <b>{{ lop.ma_lop_hp }} · {{ lop.mon_hoc.ten_mon }}</b>
              <span class="mono">
                Giảng viên: {{ lop.giang_vien ? lop.giang_vien.ho_ten : 'Chưa phân công' }} ·
                Sĩ số: {{ lop.si_so_hien_tai }}/{{ lop.si_so_toi_da }} ·
                Lớp dự kiến: {{ lopDuKien(lop) }}
              </span>
            </div>
            <div class="hanh-dong-lop">
              @if (daDangKy(lop)) {
                <span class="da-dang-ky">Đã đăng ký</span>
              } @else {
                <app-button
                  size="sm"
                  [variant]="coTheDangKy(lop) ? 'primary' : 'secondary'"
                  [disabled]="!coTheDangKy(lop)"
                  [loading]="dangGui() === lop.id"
                  (click)="dangKyLop(lop)"
                >
                  {{ conCho(lop) > 0 ? 'Đăng ký lớp này' : 'Đã đầy' }}
                </app-button>
              }
            </div>
          </div>

          <div class="panel-than">
            @if (laThucTapTotNghiep(lop)) {
              <app-alert muc="info">
                Học phần <b>Thực tập tốt nghiệp</b> thực hiện tại đơn vị/doanh nghiệp bên ngoài — không có lịch học cố định tại trường và không tính trùng lịch với các lớp khác.
              </app-alert>
            } @else {
              @if (tinhTrangTrung(lop) === 'trung') {
                <app-alert muc="danger">
                  Lớp <b>{{ lop.ma_lop_hp }}</b> có buổi học trùng thời gian với lớp bạn đã đăng ký trong học kỳ này (đánh dấu đỏ trong bảng lịch bên dưới).
                </app-alert>
              }

              <div class="tom-tat-lich">
                <span class="nhan-lich">Lịch học lớp đang chọn:</span>
                <span class="mono">{{ moTaLich(lop) }}</span>
              </div>

              <div class="chu-giai-tkb">
                <span><i class="o-mau da-dk"></i> Đã đăng ký</span>
                <span><i class="o-mau xem-truoc"></i> Lớp đang xem trước</span>
                <span><i class="o-mau trung"></i> Trùng lịch</span>
              </div>

              <div class="tkb-cuon">
                <table class="tkb-luoi">
                  <thead>
                    <tr>
                      <th class="cot-ca">Ca học</th>
                      @for (t of cacThuTuan; track t.thu) {
                        <th>{{ t.nhan }}</th>
                      }
                    </tr>
                  </thead>
                  <tbody>
                    @for (ca of cacCaHoc; track ca.ca) {
                      <tr>
                        <th scope="row" class="cot-ca">
                          <strong>{{ ca.nhan }}</strong>
                          <small>{{ ca.khung }}</small>
                        </th>
                        @for (t of cacThuTuan; track t.thu) {
                          @let items = oTkb(t.thu, ca.ca);
                          <td class="o-tkb">
                            @for (item of items; track item.id) {
                              <div class="the-buoi" [class]="item.loai">
                                <strong>{{ item.maLopHp }}</strong>
                                <span>{{ item.tenMon }}</span>
                                <small>{{ item.tiet }}@if (item.phong) { · {{ item.phong }} }</small>
                                @if (item.loai === 'trung-lich') {
                                  <em class="nhan-trung">Trùng lịch</em>
                                }
                              </div>
                            }
                          </td>
                        }
                      </tr>
                    }
                  </tbody>
                </table>
              </div>
            }
          </div>
        </section>
      }
    }
  `,
  styles: `
    :host {
      display: block;
    }

    .nhan-ky-hien-tai {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 14px;
      border-radius: var(--radius-sm);
      background: var(--color-surface);
      border: 1px solid var(--color-border);
      font-size: var(--text-small);
      color: var(--color-ink);
    }

    .cham-xanh {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: var(--color-success);
    }

    .chon-ky-thu select {
      font-family: inherit;
      font-size: var(--text-small);
      font-weight: 400;
      padding: 8px 11px;
      border: 1.5px solid var(--color-border);
      border-radius: var(--radius);
      background: var(--color-surface);
      color: var(--color-ink);
      min-width: 200px;
    }

    .chon-ky select:focus,
    .chon-ky-thu select:focus {
      outline: none;
      border-color: var(--color-primary);
      box-shadow: 0 0 0 3px var(--color-primary-soft);
    }

    .sinh-vien {
      margin: -6px 0 12px;
      font-size: var(--text-small);
      color: var(--color-ink-muted);
    }

    app-alert {
      display: block;
      margin-bottom: 12px;
    }

    .thanh-tab {
      display: flex;
      gap: 4px;
      margin-bottom: 12px;
      border-bottom: 1px solid var(--color-border);
    }

    .thanh-tab button {
      font-family: inherit;
      font-size: var(--text-small);
      font-weight: 600;
      color: var(--color-ink-muted);
      background: transparent;
      border: none;
      border-bottom: 2px solid transparent;
      padding: 9px 14px;
      cursor: pointer;
    }

    .thanh-tab button:hover {
      color: var(--color-ink);
    }

    .thanh-tab button.chon {
      color: var(--color-primary);
      border-bottom-color: var(--color-primary);
    }

    .dem-tab {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 18px;
      height: 18px;
      padding: 0 5px;
      margin-left: 5px;
      border-radius: 999px;
      background: var(--color-warning-soft);
      color: var(--color-on-warning-soft);
      font-size: 11px;
      font-weight: 700;
    }

    .hanh-dong-hoan-thanh {
      display: flex;
      gap: 10px;
      justify-content: center;
      flex-wrap: wrap;
    }

    .dau-bang {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 8px;
    }

    .dau-bang h3 {
      font-size: var(--text-h3);
      font-weight: 600;
      color: var(--color-ink);
    }

    .chon-ky-thu {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: var(--text-caption);
      font-weight: 600;
      color: var(--color-ink-muted);
    }

    .chon-ky-thu select {
      min-width: 110px;
    }

    .goi-y {
      margin: 0 0 8px;
      font-size: var(--text-small);
      color: var(--color-ink-muted);
    }

    /* Bảng rộng hơn màn 390px: cuộn trong khung, không đẩy cả trang. */
    .bang-cuon {
      overflow-x: auto;
      background: var(--color-surface);
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      box-shadow: var(--shadow-sm);
    }

    table {
      width: 100%;
      border-collapse: collapse;
      font-size: var(--text-small);
    }

    .bang-mon {
      min-width: 320px;
    }

    .bang-lop {
      min-width: 640px;
    }

    thead th {
      text-align: left;
      font-weight: 600;
      font-size: var(--text-caption);
      text-transform: uppercase;
      letter-spacing: 0.03em;
      color: var(--color-ink-muted);
      background: var(--color-surface-alt);
      padding: 10px 14px;
      white-space: nowrap;
      border-bottom: 1px solid var(--color-border);
    }

    tbody td {
      padding: 10px 14px;
      border-bottom: 1px solid var(--color-border-soft);
      color: var(--color-ink);
      vertical-align: middle;
    }

    tbody tr:last-child td {
      border-bottom: none;
    }

    .can-phai {
      text-align: right;
      font-variant-numeric: tabular-nums;
    }

    .mono {
      font-family: var(--font-mono, monospace);
    }

    .nowrap {
      white-space: nowrap;
    }

    .cuoi {
      text-align: right;
    }

    .dong-chon {
      cursor: pointer;
    }

    .dong-chon:hover,
    .dong-chon:focus-visible {
      background: var(--color-surface-alt);
      outline: none;
    }

    .dong-chon.dang-chon {
      background: var(--color-primary-soft);
    }

    .ma-mon {
      display: inline-block;
      min-width: 78px;
      font-family: var(--font-mono, monospace);
      font-weight: 600;
      color: var(--color-primary);
    }

    .ten-mon {
      color: var(--color-ink);
    }

    .the-loai-inline {
      display: inline-flex;
      margin-left: 8px;
      vertical-align: middle;
    }

    /* ---- Panel lớp của môn ---- */
    .panel {
      margin-top: 16px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      background: var(--color-surface);
      box-shadow: var(--shadow-sm);
      overflow: hidden;
    }

    .panel-dau {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      padding: 12px 16px;
      border-bottom: 1px solid var(--color-border);
      background: var(--color-surface-alt);
    }

    .panel-dau > div {
      display: grid;
      gap: 2px;
      min-width: 0;
    }

    .panel-than {
      padding: 14px 16px 16px;
    }

    .panel-than h4 {
      font-size: var(--text-small);
      font-weight: 600;
      color: var(--color-ink-muted);
      margin-bottom: 8px;
    }

    .da-dang-ky {
      font-size: var(--text-caption);
      font-weight: 600;
      color: var(--color-on-success-soft);
    }

    .chua-ro {
      color: var(--color-ink-subtle);
    }

    .trong {
      margin: 0;
      padding: 20px;
      text-align: center;
      color: var(--color-ink-muted);
      font-size: var(--text-small);
      border: 1px dashed var(--color-border);
      border-radius: var(--radius);
    }

    .chu-thich {
      margin: 8px 0 0;
      font-size: var(--text-caption);
      color: var(--color-ink-subtle);
    }

    .can-giua {
      text-align: center;
      width: 52px;
    }

    .ten-lhp {
      font-weight: 600;
      color: var(--color-ink);
    }

    .gv-phu {
      display: block;
      margin-top: 2px;
      color: var(--color-ink-muted);
      font-size: var(--text-caption);
    }

    .hanh-dong-lop {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .tom-tat-lich {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 10px;
      padding: 10px 12px;
      border-radius: var(--radius);
      background: var(--color-surface-alt);
      border: 1px solid var(--color-border-soft);
      font-size: var(--text-small);
    }

    .nhan-lich {
      font-weight: 600;
      color: var(--color-ink-muted);
    }

    .chu-giai-tkb {
      display: flex;
      flex-wrap: wrap;
      gap: 14px;
      margin-bottom: 10px;
      font-size: var(--text-caption);
      color: var(--color-ink-muted);
    }

    .chu-giai-tkb span {
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .o-mau {
      display: inline-block;
      width: 12px;
      height: 12px;
      border-radius: 3px;
    }

    .o-mau.da-dk {
      background: var(--color-success-soft);
      border: 1px solid var(--color-success);
    }

    .o-mau.xem-truoc {
      background: var(--color-primary-soft);
      border: 1.5px dashed var(--color-primary);
    }

    .o-mau.trung {
      background: var(--color-danger-soft);
      border: 1.5px solid var(--color-danger);
    }

    .tkb-cuon {
      overflow-x: auto;
      border: 1px solid var(--color-border);
      border-radius: var(--radius);
    }

    .tkb-luoi {
      width: 100%;
      min-width: 720px;
      border-collapse: collapse;
      table-layout: fixed;
    }

    .tkb-luoi th,
    .tkb-luoi td {
      border: 1px solid var(--color-border-soft);
      padding: 8px;
      vertical-align: top;
    }

    .tkb-luoi thead th {
      text-align: center;
      background: var(--color-surface-alt);
      font-size: var(--text-caption);
      color: var(--color-ink-muted);
    }

    .cot-ca {
      width: 88px;
      text-align: left;
      background: var(--color-surface-alt);
      font-weight: 600;
      font-size: var(--text-caption);
      color: var(--color-ink);
    }

    .cot-ca small {
      display: block;
      margin-top: 2px;
      font-weight: 400;
      color: var(--color-ink-muted);
    }

    .o-tkb {
      min-height: 68px;
      background: var(--color-surface);
    }

    .the-buoi {
      display: grid;
      gap: 2px;
      padding: 6px 7px;
      border-radius: var(--radius-sm);
      font-size: var(--text-caption);
      margin-bottom: 6px;
    }

    .the-buoi:last-child {
      margin-bottom: 0;
    }

    .the-buoi strong {
      font-family: var(--font-mono, monospace);
      font-size: 11px;
    }

    .the-buoi span {
      font-weight: 600;
      line-height: 1.25;
    }

    .the-buoi small {
      color: var(--color-ink-muted);
      font-size: 11px;
    }

    .the-buoi.da-dang-ky {
      background: var(--color-success-soft);
      color: var(--color-on-success-soft);
      border: 1px solid color-mix(in srgb, var(--color-success) 35%, transparent);
    }

    .the-buoi.xem-truoc {
      background: var(--color-primary-soft);
      color: var(--color-on-primary-soft);
      border: 1.5px dashed var(--color-primary);
    }

    .the-buoi.trung-lich {
      background: var(--color-danger-soft);
      color: var(--color-on-danger-soft);
      border: 1.5px solid var(--color-danger);
    }

    .nhan-trung {
      font-style: normal;
      font-weight: 700;
      font-size: 10px;
      text-transform: uppercase;
    }

    @media (max-width: 640px) {
      .dau-bang {
        align-items: flex-start;
      }

      .chon-ky select {
        min-width: 160px;
      }

      .panel-than {
        padding: 12px;
      }
    }
  `,
})
export class DangKyHocPhanSinhVien {
  private readonly lopHocPhan = inject(LopHocPhanService);
  private readonly dangKy = inject(DangKyService);
  private readonly chuongTrinh = inject(ChuongTrinhService);
  private readonly lichHoc = inject(LichHocService);
  private readonly diem = inject(DiemService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(AppToastService);

  readonly tab = signal<Tab>('moi');

  readonly hocKy = signal<HocKyChon[]>([]);
  readonly hocKyId = signal(0);
  readonly dangTaiHocKy = signal(true);
  readonly ctdt = signal<ChuongTrinhDaoTao | null>(null);
  readonly dangTaiCt = signal(true);

  readonly kyThuCt = signal<number | null>(null);

  readonly monDangChon = signal<ChuongTrinhMon | null>(null);
  readonly lopCuaMon = signal<LopHocPhan[]>([]);
  readonly lopDangChon = signal<LopHocPhan | null>(null);
  readonly dangTaiLop = signal(false);

  readonly cacThuTuan = [
    { thu: 2, nhan: 'Thứ 2' },
    { thu: 3, nhan: 'Thứ 3' },
    { thu: 4, nhan: 'Thứ 4' },
    { thu: 5, nhan: 'Thứ 5' },
    { thu: 6, nhan: 'Thứ 6' },
    { thu: 7, nhan: 'Thứ 7' },
    { thu: 8, nhan: 'Chủ nhật' },
  ];

  readonly cacCaHoc: { ca: CaHoc; nhan: string; khung: string }[] = [
    { ca: 'sang', nhan: 'Sáng', khung: 'Tiết 1–6' },
    { ca: 'chieu', nhan: 'Chiều', khung: 'Tiết 7–12' },
    { ca: 'toi', nhan: 'Tối', khung: 'Tiết 13–15' },
  ];

  readonly dangTaiDiem = signal(false);
  /** Mã môn có kết quả DAT ở bất kỳ học kỳ nào. */
  private readonly monDaDat = signal<Set<string>>(new Set());
  /** Mã môn có kết quả KHÔNG_DAT ở bất kỳ học kỳ đã kết thúc nào mà chưa đạt lại. */
  private readonly monKhongDat = signal<Set<string>>(new Set());
  /** Mã môn có điểm cao nhất đã đạt nhưng dưới C (D / D+, hệ 4 < 2.0). */
  private readonly banDoCaiThien = signal<Map<string, ThongTinCaiThien>>(new Map());
  readonly daTaiDiemSignal = signal(false);
  private daTaiDiem = false;

  readonly daDangKyIds = signal<Set<number>>(new Set());

  readonly dangGui = signal(0);
  readonly loi = signal('');
  readonly thongBao = signal('');

  /** Buổi học của cả học kỳ, nhóm theo lớp — dùng cho cột Lịch và Trùng. */
  private readonly lichTheoLop = signal<Map<number, BuoiLich[]>>(new Map());
  private lichDaTaiChoKy: number | null = null;
  private readonly daTaiLich = signal(false);

  readonly kyDangChon = computed(() => this.hocKy().find((k) => k.id === this.hocKyId()));

  readonly coDotDangKy = computed(() => {
    const id = this.hocKyId();
    if (id <= 0) return false;
    const ky = this.kyDangChon();
    if (!ky) return false;
    return ky.dang_mo_dang_ky === true || ky.trang_thai === 'UPCOMING';
  });

  readonly cacKyThuCt = computed(() => {
    const ds = (this.ctdt()?.mon ?? [])
      .map((m) => m.ky_thu)
      .filter((k): k is number => k !== null);
    return [...new Set(ds)].sort((a, b) => a - b);
  });

  readonly monCuaKy = computed(() => {
    const ky = this.kyThuCt();
    if (ky === null) return [];
    return (this.ctdt()?.mon ?? [])
      .filter((m) => m.ky_thu === ky)
      .sort((a, b) => a.mon_hoc.ma_mon.localeCompare(b.mon_hoc.ma_mon, 'vi'));
  });

  readonly soKyToiDa = computed(() => {
    const ct = this.ctdt();
    if (!ct) return 8;
    return ct.so_ky || (ct.so_nam ? Math.round(ct.so_nam * 2) : 8);
  });

  readonly daQuaChuongTrinhChinhKhoa = computed(() => {
    const ky = this.kyThuCt();
    return ky !== null && ky > this.soKyToiDa();
  });

  readonly soMonChuaDatTrongCt = computed(() => {
    const mons = this.ctdt()?.mon ?? [];
    const dat = this.monDaDat();
    return mons.filter((m) => !dat.has(m.mon_hoc.ma_mon)).length;
  });

  readonly monHocLai = computed(() => {
    const khongDat = this.monKhongDat();
    return (this.ctdt()?.mon ?? [])
      .filter((m) => khongDat.has(m.mon_hoc.ma_mon))
      .sort((a, b) => a.mon_hoc.ma_mon.localeCompare(b.mon_hoc.ma_mon, 'vi'));
  });

  readonly monCaiThien = computed(() => {
    const caiThien = this.banDoCaiThien();
    return (this.ctdt()?.mon ?? [])
      .filter((m) => caiThien.has(m.mon_hoc.ma_mon))
      .sort((a, b) => a.mon_hoc.ma_mon.localeCompare(b.mon_hoc.ma_mon, 'vi'))
      .map((mon) => ({ mon, diem: caiThien.get(mon.mon_hoc.ma_mon)! }));
  });

  readonly daHoanThanhChuongTrinh = computed(() => {
    const ct = this.ctdt();
    const mons = ct?.mon ?? [];
    if (!ct || mons.length === 0) return false;
    const dat = this.monDaDat();
    if (mons.every((m) => dat.has(m.mon_hoc.ma_mon))) return true;
    return this.daQuaChuongTrinhChinhKhoa() && this.daTaiDiemSignal() && this.monHocLai().length === 0;
  });

  readonly soMonNo = computed(() =>
    this.monHocLai().length > 0 ? this.monHocLai().length : this.soMonChuaDatTrongCt(),
  );

  readonly nhanTabTienDo = computed(() => {
    if (this.daHoanThanhChuongTrinh()) return 'Tổng kết chương trình';
    const ky = this.kyThuCt();
    return ky !== null ? `Học mới (Kỳ ${ky})` : 'Học mới';
  });

  readonly sinhVien = computed(() => {
    const hoSo = this.auth.nguoiDung()?.ho_so;
    if (!hoSo) return '';
    const ct = this.ctdt();
    const lop = hoSo.ma_lop || hoSo.ten_lop || '';
    const nganh = hoSo.ma_nganh || ct?.nganh?.ma_nganh || '';
    const khoa = hoSo.khoa_hoc || ct?.khoa_hoc || '';
    return [hoSo.ho_ten, hoSo.ma_sv, lop, nganh, khoa].filter(Boolean).join(' · ');
  });

  constructor() {
    this.taiHocKy();
  }

  // ---------------- Tải dữ liệu ----------------

  private taiHocKy(): void {
    this.lopHocPhan.layTuyChon('semesters').subscribe({
      next: (rows) => {
        const ds = rows as HocKyChon[];
        this.hocKy.set(ds);
        this.dangTaiHocKy.set(false);
        const dangMo = ds.find((k) => k.dang_mo_dang_ky) ?? ds.find((k) => k.trang_thai === 'UPCOMING');
        if (dangMo) {
          this.hocKyId.set(dangMo.id);
          this.taiDuLieuHocKy();
        } else {
          this.hocKyId.set(0);
        }
        this.taiDiemMonKhongDat();
        this.taiChuongTrinh();
      },
      error: () => {
        this.loi.set('Không tải được danh sách học kỳ.');
        this.dangTaiHocKy.set(false);
        this.dangTaiCt.set(false);
        this.taiChuongTrinh();
      },
    });
  }

  private taiChuongTrinh(): void {
    this.chuongTrinh.layCuaToi().subscribe({
      next: (ct) => {
        this.ctdt.set(ct);
        this.dangTaiCt.set(false);
        this.tinhKyThuTuDong();
      },
      error: () => {
        this.ctdt.set(null);
        this.dangTaiCt.set(false);
        this.loi.set('Không tải được chương trình đào tạo của bạn.');
      },
    });
  }

  /**
   * Tính kỳ thứ của sinh viên theo công thức toán học tất định:
   * Kỳ thứ = ((Năm học kỳ - Năm nhập học) * 2) + Kỳ trong năm.
   * Khóa kỳ thứ chuẩn, không cho sinh viên chọn kỳ khác (ví dụ sinh viên năm 1 chọn kỳ 9).
   * Nếu là Học kỳ 3 -> ẩn tab Học mới, chuyển sang Học lại / Học cải thiện.
   */
  private tinhKyThuTuDong(): void {
    const hk = this.kyDangChon();
    const hoSo = this.auth.nguoiDung()?.ho_so;
    const ct = this.ctdt();

    if (!hk) return;

    if (hk.ky_thu === 3) {
      this.kyThuCt.set(null);
      this.taiDiemMonKhongDat();
      if (this.tab() === 'moi') {
        this.dongPanel();
        this.tab.set(this.monHocLai().length > 0 ? 'hoc-lai' : 'cai-thien');
      }
      return;
    }

    const namNhapHoc =
      (hoSo as { nam_nhap_hoc?: number } | undefined)?.nam_nhap_hoc ??
      this.layNamNhapHoc(hoSo?.khoa_hoc || ct?.khoa_hoc || '');
    const namHocKy = this.layNamHocKy(hk.nam_hoc);
    const kyTrongNam = hk.ky_thu ?? 1;

    if (namNhapHoc && namHocKy && namHocKy >= namNhapHoc) {
      const ky = (namHocKy - namNhapHoc) * 2 + kyTrongNam;
      this.kyThuCt.set(ky);
      this.dieuChinhTabTheoTienDo();
      return;
    }

    // Dự phòng khi chưa có năm học / năm nhập học
    const daKetThuc = this.hocKy().filter((k) => k.trang_thai === 'CLOSED').length;
    const goiY = daKetThuc + 1;
    const co = this.cacKyThuCt();

    if (co.length === 0) {
      this.kyThuCt.set(goiY);
      this.dieuChinhTabTheoTienDo();
      return;
    }
    this.kyThuCt.set(co.reduce((a, b) => (Math.abs(b - goiY) < Math.abs(a - goiY) ? b : a)));
    this.dieuChinhTabTheoTienDo();
  }

  /**
   * Nếu sinh viên khóa cuối đã vượt quá số kỳ chính khóa và còn nợ môn,
   * tự động chuyển sang tab Học lại (hoặc Học cải thiện) thay vì giữ tab tiến độ trống.
   */
  private dieuChinhTabTheoTienDo(): void {
    if (this.kyDangChon()?.ky_thu === 3) {
      if (this.tab() === 'moi') {
        this.dongPanel();
        this.tab.set(this.monHocLai().length > 0 ? 'hoc-lai' : 'cai-thien');
      }
      return;
    }
    if (!this.daQuaChuongTrinhChinhKhoa()) return;
    if (this.tab() !== 'moi') return;
    if (this.monHocLai().length > 0) {
      this.dongPanel();
      this.tab.set('hoc-lai');
    } else if (this.daTaiDiemSignal() && !this.daHoanThanhChuongTrinh()) {
      this.dongPanel();
      this.tab.set('cai-thien');
    }
  }

  private layNamNhapHoc(khoaHoc: string): number | null {
    const match = khoaHoc.match(/K?(\d+)/i);
    if (!match) return null;
    const k = parseInt(match[1], 10);
    return 1955 + k;
  }

  private layNamHocKy(namHoc: string | undefined): number | null {
    if (!namHoc) return null;
    const match = namHoc.match(/^(\d{4})/);
    return match ? parseInt(match[1], 10) : null;
  }

  chonHocKy(su: Event): void {
    this.hocKyId.set(Number((su.target as HTMLSelectElement).value));
    this.thongBao.set('');
    this.dongPanel();
    this.lichDaTaiChoKy = null;
    this.lichTheoLop.set(new Map());
    this.daTaiLich.set(false);
    this.tinhKyThuTuDong();
    this.taiDuLieuHocKy();
  }

  private taiDuLieuHocKy(): void {
    this.taiDangKyCuaToi();
  }

  private taiDangKyCuaToi(): void {
    this.dangKy.layCuaToi({ hoc_ky_id: this.hocKyId(), per_page: 100 }).subscribe({
      next: (trang) =>
        this.daDangKyIds.set(
          new Set(trang.data.filter((d) => d.trang_thai === 'ACTIVE').map((d) => d.lop_hoc_phan.id)),
        ),
      error: () => this.daDangKyIds.set(new Set()),
    });
  }

  // ---------------- Tab + chọn môn ----------------

  doiTab(tab: Tab): void {
    this.dongPanel();
    this.tab.set(tab);
    if (tab === 'hoc-lai' || tab === 'cai-thien') this.taiDiemMonKhongDat();
  }

  chonMon(m: ChuongTrinhMon): void {
    this.monDangChon.set(m);
    this.lopDangChon.set(null);
    this.taiLopCuaMon(m);
    this.taiLichNeuCan();
  }

  chonLop(l: LopHocPhan): void {
    this.lopDangChon.set(l);
  }

  dongPanel(): void {
    this.monDangChon.set(null);
    this.lopCuaMon.set([]);
    this.lopDangChon.set(null);
  }

  private taiLopCuaMon(m: ChuongTrinhMon): void {
    this.dangTaiLop.set(true);
    this.lopHocPhan
      .layDanhSach({ hoc_ky_id: this.hocKyId(), mon_hoc_id: m.mon_hoc.id, per_page: 100 })
      .subscribe({
        next: (trang) => {
          this.lopCuaMon.set(trang.data);
          this.lopDangChon.set(trang.data[0] ?? null);
          this.dangTaiLop.set(false);
        },
        error: () => {
          this.lopCuaMon.set([]);
          this.lopDangChon.set(null);
          this.dangTaiLop.set(false);
          this.loi.set('Không tải được danh sách lớp của môn này.');
        },
      });
  }

  // ---------------- Học lại ----------------

  private taiDiemMonKhongDat(): void {
    if (this.daTaiDiem || this.dangTaiDiem()) return;

    const cacKyCoDiem = this.hocKy().filter(
      (k) => k.trang_thai === 'CLOSED' || k.trang_thai === 'ONGOING',
    );
    if (cacKyCoDiem.length === 0) {
      // Chưa có học kỳ nào đã đóng (hoặc danh sách học kỳ chưa về): để lần mở
      // tab sau thử lại, KHÔNG đánh dấu đã tải.
      this.monDaDat.set(new Set());
      this.monKhongDat.set(new Set());
      return;
    }

    this.dangTaiDiem.set(true);
    forkJoin(
      cacKyCoDiem.map((k) => this.diem.layDiemCuaToi(k.id).pipe(catchError(() => of(null)))),
    ).subscribe({
      next: (ds) => {
        const tapDat = new Set<string>();
        const tapKhongDat = new Set<string>();
        const diemDatCaoNhat = new Map<string, ThongTinCaiThien>();

        for (const bang of ds) {
          for (const mon of bang?.mon_hoc ?? []) {
            if (mon.ket_qua === 'DAT') {
              tapDat.add(mon.ma_mon);
              const hienTai = diemDatCaoNhat.get(mon.ma_mon);
              const he4Moi = mon.diem_he_4 ?? -1;
              const he4Cu = hienTai?.diemHe4 ?? -1;
              if (!hienTai || he4Moi > he4Cu) {
                diemDatCaoNhat.set(mon.ma_mon, {
                  diemChu: mon.diem_chu,
                  diemTongKet: mon.diem_tong_ket,
                  diemHe4: mon.diem_he_4,
                });
              }
            }
            if (mon.ket_qua === 'KHONG_DAT') tapKhongDat.add(mon.ma_mon);
          }
        }
        // Môn đã học lại và đạt thì không coi là môn nợ học lại nữa.
        for (const ma of tapDat) {
          tapKhongDat.delete(ma);
        }

        // Chỉ giữ các môn đạt có điểm cao nhất dưới C (hệ 4 < 2.0, tức D hoặc D+) ở tab Học cải thiện.
        const mapCaiThien = new Map<string, ThongTinCaiThien>();
        for (const [ma, info] of diemDatCaoNhat.entries()) {
          const duoiC =
            info.diemHe4 !== null
              ? info.diemHe4 < 2.0
              : info.diemChu === 'D' || info.diemChu === 'D+';
          if (duoiC) {
            mapCaiThien.set(ma, info);
          }
        }

        this.monDaDat.set(tapDat);
        this.monKhongDat.set(tapKhongDat);
        this.banDoCaiThien.set(mapCaiThien);
        this.daTaiDiem = true;
        this.daTaiDiemSignal.set(true);
        this.dangTaiDiem.set(false);
        this.dieuChinhTabTheoTienDo();
      },
      error: () => {
        this.monDaDat.set(new Set());
        this.monKhongDat.set(new Set());
        this.banDoCaiThien.set(new Map());
        this.daTaiDiem = true;
        this.daTaiDiemSignal.set(true);
        this.dangTaiDiem.set(false);
      },
    });
  }

  // ---------------- Đăng ký lớp ----------------

  conCho(l: LopHocPhan): number {
    return Math.max(0, l.si_so_toi_da - l.si_so_hien_tai);
  }

  daDangKy(l: LopHocPhan): boolean {
    return this.daDangKyIds().has(l.id);
  }

  coTheDangKy(l: LopHocPhan): boolean {
    return (
      this.kyDangChon()?.trang_thai === 'UPCOMING' &&
      l.trang_thai === 'OPEN' &&
      this.conCho(l) > 0 &&
      !this.daDangKy(l)
    );
  }

  dangKyLop(l: LopHocPhan): void {
    if (!this.coTheDangKy(l) || this.dangGui()) return;

    this.dangGui.set(l.id);
    this.loi.set('');
    this.thongBao.set('');

    this.dangKy.dangKyCuaToi(l.id).subscribe({
      next: () => {
        this.dangGui.set(0);
        const msg = `Đã đăng ký lớp ${l.ma_lop_hp}.`;
        this.thongBao.set(msg);
        this.toast.hien(msg, 'success');
        this.daDangKyIds.update((s) => new Set([...s, l.id]));
        this.lichDaTaiChoKy = null;
        this.taiLichNeuCan();
      },
      error: (error: { error?: { message?: string; ma_loi?: string } }) => {
        this.dangGui.set(0);
        const msg = this.thongDiepLoi(error);
        this.loi.set(msg);
        this.toast.hien(msg, 'danger');
        // Trùng lịch có thể do lớp vừa được xếp buổi — tải lại lịch để cột Trùng đúng.
        if (error?.error?.ma_loi === 'SCHEDULE_CONFLICT') this.lichDaTaiChoKy = null;
      },
    });
  }

  private thongDiepLoi(error: { error?: { message?: string; ma_loi?: string } }): string {
    switch (error?.error?.ma_loi) {
      case 'SECTION_FULL':
        return 'Lớp đã đầy. Chọn lớp khác.';
      case 'DUPLICATE_ENROLLMENT':
        return 'Bạn đã đăng ký lớp này.';
      case 'SCHEDULE_CONFLICT':
        return 'Lớp trùng lịch với lớp bạn đã đăng ký.';
      case 'OUTSIDE_REGISTRATION':
        return 'Ngoài thời gian đăng ký của học kỳ này.';
      case 'SEMESTER_CLOSED':
        return 'Học kỳ đã đóng, không đăng ký được nữa.';
      case 'UNRESOLVED_DEBT_FOR_THESIS':
        return 'Bạn phải trả nợ hết tất cả các môn chưa đạt trước khi đăng ký Đồ án tốt nghiệp.';
      case 'SUBJECT_IN_PROGRESS':
        return 'Bạn đang đăng ký học môn này ở một lớp khác chưa có kết quả điểm.';
      case 'SUBJECT_ALREADY_PASSED':
        return 'Bạn đã hoàn thành môn này từ mức đạt yêu cầu trở lên, không thể đăng ký lại.';
      default:
        return error?.error?.message ?? 'Không đăng ký được lớp này.';
    }
  }

  laMonDoAnTotNghiep(m: ChuongTrinhMon): boolean {
    return m.mon_hoc.ten_mon.toLowerCase().includes('đồ án tốt nghiệp');
  }

  laThucTapTotNghiep(lop: LopHocPhan): boolean {
    return (
      lop.khong_co_lich_hoc === true ||
      lop.mon_hoc.loai_hoc_phan === 'THUC_TAP' ||
      lop.mon_hoc.ten_mon.toLowerCase().includes('thực tập tốt nghiệp')
    );
  }

  lopDuKien(lop: LopHocPhan): string {
    if (lop.lop_du_kien) return lop.lop_du_kien;
    const idx = lop.ma_lop_hp.indexOf('-');
    if (idx <= 0) return '—';
    const prefix = lop.ma_lop_hp.slice(0, idx).trim();
    if (!prefix) return '—';
    return prefix.toUpperCase() === 'LOPNV' ? 'Nguyện vọng' : prefix;
  }

  trangThaiBadge(lop: LopHocPhan): { value: string; mau: BadgeSac; label: string } {
    if (this.daDangKy(lop)) {
      return { value: 'ACTIVE', mau: 'success', label: 'Đã đăng ký' };
    }
    if (lop.trang_thai === 'CANCELLED') {
      return { value: 'CANCELLED', mau: 'danger', label: 'Đã hủy' };
    }
    if (lop.trang_thai === 'CLOSED') {
      return { value: 'CLOSED', mau: 'neutral', label: 'Đã đóng' };
    }
    if (this.conCho(lop) <= 0) {
      return { value: 'FULL', mau: 'warning', label: 'Đã đầy' };
    }
    if (!this.laThucTapTotNghiep(lop) && this.tinhTrangTrung(lop) === 'trung') {
      return { value: 'CONFLICT', mau: 'danger', label: 'Trùng lịch' };
    }
    return { value: 'OPEN', mau: 'info', label: 'Đang mở' };
  }

  readonly tkbTheoO = computed(() => {
    const bang = new Map<string, OTrongTkb[]>();
    const them = (thu: number, ca: CaHoc, item: OTrongTkb) => {
      const khoa = `${thu}|${ca}`;
      const ds = bang.get(khoa) ?? [];
      if (!ds.some((cu) => cu.id === item.id)) {
        ds.push(item);
        bang.set(khoa, ds);
      }
    };

    const daDangKy = this.daDangKyIds();
    const buoiDaDangKy: BuoiLich[] = [];

    for (const [lopId, ds] of this.lichTheoLop()) {
      if (!daDangKy.has(lopId)) continue;
      for (const b of ds) {
        if (b.trang_thai === 'CANCELLED') continue;
        buoiDaDangKy.push(b);
        const thu = this.thuSoTuNgay(b.ngay_hoc);
        if (thu === null) continue;
        const ca = this.xacDinhCa(b.tiet_bat_dau, b.gio_bat_dau);
        const tiet =
          b.tiet_bat_dau && b.tiet_ket_thuc
            ? `Tiết ${b.tiet_bat_dau}–${b.tiet_ket_thuc}`
            : `${this.rutGonGio(b.gio_bat_dau)}–${this.rutGonGio(b.gio_ket_thuc)}`;
        const phong = b.phong_hoc?.ma_phong || b.phong_hoc?.ten_phong || '';
        them(thu, ca, {
          id: `dk-${lopId}-${thu}-${ca}-${tiet}`,
          maLopHp: b.lop_hoc_phan?.ma_lop_hp || `LHP #${lopId}`,
          tenMon: b.mon_hoc?.ten_mon || '',
          tiet,
          phong,
          loai: 'da-dang-ky',
        });
      }
    }

    const lopXem = this.lopDangChon();
    if (lopXem && !this.laThucTapTotNghiep(lopXem) && !daDangKy.has(lopXem.id)) {
      const tomTat = lopXem.lich_hoc_tom_tat ?? [];
      if (tomTat.length > 0) {
        for (const slot of tomTat) {
          const thu = this.chuanHoaThuSo(slot.thu);
          if (thu === null) continue;
          const ca = this.xacDinhCa(slot.tiet_bat_dau, slot.gio_bat_dau);
          const tiet =
            slot.tiet_bat_dau && slot.tiet_ket_thuc
              ? `Tiết ${slot.tiet_bat_dau}–${slot.tiet_ket_thuc}`
              : `${this.rutGonGio(slot.gio_bat_dau)}–${this.rutGonGio(slot.gio_ket_thuc)}`;
          const biTrung = buoiDaDangKy.some((b) => this.trungSlotVoiBuoi(slot, thu, b));
          them(thu, ca, {
            id: `preview-${lopXem.id}-${thu}-${ca}-${tiet}`,
            maLopHp: lopXem.ma_lop_hp,
            tenMon: lopXem.mon_hoc.ten_mon,
            tiet,
            phong: this.tenPhong(slot.phong_hoc),
            loai: biTrung ? 'trung-lich' : 'xem-truoc',
          });
        }
      } else {
        const ds = this.lichTheoLop().get(lopXem.id) ?? [];
        for (const bMoi of ds) {
          if (bMoi.trang_thai === 'CANCELLED') continue;
          const thu = this.thuSoTuNgay(bMoi.ngay_hoc);
          if (thu === null) continue;
          const ca = this.xacDinhCa(bMoi.tiet_bat_dau, bMoi.gio_bat_dau);
          const tiet =
            bMoi.tiet_bat_dau && bMoi.tiet_ket_thuc
              ? `Tiết ${bMoi.tiet_bat_dau}–${bMoi.tiet_ket_thuc}`
              : `${this.rutGonGio(bMoi.gio_bat_dau)}–${this.rutGonGio(bMoi.gio_ket_thuc)}`;
          const ngayMoi = bMoi.ngay_hoc.slice(0, 10);
          const biTrung = buoiDaDangKy.some(
            (bCu) => bCu.ngay_hoc.slice(0, 10) === ngayMoi && this.trungKhungGioHoacTiet(bMoi, bCu),
          );
          them(thu, ca, {
            id: `preview-${lopXem.id}-${thu}-${ca}-${tiet}`,
            maLopHp: lopXem.ma_lop_hp,
            tenMon: lopXem.mon_hoc.ten_mon,
            tiet,
            phong: bMoi.phong_hoc?.ma_phong || bMoi.phong_hoc?.ten_phong || '',
            loai: biTrung ? 'trung-lich' : 'xem-truoc',
          });
        }
      }
    }

    return bang;
  });

  oTkb(thu: number, ca: CaHoc): OTrongTkb[] {
    return this.tkbTheoO().get(`${thu}|${ca}`) ?? [];
  }

  private xacDinhCa(tietBatDau: number | null, gioBatDau: string | null): CaHoc {
    if (tietBatDau !== null) {
      if (tietBatDau <= 6) return 'sang';
      if (tietBatDau <= 12) return 'chieu';
      return 'toi';
    }
    const phut = this.phutTrongNgay(gioBatDau);
    if (phut !== null) {
      if (phut < 12 * 60) return 'sang';
      if (phut < 18 * 60) return 'chieu';
      return 'toi';
    }
    return 'sang';
  }

  // ---------------- Lịch học ----------------

  /**
   * Tải buổi học của cả học kỳ để dựng cột Lịch và Trùng.
   *
   * Chỉ tải khi người dùng thực sự mở một môn — màn đăng ký mở lên không cần
   * lịch. Lỗi API lịch không chặn đăng ký: cột Trùng hiện "—" thay vì đoán bừa.
   */
  private taiLichNeuCan(): void {
    const hocKyId = this.hocKyId();
    if (!hocKyId || this.lichDaTaiChoKy === hocKyId) return;

    this.lichDaTaiChoKy = hocKyId;
    this.lichHoc.layTatCa({ hoc_ky_id: hocKyId }).subscribe({
      next: (ds) => {
        const bang = new Map<number, BuoiLich[]>();
        for (const b of ds) {
          const lopId = b.lop_hoc_phan?.id;
          if (!lopId) continue;
          const cu = bang.get(lopId) ?? [];
          cu.push(b);
          bang.set(lopId, cu);
        }
        this.lichTheoLop.set(bang);
        this.daTaiLich.set(true);
      },
      error: () => {
        this.lichTheoLop.set(new Map());
        this.daTaiLich.set(false);
      },
    });
  }

  moTaLich(lop: LopHocPhan): string {
    const tomTat = lop.lich_hoc_tom_tat ?? [];
    if (tomTat.length > 0) {
      const nhom = new Map<string, string>();
      for (const item of tomTat) {
        const thu = this.dinhDangThu(item.thu);
        const tiet =
          item.tiet_bat_dau && item.tiet_ket_thuc
            ? `Tiết ${item.tiet_bat_dau}–${item.tiet_ket_thuc}`
            : '';
        const gio =
          item.gio_bat_dau && item.gio_ket_thuc
            ? `${this.rutGonGio(item.gio_bat_dau)}–${this.rutGonGio(item.gio_ket_thuc)}`
            : '';
        const phong = this.tenPhong(item.phong_hoc);
        const khoangNgay = this.dinhDangKhoangNgay(item.ngay_dau, item.ngay_cuoi);
        const chuoi = [thu, tiet || gio, phong, tiet && gio ? gio : '', khoangNgay]
          .filter(Boolean)
          .join(' · ');
        if (chuoi) nhom.set(chuoi, chuoi);
      }
      return [...nhom.values()].slice(0, 3).join('; ') || '—';
    }

    const ds = this.lichTheoLop().get(lop.id) ?? [];
    const nhom = new Map<string, { chuoi: string; ngayDau: string; ngayCuoi: string }>();

    for (const b of ds) {
      if (b.trang_thai === 'CANCELLED') continue;
      const thu = this.thuTrongTuan(b.ngay_hoc);
      const tiet =
        b.tiet_bat_dau && b.tiet_ket_thuc
          ? `Tiết ${b.tiet_bat_dau}–${b.tiet_ket_thuc}`
          : '';
      const gio =
        b.gio_bat_dau && b.gio_ket_thuc
          ? `${this.rutGonGio(b.gio_bat_dau)}–${this.rutGonGio(b.gio_ket_thuc)}`
          : '';
      const phong = b.phong_hoc?.ma_phong || b.phong_hoc?.ten_phong || '';
      const chuoi = [thu, tiet || gio, phong, tiet && gio ? gio : ''].filter(Boolean).join(' · ');
      const ngay = b.ngay_hoc.slice(0, 10);
      if (chuoi) {
        const cu = nhom.get(chuoi);
        if (!cu) {
          nhom.set(chuoi, { chuoi, ngayDau: ngay, ngayCuoi: ngay });
        } else {
          if (ngay < cu.ngayDau) cu.ngayDau = ngay;
          if (ngay > cu.ngayCuoi) cu.ngayCuoi = ngay;
        }
      }
    }

    return (
      [...nhom.values()]
        .slice(0, 3)
        .map((item) => {
          const khoang = this.dinhDangKhoangNgay(item.ngayDau, item.ngayCuoi);
          return khoang ? `${item.chuoi} · ${khoang}` : item.chuoi;
        })
        .join('; ') || '—'
    );
  }

  private dinhDangKhoangNgay(
    ngayDau: string | null | undefined,
    ngayCuoi: string | null | undefined,
  ): string {
    const dau = this.dinhDangNgayVn(ngayDau);
    const cuoi = this.dinhDangNgayVn(ngayCuoi);
    if (dau && cuoi) return dau === cuoi ? dau : `${dau} – ${cuoi}`;
    return dau || cuoi || '';
  }

  private dinhDangNgayVn(ngay: string | null | undefined): string {
    if (!ngay) return '';
    const [nam, thang, ngayTrong] = ngay.slice(0, 10).split('-');
    if (!nam || !thang || !ngayTrong) return '';
    return `${ngayTrong}/${thang}/${nam}`;
  }

  tinhTrangTrung(lop: LopHocPhan): TinhTrangTrung {
    if (this.laThucTapTotNghiep(lop)) return 'khong';
    if (!this.daTaiLich()) return 'chua-ro';

    const daDangKy = this.daDangKyIds();
    if (daDangKy.size === 0) return 'khong';

    const buoiDaDangKy: BuoiLich[] = [];
    for (const [lopId, ds] of this.lichTheoLop()) {
      if (lopId === lop.id || !daDangKy.has(lopId)) continue;
      for (const b of ds) {
        if (b.trang_thai !== 'CANCELLED') buoiDaDangKy.push(b);
      }
    }
    if (buoiDaDangKy.length === 0) return 'khong';

    const tomTat = lop.lich_hoc_tom_tat ?? [];
    if (tomTat.length > 0) {
      for (const slot of tomTat) {
        const thuSlot = this.chuanHoaThuSo(slot.thu);
        for (const b of buoiDaDangKy) {
          if (this.trungSlotVoiBuoi(slot, thuSlot, b)) return 'trung';
        }
      }
      return 'khong';
    }

    const ds = this.lichTheoLop().get(lop.id) ?? [];
    for (const bMoi of ds) {
      if (bMoi.trang_thai === 'CANCELLED') continue;
      const ngayMoi = bMoi.ngay_hoc.slice(0, 10);
      for (const bCu of buoiDaDangKy) {
        if (bCu.ngay_hoc.slice(0, 10) !== ngayMoi) continue;
        if (this.trungKhungGioHoacTiet(bMoi, bCu)) return 'trung';
      }
    }
    return 'khong';
  }

  private trungSlotVoiBuoi(
    slot: LichHocTomTat,
    thuSlot: number | null,
    b: BuoiLich,
  ): boolean {
    const thuBuoi = this.thuSoTuNgay(b.ngay_hoc);
    if (thuSlot !== null && thuBuoi !== null && thuSlot !== thuBuoi) return false;

    const ngayBuoi = b.ngay_hoc.slice(0, 10);
    if (slot.ngay_dau && ngayBuoi < slot.ngay_dau.slice(0, 10)) return false;
    if (slot.ngay_cuoi && ngayBuoi > slot.ngay_cuoi.slice(0, 10)) return false;

    return this.trungKhungGioHoacTiet(slot, b);
  }

  private trungKhungGioHoacTiet(
    a: {
      tiet_bat_dau: number | null;
      tiet_ket_thuc: number | null;
      gio_bat_dau: string | null;
      gio_ket_thuc: string | null;
    },
    b: {
      tiet_bat_dau: number | null;
      tiet_ket_thuc: number | null;
      gio_bat_dau: string | null;
      gio_ket_thuc: string | null;
    },
  ): boolean {
    if (
      a.tiet_bat_dau !== null &&
      a.tiet_ket_thuc !== null &&
      b.tiet_bat_dau !== null &&
      b.tiet_ket_thuc !== null
    ) {
      return a.tiet_bat_dau <= b.tiet_ket_thuc && b.tiet_bat_dau <= a.tiet_ket_thuc;
    }

    const aStart = this.phutTrongNgay(a.gio_bat_dau);
    const aEnd = this.phutTrongNgay(a.gio_ket_thuc);
    const bStart = this.phutTrongNgay(b.gio_bat_dau);
    const bEnd = this.phutTrongNgay(b.gio_ket_thuc);
    if (aStart !== null && aEnd !== null && bStart !== null && bEnd !== null) {
      return aStart < bEnd && bStart < aEnd;
    }
    return false;
  }

  private phutTrongNgay(gio: string | null | undefined): number | null {
    if (!gio) return null;
    const match = gio.trim().match(/^(\d{1,2}):(\d{2})/);
    if (!match) return null;
    return Number(match[1]) * 60 + Number(match[2]);
  }

  private rutGonGio(gio: string | null | undefined): string {
    if (!gio) return '';
    return gio.trim().slice(0, 5);
  }

  private tenPhong(phong: LichHocTomTat['phong_hoc']): string {
    if (!phong) return '';
    if (typeof phong === 'string') return phong;
    return phong.ma_phong || phong.ten_phong || '';
  }

  private dinhDangThu(thu: number | string | null | undefined): string {
    const so = this.chuanHoaThuSo(thu);
    if (so === null) return typeof thu === 'string' ? thu.trim() : '';
    return so === 8 ? 'CN' : `T${so}`;
  }

  private chuanHoaThuSo(thu: number | string | null | undefined): number | null {
    if (thu === null || thu === undefined || thu === '') return null;
    if (typeof thu === 'number') {
      if (thu === 0) return 8;
      return thu >= 2 && thu <= 8 ? thu : null;
    }
    const t = thu.trim().toUpperCase();
    if (t === 'CN') return 8;
    const m = t.match(/^T([2-7])$/);
    if (m) return Number(m[1]);
    const n = Number(t);
    if (!Number.isNaN(n)) return n === 0 ? 8 : n >= 2 && n <= 8 ? n : null;
    return null;
  }

  private thuSoTuNgay(ngay: string): number | null {
    const [nam, thang, ngayTrong] = ngay.split(' ')[0].split('-').map(Number);
    if (!nam || !thang || !ngayTrong) return null;
    const day = new Date(nam, thang - 1, ngayTrong).getDay();
    return day === 0 ? 8 : day + 1;
  }

  /** `2026-11-16` → `T2` … `CN`. Tạo Date theo giờ địa phương để không lệch ngày. */
  private thuTrongTuan(ngay: string): string {
    const [nam, thang, ngayTrong] = ngay.split(' ')[0].split('-').map(Number);
    if (!nam || !thang || !ngayTrong) return '';
    const thu = new Date(nam, thang - 1, ngayTrong).getDay();
    return ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'][thu] ?? '';
  }

  tenChuongTrinh(ct: ChuongTrinhDaoTao): string {
    const nganh = ct.nganh?.ten_nganh ?? ct.ten;
    return `${nganh} khóa ${ct.khoa_hoc}`;
  }

  readonly nhanLoai = nhanLoaiHocPhan;
  readonly sacLoai = sacLoaiHocPhan;
}
