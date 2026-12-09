import { Component, ElementRef, computed, input, output, signal, viewChild } from '@angular/core';

/**
 * Ô nhập Ảnh đại diện dùng chung cho Sinh viên, Giảng viên, Quản trị viên / Người dùng và Hồ sơ cá nhân:
 * - Cho phép nhập trực tiếp đường dẫn URL ảnh (`https://...` hoặc `/images/...`).
 * - Cho phép chọn file ảnh từ máy tính (`<input type="file" accept="image/*">`), tự thu gọn kích thước
 *   qua `<canvas>` (hoặc đọc Data URL) để hiển thị xem trước và lưu vào `avatar_url`.
 * - Hỗ trợ gỡ ảnh về trạng thái chữ viết tắt mặc định.
 */
@Component({
  selector: 'app-avatar-input',
  standalone: true,
  template: `
    <div class="khung-avatar">
      <span class="nhan-truong">{{ nhan() }}</span>
      <div class="than-avatar">
        <div class="xem-truoc" [attr.aria-label]="'Xem trước ' + nhan()">
          @if (giaTri() && !loiAnh()) {
            <img [src]="giaTri()!" alt="" referrerpolicy="no-referrer" (error)="loiAnh.set(true)" />
          } @else {
            <span>{{ chuVietTat() }}</span>
          }
        </div>

        <div class="cot-nhap">
          <div class="hang-url">
            <input
              [id]="id()"
              type="url"
              class="o-url"
              [placeholder]="placeholder()"
              [value]="giaTriHienThi()"
              (input)="nhapUrl($event)"
            />
            <input
              #fileInput
              type="file"
              class=" tep-an"
              accept="image/png,image/jpeg,image/webp,image/gif"
              (change)="chonTep($event)"
            />
            <button type="button" class="nut-chon-tep" (click)="moHopChonTep()">
              <span class="material-icons" aria-hidden="true">upload</span>
              Chọn từ máy
            </button>
            @if (giaTri()) {
              <button type="button" class="nut-xoa-anh" (click)="xoaAnh()" title="Gỡ ảnh đại diện">
                <span class="material-icons" aria-hidden="true">delete_outline</span>
                Gỡ ảnh
              </button>
            }
          </div>

          <small class="goi-y">
            @if (laAnhTuMay()) {
              Đã tải ảnh từ máy tính ({{ tenTepDaChon() || 'ảnh nội bộ' }}). Bạn cũng có thể dán URL ảnh để thay thế.
            } @else {
              Dán đường dẫn URL ảnh (https://...) hoặc bấm "Chọn từ máy" để tải ảnh PNG, JPG, WebP (tối đa 5 MB).
            }
          </small>

          @if (loiTep() || loi()) {
            <small class="loi-truong" role="alert">{{ loiTep() || loi() }}</small>
          }
        </div>
      </div>
    </div>
  `,
  styles: `
    :host {
      display: block;
      grid-column: 1 / -1;
    }

    .khung-avatar {
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .nhan-truong {
      color: var(--color-ink);
      font-size: var(--text-small);
      font-weight: 600;
    }

    .than-avatar {
      display: flex;
      align-items: center;
      gap: 14px;
      padding: 12px 14px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius);
      background: var(--color-surface-alt, var(--color-bg));
    }

    .xem-truoc {
      display: grid;
      width: 56px;
      height: 56px;
      flex: 0 0 56px;
      place-items: center;
      overflow: hidden;
      border: 2px solid var(--color-primary-soft);
      border-radius: 50%;
      background: var(--color-primary-soft);
      color: var(--color-primary);
      font-size: 17px;
      font-weight: 700;
    }

    .xem-truoc img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .cot-nhap {
      display: flex;
      min-width: 0;
      flex: 1;
      flex-direction: column;
      gap: 6px;
    }

    .hang-url {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
    }

    .o-url {
      min-width: 200px;
      flex: 1;
      min-height: 38px;
      padding: 8px 11px;
      border: 1.5px solid var(--color-border);
      border-radius: var(--radius);
      background: var(--color-surface);
      color: var(--color-ink);
      font: 400 var(--text-small) var(--font-body);
    }

    .o-url:focus {
      outline: none;
      border-color: var(--color-primary);
      box-shadow: 0 0 0 3px var(--color-primary-soft);
    }

    .tep-an {
      display: none;
    }

    .nut-chon-tep,
    .nut-xoa-anh {
      display: inline-flex;
      min-height: 38px;
      align-items: center;
      gap: 5px;
      padding: 0 12px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius);
      background: var(--color-surface);
      color: var(--color-ink);
      font: 600 var(--text-small) var(--font-body);
      cursor: pointer;
      white-space: nowrap;
    }

    .nut-chon-tep:hover {
      border-color: var(--color-primary);
      color: var(--color-primary);
    }

    .nut-xoa-anh {
      color: var(--color-danger);
    }

    .nut-xoa-anh:hover {
      border-color: var(--color-danger);
      background: var(--color-danger-soft);
    }

    .nut-chon-tep .material-icons,
    .nut-xoa-anh .material-icons {
      font-size: 18px;
    }

    .goi-y {
      color: var(--color-ink-muted);
      font-size: 12px;
      line-height: 1.4;
    }

    .loi-truong {
      color: var(--color-danger);
      font-size: 12px;
      font-weight: 500;
    }

    @media (max-width: 640px) {
      .than-avatar {
        align-items: flex-start;
        flex-direction: column;
      }

      .cot-nhap {
        width: 100%;
      }
    }
  `,
})
export class AvatarInput {
  readonly id = input<string>('avatar-url');
  readonly nhan = input<string>('Ảnh đại diện');
  readonly placeholder = input<string>('Nhập URL ảnh (https://...) hoặc chọn ảnh từ máy');
  readonly giaTri = input<string | null>(null);
  readonly tenGoiY = input<string>('');
  readonly loi = input<string>('');
  readonly giaTriChange = output<string | null>();

