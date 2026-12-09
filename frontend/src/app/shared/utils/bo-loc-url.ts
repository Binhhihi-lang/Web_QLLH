import { ActivatedRoute, Router } from '@angular/router';

export function docQueryString(
  route: ActivatedRoute | null | undefined,
  khoa: string,
  macDinh = '',
): string {
  return route?.snapshot?.queryParamMap?.get(khoa) ?? macDinh;
}

export function docQuerySo(
  route: ActivatedRoute | null | undefined,
  khoa: string,
  macDinh: number,
  choPhep?: readonly number[],
): number {
  const raw = route?.snapshot?.queryParamMap?.get(khoa);
  if (!raw) return macDinh;
  const parsed = Number(raw);
  if (!Number.isInteger(parsed) || parsed <= 0) return macDinh;
  if (choPhep && !choPhep.includes(parsed)) return macDinh;
  return parsed;
}

export function dongBoQueryUrl(
  router: Router | null | undefined,
  route: ActivatedRoute | null | undefined,
  thamSo: Record<string, string | number | boolean | null | undefined>,
  tuyChon: { macDinhPage?: number; macDinhPerPage?: number } = {},
): void {
  if (!router || !route || typeof router.navigate !== 'function') return;

  const macDinhPage = tuyChon.macDinhPage ?? 1;
  const macDinhPerPage = tuyChon.macDinhPerPage ?? 10;
  const queryParams: Record<string, string | null> = {};
  const paramMap = route.snapshot?.queryParamMap;
  let thayDoi = false;

  for (const [key, val] of Object.entries(thamSo)) {
    let normalized: string | null;
    if (val === undefined || val === null || val === '') {
      normalized = null;
    } else if (key === 'page' && Number(val) === macDinhPage) {
      normalized = null;
    } else if (key === 'per_page' && Number(val) === macDinhPerPage) {
      normalized = null;
    } else {
      normalized = String(val);
    }

    queryParams[key] = normalized;
    const hienTai = paramMap?.get(key) ?? null;
    if (hienTai !== normalized) {
      thayDoi = true;
    }
  }

  if (!thayDoi) return;

  void router.navigate([], {
    relativeTo: route,
    queryParams,
    queryParamsHandling: 'merge',
    replaceUrl: true,
  });
}
