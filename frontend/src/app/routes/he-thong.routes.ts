import { Routes } from '@angular/router';
import { roleGuard } from '@core/auth/auth.guard';

/**
 * Route quản trị Hệ thống: menu, cấu hình và tài khoản.
 * Tách riêng để không buộc nhóm Học vụ sửa file route của nhau.
 */
export const heThongRoutes: Routes = [
  {
    path: 'menu/:id/sua',
    canActivate: [roleGuard],
    data: { roles: ['ADMIN'], permissions: ['menus.manage'], editMode: true, title: 'Sửa menu' },
    loadComponent: () => import('@features/hoc-vu/menu/chi-tiet').then((m) => m.MenuChiTiet),
  },
  {
    path: 'menu/:id',
    canActivate: [roleGuard],
    data: { roles: ['ADMIN'], permissions: ['menus.manage'], title: 'Chi tiết menu' },
    loadComponent: () => import('@features/hoc-vu/menu/chi-tiet').then((m) => m.MenuChiTiet),
  },
  {
    path: 'menu',
    canActivate: [roleGuard],
    data: { roles: ['ADMIN'], permissions: ['menus.manage'], ma: 'SCR-47', title: 'Quản lý menu' },
    loadComponent: () => import('@features/hoc-vu/menu/quan-ly').then((m) => m.MenuQuanLy),
  },
  {
    path: 'cau-hinh/:hocKyId/sua',
    canActivate: [roleGuard],
    data: { roles: ['ADMIN'], permissions: ['settings.manage'], ma: 'SCR-49', title: 'Sửa cấu hình điểm', editMode: true },
    loadComponent: () => import('@features/he-thong/cau-hinh/cau-hinh').then((m) => m.CauHinhPage),
  },
  {
    path: 'cau-hinh/:hocKyId',
    canActivate: [roleGuard],
    data: { roles: ['ADMIN'], permissions: ['settings.manage'], ma: 'SCR-49', title: 'Chi tiết cấu hình điểm' },
    loadComponent: () => import('@features/he-thong/cau-hinh/cau-hinh').then((m) => m.CauHinhPage),
  },
  {
    path: 'cau-hinh',
    canActivate: [roleGuard],
    data: { roles: ['ADMIN'], permissions: ['settings.manage'], ma: 'SCR-49', title: 'Cấu hình' },
    loadComponent: () => import('@features/he-thong/cau-hinh/cau-hinh').then((m) => m.CauHinhPage),
  },
  {
    path: 'nguoi-dung/them',
    canActivate: [roleGuard],
    data: { roles: ['ADMIN'], permissions: ['users.manage'], ma: 'SCR-51', title: 'Thêm người dùng' },
    loadComponent: () => import('@features/he-thong/nguoi-dung/form').then((m) => m.NguoiDungForm),
  },
  {
    path: 'nguoi-dung/:id/sua',
    canActivate: [roleGuard],
    data: { roles: ['ADMIN'], permissions: ['users.manage'], ma: 'SCR-51', title: 'Sửa người dùng' },
    loadComponent: () => import('@features/he-thong/nguoi-dung/form').then((m) => m.NguoiDungForm),
  },
  {
    path: 'nguoi-dung',
    canActivate: [roleGuard],
    data: { roles: ['ADMIN'], permissions: ['users.manage'], ma: 'SCR-50', title: 'Người dùng' },
    loadComponent: () =>
      import('@features/he-thong/nguoi-dung/danh-sach').then((m) => m.NguoiDungDanhSach),
  },
  {
    path: 'nhat-ky',
    canActivate: [roleGuard],
    data: { roles: ['ADMIN'], permissions: ['audit_logs.view'], title: 'Nhật ký hệ thống' },
    loadComponent: () => import('@features/he-thong/nhat-ky/nhat-ky').then((m) => m.NhatKyPage),
  },
  {
    path: 'phan-quyen',
    canActivate: [roleGuard],
    data: { roles: ['ADMIN'], permissions: ['roles.manage'], ma: 'SCR-52', title: 'Phân quyền RBAC' },
    loadComponent: () => import('@features/he-thong/phan-quyen/phan-quyen').then((m) => m.PhanQuyenPage),
  },
];