  private readonly fileInput = viewChild<ElementRef<HTMLInputElement>>('fileInput');
  readonly loiTep = signal('');
  readonly loiAnh = signal(false);
  readonly tenTepDaChon = signal('');

  readonly laAnhTuMay = computed(() => (this.giaTri() ?? '').startsWith('data:image/'));
  readonly giaTriHienThi = computed(() => {
    const val = this.giaTri() ?? '';
    return val.startsWith('data:image/') ? '' : val;
  });

  readonly chuVietTat = computed(() => {
    const tu = this.tenGoiY().trim().split(/\s+/).filter(Boolean);
    if (tu.length === 0) return 'Ảnh';
    if (tu.length === 1) return tu[0].slice(0, 2).toUpperCase();
    return `${tu[tu.length - 2][0]}${tu[tu.length - 1][0]}`.toUpperCase();
  });

  nhapUrl(suKien: Event): void {
    const raw = (suKien.target as HTMLInputElement).value.trim();
    this.loiTep.set('');
    this.loiAnh.set(false);
    this.tenTepDaChon.set('');
    this.giaTriChange.emit(raw || null);
  }

  moHopChonTep(): void {
    this.fileInput()?.nativeElement.click();
  }

  xoaAnh(): void {
    this.loiTep.set('');
    this.loiAnh.set(false);
    this.tenTepDaChon.set('');
    const inputEl = this.fileInput()?.nativeElement;
    if (inputEl) inputEl.value = '';
    this.giaTriChange.emit(null);
  }

  chonTep(suKien: Event): void {
    const inputEl = suKien.target as HTMLInputElement;
    const file = inputEl.files?.[0];
    if (!file) return;

    this.loiTep.set('');
    this.loiAnh.set(false);

    if (!file.type.startsWith('image/')) {
      this.loiTep.set('Chỉ chấp nhận tệp hình ảnh (PNG, JPG, WebP, GIF).');
      inputEl.value = '';
      return;
    }

    if (file.size > 5 * 1024 * 1024) {
      this.loiTep.set('Kích thước ảnh không được vượt quá 5 MB.');
      inputEl.value = '';
      return;
    }

    this.tenTepDaChon.set(file.name);
    const reader = new FileReader();
    reader.onload = () => {
      const dataUrl = typeof reader.result === 'string' ? reader.result : null;
      if (!dataUrl) {
        this.loiTep.set('Không đọc được tệp ảnh đã chọn.');
        return;
      }
      this.nenAnhNeuCan(dataUrl, (ketQua) => {
        this.giaTriChange.emit(ketQua);
      });
    };
    reader.onerror = () => {
      this.loiTep.set('Không đọc được tệp ảnh đã chọn.');
    };
    reader.readAsDataURL(file);
  }

  private nenAnhNeuCan(dataUrl: string, xong: (url: string) => void): void {
    if (typeof Image === 'undefined' || typeof document === 'undefined') {
      xong(dataUrl);
      return;
    }
    const img = new Image();
    img.onload = () => {
      try {
        const maxSize = 256;
        let width = img.width || maxSize;
        let height = img.height || maxSize;
        if (width > maxSize || height > maxSize) {
          if (width > height) {
            height = Math.round((height * maxSize) / width);
            width = maxSize;
          } else {
            width = Math.round((width * maxSize) / height);
            height = maxSize;
          }
        }
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
          xong(dataUrl);
          return;
        }
        ctx.drawImage(img, 0, 0, width, height);
        xong(canvas.toDataURL('image/jpeg', 0.82));
      } catch {
        xong(dataUrl);
      }
    };
    img.onerror = () => xong(dataUrl);
    img.src = dataUrl;
  }
}
