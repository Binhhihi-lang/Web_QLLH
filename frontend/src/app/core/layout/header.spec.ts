import { signal } from '@angular/core';
import { provideRouter } from '@angular/router';
import { TestBed } from '@angular/core/testing';
import { of } from 'rxjs';
import { MenuApi, MenuService } from '@core/services/menu.service';
import { Header } from './header';

describe('Header', () => {
  let fixture: ReturnType<typeof TestBed.createComponent<Header>>;
  let menuService: {
    layMenuHeader: ReturnType<typeof vi.fn>;
    phienBan: ReturnType<typeof signal<number>>;
  };

  beforeEach(() => {
    const menus: MenuApi[] = [
      {
        id: 1,
        ten: 'Giới thiệu',
        url: '/gioi-thieu',
        vi_tri: 'header',
        nhom: null,
        vai_tro: null,
        thu_tu: 1,
        trang_thai: true,
      },
      {
        id: 2,
        ten: 'Hướng dẫn',
        url: 'https://example.com/huong-dan',
        vi_tri: 'header',
        nhom: null,
        vai_tro: ['ADMIN'],
        thu_tu: 2,
        trang_thai: true,
      },
    ];
    menuService = {
      layMenuHeader: vi.fn(() => of(menus)),
      phienBan: signal(0),
    };
    TestBed.configureTestingModule({
      imports: [Header],
      providers: [provideRouter([]), { provide: MenuService, useValue: menuService }],
    });
    fixture = TestBed.createComponent(Header);
    fixture.detectChanges();
  });

  it('loads header links from the API and opens external links safely', () => {
    expect(menuService.layMenuHeader).toHaveBeenCalledOnce();
    expect(fixture.nativeElement.textContent).toContain('Giới thiệu');
    const external = fixture.nativeElement.querySelector(
      'a[href="https://example.com/huong-dan"]',
    );
    expect(external.getAttribute('target')).toBe('_blank');
    expect(external.getAttribute('rel')).toContain('noopener');
  });

  it('reloads header links after a menu mutation', () => {
    menuService.layMenuHeader
      .mockReturnValueOnce(
        of([
          {
            id: 3,
            ten: 'Thông báo',
            url: '/thong-bao',
            vi_tri: 'header',
            nhom: null,
            vai_tro: null,
            thu_tu: 1,
            trang_thai: true,
          },
        ]),
      );
    menuService.phienBan.set(1);
    fixture.detectChanges();

    expect(menuService.layMenuHeader).toHaveBeenCalledTimes(2);
    expect(fixture.nativeElement.textContent).toContain('Thông báo');
  });

  /**
   * Ở 390px header từng rộng 482px rồi bị `.khung` cắt mất avatar và tên người
   * dùng. Nguyên nhân: `.tim` là flex item nhưng không có `min-width: 0`, nên
   * `min-width: auto` giữ hộp tìm kiếm ở bề rộng nội dung (placeholder dài).
   * Test khoá hai khai báo đã chữa. Đọc metadata component thay vì layout thật
   * vì jsdom không tính được bố cục flex.
   */
  it('hộp tìm kiếm co được để header không tràn ở màn hẹp', () => {
    const metadata = (Header as unknown as { ɵcmp: { styles: string[] } }).ɵcmp;
    const css = (metadata.styles ?? []).join('\n');

    expect(css).toContain('min-width: 0');
    expect(css).toMatch(/@media \(max-width: 480px\)/);
  });

  it('hiển thị ảnh đại diện khi avatarUrl hợp lệ', () => {
    fixture.componentRef.setInput('hoTen', 'Nguyễn Văn An');
    fixture.componentRef.setInput('avatarUrl', 'https://example.com/avatar.jpg');
    fixture.detectChanges();

    const img = fixture.nativeElement.querySelector('.avatar img') as HTMLImageElement | null;
    expect(img).not.toBeNull();
    expect(img?.getAttribute('src')).toBe('https://example.com/avatar.jpg');
    expect(img?.getAttribute('referrerpolicy')).toBe('no-referrer');
    expect(img?.getAttribute('alt')).toBe('Nguyễn Văn An');
    expect(fixture.nativeElement.querySelector('.avatar')?.textContent?.trim()).toBe('');
  });

  it('hiển thị ảnh đại diện dạng data URL và bỏ qua chuỗi chỉ có khoảng trắng', () => {
    fixture.componentRef.setInput('hoTen', 'Nguyễn Văn An');
    fixture.componentRef.setInput('avatarUrl', '   ');
    fixture.detectChanges();
    expect(fixture.nativeElement.querySelector('.avatar img')).toBeNull();
    expect(fixture.nativeElement.querySelector('.avatar')?.textContent?.trim()).toBe('VA');

    const dataUri = 'data:image/jpeg;base64,/9j/4AAQSkZJRg==';
    fixture.componentRef.setInput('avatarUrl', dataUri);
    fixture.detectChanges();
    const img = fixture.nativeElement.querySelector('.avatar img') as HTMLImageElement | null;
    expect(img?.getAttribute('src')).toBe(dataUri);
  });

  it('hiển thị chữ viết tắt khi avatarUrl là null', () => {
    fixture.componentRef.setInput('hoTen', 'Nguyễn Văn An');
    fixture.componentRef.setInput('avatarUrl', null);
    fixture.detectChanges();

    expect(fixture.nativeElement.querySelector('.avatar img')).toBeNull();
    expect(fixture.nativeElement.querySelector('.avatar')?.textContent?.trim()).toBe('VA');
  });

  it('chuyển về chữ viết tắt khi ảnh đại diện bị lỗi tải', () => {
    fixture.componentRef.setInput('hoTen', 'Nguyễn Văn An');
    fixture.componentRef.setInput('avatarUrl', 'https://example.com/broken.jpg');
    fixture.detectChanges();

    const img = fixture.nativeElement.querySelector('.avatar img') as HTMLImageElement;
    img.dispatchEvent(new Event('error'));
    fixture.detectChanges();

    expect(fixture.nativeElement.querySelector('.avatar img')).toBeNull();
    expect(fixture.nativeElement.querySelector('.avatar')?.textContent?.trim()).toBe('VA');
  });
});
