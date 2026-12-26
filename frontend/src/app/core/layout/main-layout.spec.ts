import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { signal } from '@angular/core';
import { of } from 'rxjs';
import { AuthService } from '@core/auth/auth.service';
import { NguoiDung } from '@core/models/dao-tao.model';
import { MenuService } from '@core/services/menu.service';
import { MainLayout } from './main-layout';

/**
 * Khung ứng dụng — khoá lỗi "cuộn xuống thấy khoảng trắng".
 *
 * Người dùng báo 2026-11-11: cuộn trang dashboard sinh viên/giảng viên xuống
 * thì header và sidebar trôi mất, bên dưới là khoảng trắng lớn. Đo được:
 * `document.scrollingElement.scrollHeight` = **1372px** trong khi viewport
 * 582px → 790px trắng, và cuộn được cả cửa sổ.
 *
 * Nguyên nhân: `main.noi-dung` có `overflow-y: auto` với nội dung 2423px nhưng
 * không có containing block gần nhất, nên vùng cuộn của nó bị tính vào
 * document; `overflow: hidden` trên `.khung` không chặn được. Thêm
 * `position: relative` cho `.khung` thì document về đúng viewport.
 *
 * jsdom không tính bố cục thật, nên test đọc khai báo CSS của component.
 */
describe('MainLayout', () => {
  const styles = (): string =>
    (Array.from(document.querySelectorAll('style'))
      .map((o) => o.textContent ?? '')
      .join('\n')
      // Angular gắn scope vào selector; bỏ để so khớp như mã nguồn.
      .replace(/\[_ng(content|host)-[^\]]*\]/g, '')
      .replace(/\s+/g, ' '));

  function tao(nguoiDungBanDau: NguoiDung = {
    id: 1,
    name: 'Test User',
    email: 't@e.vn',
    avatar_url: null,
    vai_tro: 'ADMIN',
    trang_thai: true,
    must_change_password: false,
    ho_so: null,
  }) {
    const nguoiDungSignal = signal<NguoiDung | null>(nguoiDungBanDau);
    TestBed.configureTestingModule({
      imports: [MainLayout],
      providers: [
        provideRouter([]),
        {
          provide: MenuService,
          useValue: {
            layMenuSidebar: vi.fn(() => of([])),
            layMenuHeader: vi.fn(() => of([])),
            phienBan: signal(0),
          },
        },
        {
          provide: AuthService,
          useValue: {
            nguoiDung: nguoiDungSignal,
            dangXuat: vi.fn(() => of(null)),
            vaiTroHieuLuc: () => (nguoiDungSignal()?.vai_tro ? [nguoiDungSignal()!.vai_tro] : []),
            tenVaiTroHienThi: () => 'Quản trị viên',
          },
        },
      ],
    });
    const fixture = TestBed.createComponent(MainLayout);
    fixture.detectChanges();
    return { fixture, nguoiDungSignal };
  }

  it('khung có position relative để vùng cuộn của main không đẩy document', () => {
    tao();
    const css = styles();
    // Lấy khối .khung, bỏ chú thích để không khớp chữ trong comment.
    const khongChuThich = css.replace(/\/\*[\s\S]*?\*\//g, '');
    const khoi = khongChuThich.match(/\.khung \{[^}]*\}/)?.[0] ?? '';

    expect(khoi).toBeTruthy();
    expect(khoi).toContain('overflow: hidden');
    expect(khoi).toContain('position: relative');
    expect(khoi).toContain('height: 100vh');
  });

  it('main vẫn là vùng cuộn nội bộ duy nhất', () => {
    tao();
    const khongChuThich = styles().replace(/\/\*[\s\S]*?\*\//g, '');
    const khoi = khongChuThich.match(/\.noi-dung \{[^}]*\}/)?.[0] ?? '';
    expect(khoi).toContain('overflow-y: auto');
    expect(khoi).toContain('flex: 1');
  });

  it('hiển thị ảnh avatar trên header ngay khi AuthService.nguoiDung có avatar_url hoặc được cập nhật', () => {
    const { fixture, nguoiDungSignal } = tao();
    expect(fixture.nativeElement.querySelector('app-header .avatar img')).toBeNull();

    nguoiDungSignal.update((u) =>
      u ? { ...u, avatar_url: 'https://example.com/u1.jpg' } : u,
    );
    fixture.detectChanges();

    const img = fixture.nativeElement.querySelector('app-header .avatar img') as HTMLImageElement | null;
    expect(img).not.toBeNull();
    expect(img?.getAttribute('src')).toBe('https://example.com/u1.jpg');
    expect(img?.getAttribute('referrerpolicy')).toBe('no-referrer');

    const dataUri = 'data:image/jpeg;base64,/9j/4AAQSkZJRg==';
    nguoiDungSignal.update((u) => (u ? { ...u, avatar_url: dataUri } : u));
    fixture.detectChanges();

    const img2 = fixture.nativeElement.querySelector('app-header .avatar img') as HTMLImageElement | null;
    expect(img2?.getAttribute('src')).toBe(dataUri);
  });
});
