import { ActivatedRoute, Router, convertToParamMap } from '@angular/router';
import { docQuerySo, docQueryString, dongBoQueryUrl } from './bo-loc-url';

describe('bo-loc-url', () => {
  const taoRoute = (params: Record<string, string>): ActivatedRoute =>
    ({
      snapshot: {
        queryParamMap: convertToParamMap(params),
      },
    }) as unknown as ActivatedRoute;

  it('reads string and bounded numeric query params with defaults', () => {
    const route = taoRoute({ q: 'ktpm', page: '3', per_page: '25', bad: '-5' });

    expect(docQueryString(route, 'q')).toBe('ktpm');
    expect(docQueryString(route, 'missing', 'ALL')).toBe('ALL');
    expect(docQuerySo(route, 'page', 1)).toBe(3);
    expect(docQuerySo(route, 'per_page', 10, [10, 25, 50, 100])).toBe(25);
    expect(docQuerySo(route, 'per_page', 10, [10, 50])).toBe(10);
    expect(docQuerySo(route, 'bad', 1)).toBe(1);
  });

  it('skips router.navigate when URL query params already match defaults', () => {
    const navigate = vi.fn().mockResolvedValue(true);
    const router = { navigate } as unknown as Router;
    const route = taoRoute({});

    dongBoQueryUrl(router, route, { q: '', page: 1, per_page: 10 });

    expect(navigate).not.toHaveBeenCalled();
  });

  it('merges changed query params with replaceUrl and clears empty/default keys', () => {
    const navigate = vi.fn().mockResolvedValue(true);
    const router = { navigate } as unknown as Router;
    const route = taoRoute({ page: '2' });

    dongBoQueryUrl(router, route, { q: 'cntt', khoa_id: 1, page: 1, per_page: 25 });

    expect(navigate).toHaveBeenCalledWith([], {
      relativeTo: route,
      queryParams: {
        q: 'cntt',
        khoa_id: '1',
        page: null,
        per_page: '25',
      },
      queryParamsHandling: 'merge',
      replaceUrl: true,
    });
  });
});
