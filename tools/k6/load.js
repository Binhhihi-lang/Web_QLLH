import http from 'k6/http';
import { check } from 'k6';

const BASE = __ENV.BASE_URL || 'http://127.0.0.1:8000';
const RATE = Number(__ENV.RATE || 5);
const DURATION = __ENV.DURATION || '30s';

export const options = {
  scenarios: {
    doc_api: {
      executor: 'constant-arrival-rate',
      rate: RATE,
      timeUnit: '1s',
      duration: DURATION,
      preAllocatedVUs: 10,
      maxVUs: 30,
    },
  },
  thresholds: {
    http_req_failed: ['rate<0.01'],
    // 95% requests phải dưới 1s
    http_req_duration: ['p(95)<1000'],
  },
};

const PATHS = [
  '/api/auth/me',
  '/api/sections?hoc_ky_id=12&per_page=10',
  '/api/students?per_page=10',
  '/api/options/subjects',
];

export function setup() {
  const tokens = [];
  for (const email of ['admin@example.com', 'admin2@example.com', 'admin3@example.com']) {
    const res = http.post(
      `${BASE}/api/auth/login`,
      JSON.stringify({ email, password: 'password' }),
      { headers: { 'Content-Type': 'application/json', Accept: 'application/json' } },
    );
    check(res, { [`đăng nhập ${email} 200`]: (r) => r.status === 200 });
    tokens.push(res.json('data.token'));
  }

  return { tokens };
}

export default function (data) {
  const token = data.tokens[__VU % data.tokens.length];
  const path = PATHS[__ITER % PATHS.length];
  const res = http.get(`${BASE}${path}`, {
    headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' },
  });

  check(res, { [`GET ${path} → 200`]: (r) => r.status === 200 });
}
