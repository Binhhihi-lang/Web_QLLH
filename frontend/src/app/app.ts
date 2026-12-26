import { Component, signal } from '@angular/core';
import { RouterOutlet } from '@angular/router';

@Component({
  selector: 'app-root',
  imports: [RouterOutlet],
  templateUrl: './app.html',
  styleUrl: './app.css'
})
export class App {
  protected readonly title = signal('frontend');

  constructor() {
    try {
      if (typeof document !== 'undefined' && typeof localStorage !== 'undefined') {
        if (localStorage.getItem('giao_dien') === 'dark') {
          document.documentElement.dataset['theme'] = 'dark';
        }
      }
    } catch {
      // Trình duyệt chặn localStorage (chế độ riêng tư) — giữ giao diện sáng mặc định.
    }
  }
}
