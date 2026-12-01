import { Component, input } from '@angular/core';

/**
 * Logo độc bản của hệ thống QLLH (Quản lý Lớp học):
 * - Khung squircle xanh học thuật (#0F4C81 → #1668A8 → #0D9488)
 * - Chữ Q cách điệu kết hợp 3 thanh lịch học lệch nhịp và ngôi sao tri thức hổ phách.
 */
@Component({
  selector: 'app-brand-logo',
  standalone: true,
  template: `
    <svg
      [attr.width]="size()"
      [attr.height]="size()"
      viewBox="0 0 48 48"
      fill="none"
      xmlns="http://www.w3.org/2000/svg"
      role="img"
      aria-label="Logo QLLH"
      class="brand-svg"
    >
      <defs>
        <linearGradient id="qllh-bg-grad" x1="4" y1="4" x2="44" y2="44" gradientUnits="userSpaceOnUse">
          <stop offset="0%" stop-color="#0F4C81" />
          <stop offset="55%" stop-color="#1668A8" />
          <stop offset="100%" stop-color="#0D9488" />
        </linearGradient>
        <linearGradient id="qllh-ring-grad" x1="12" y1="10" x2="36" y2="38" gradientUnits="userSpaceOnUse">
          <stop offset="0%" stop-color="#FFFFFF" />
          <stop offset="100%" stop-color="#DCEFFD" />
        </linearGradient>
      </defs>

      <!-- Nền squircle học thuật -->
      <rect x="2" y="2" width="44" height="44" rx="13" fill="url(#qllh-bg-grad)" />
      <rect x="2.75" y="2.75" width="42.5" height="42.5" rx="12.25" stroke="rgba(255,255,255,0.22)" stroke-width="1.5" />

      <!-- Vòng chữ Q cách điệu mở nhẹ phía trên phải để nhường chỗ điểm nhấn lịch học -->
      <path
        d="M34.2 18.2A11.8 11.8 0 1 0 35.8 24.5"
        stroke="url(#qllh-ring-grad)"
        stroke-width="3.4"
        stroke-linecap="round"
      />

      <!-- 3 thanh lịch học / tiết học lệch nhịp bên trong vòng chữ Q -->
      <rect x="17.5" y="18.2" width="10.5" height="2.6" rx="1.3" fill="#FFFFFF" />
      <rect x="17.5" y="22.8" width="13.2" height="2.6" rx="1.3" fill="#BAE6FD" />
      <rect x="17.5" y="27.4" width="8.5" height="2.6" rx="1.3" fill="#FFFFFF" />

      <!-- Đuôi chữ Q vươn hướng phát triển -->
      <path
        d="M28.5 29.8L36.2 37.2"
        stroke="#FCD34D"
        stroke-width="3.6"
        stroke-linecap="round"
      />

      <!-- Điểm nhấn sao học thuật góc trên phải -->
      <path
        d="M37 9.5L38.2 12.8L41.5 14L38.2 15.2L37 18.5L35.8 15.2L32.5 14L35.8 12.8L37 9.5Z"
        fill="#FBBF24"
      />
    </svg>
  `,
  styles: `
    :host {
      display: inline-flex;
      flex: none;
      align-items: center;
      justify-content: center;
      line-height: 0;
    }

    .brand-svg {
      display: block;
      filter: drop-shadow(0 2px 6px rgba(15, 76, 129, 0.25));
    }
  `,
})
export class BrandLogo {
  readonly size = input(36);
}
