import { Directive, TemplateRef, ViewContainerRef, effect, inject, input } from '@angular/core';
import { AuthService } from '@core/auth/auth.service';

/**
 * Directive cấu trúc kiểm tra quyền RBAC trên UI:
 *   <button *appCoQuyen="'roles.manage'">...</button>
 *   <button *appCoQuyen="['exams.manage', 'exams.auto_schedule']">...</button>
 */
@Directive({
  selector: '[appCoQuyen]',
  standalone: true,
})
export class CoQuyenDirective {
  private readonly templateRef = inject(TemplateRef<unknown>);
  private readonly viewContainer = inject(ViewContainerRef);
  private readonly auth = inject(AuthService);
  private daTao = false;

  readonly appCoQuyen = input.required<string | string[]>();

  constructor() {
    effect(() => {
      const yeuCau = this.appCoQuyen();
      const danhSach = Array.isArray(yeuCau) ? yeuCau : [yeuCau];
      const hopLe = this.auth.coBatKyQuyen(danhSach);

      if (hopLe && !this.daTao) {
        this.viewContainer.createEmbeddedView(this.templateRef);
        this.daTao = true;
      } else if (!hopLe && this.daTao) {
        this.viewContainer.clear();
        this.daTao = false;
      }
    });
  }
}
