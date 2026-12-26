import http from 'k6/http';
import { check } from 'k6';

const BASE = __ENV.BASE_URL || 'http://127.0.0.1:8000';

export const options = {
  vus: 1,
  iterations: 1,
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<1500'],
  },
};

export function setup() {
  const res = http.post(
    `${BASE}/api/auth/login`,
    JSON.stringify({ email: 'admin@example.com', password: 'password' }),
    { headers: { 'Content-Type': 'application/json', Accept: 'application/json' } },
  );
  check(res, { 'đăng nhập ADMIN 200': (r) => r.status === 200 });
  return { token: res.json('data.token') };
}

export default function (data) {
  const headers = { Authorization: `Bearer ${data.token}`, Accept: 'application/json' };

  for (const path of ['/api/auth/me', '/api/options/subjects', '/api/sections?hoc_ky_id=12&per_page=10']) {
    const res = http.get(`${BASE}${path}`, { headers });
    check(res, { [`GET ${path} → 200`]: (r) => r.status === 200 });
  }
}
