import http from 'k6/http';
import { check } from 'k6';
import { Counter, Trend } from 'k6/metrics';

const DATA_FILE = __ENV.DATA_FILE || '/tmp/k6-enroll.json';
const BASE_URL = (__ENV.BASE_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const payload = JSON.parse(open(DATA_FILE));

const enrollCreated201 = new Counter('enroll_created_201');
const enrollFull409 = new Counter('enroll_full_409');
const enrollOther4xx = new Counter('enroll_other_4xx');
const enrollServerError5xx = new Counter('enroll_server_error_5xx');
const cacheHit = new Counter('sections_cache_hit');
const cacheMiss = new Counter('sections_cache_miss');
const enrollLatency = new Trend('enroll_latency_ms', true);
const browseLatency = new Trend('browse_latency_ms', true);

export const options = {
  scenarios: {
    browse_sections: {
      executor: 'constant-vus',
      vus: 20,
      duration: '8s',
      exec: 'browseSections',
    },
    hot_enroll_burst: {
      executor: 'per-vu-iterations',
      vus: payload.tokens.length,
      iterations: 1,
      maxDuration: '30s',
      startTime: '1s',
      exec: 'hotEnrollBurst',
    },
  },
  thresholds: {
    enroll_server_error_5xx: ['count == 0'],
    enroll_created_201: [`count == ${payload.si_so_toi_da}`],
    enroll_full_409: [`count == ${payload.tokens.length - payload.si_so_toi_da}`],
  },
};

export function browseSections() {
  const token = payload.tokens[(__VU - 1) % payload.tokens.length];
  const res = http.get(
    `${BASE_URL}/api/sections?hoc_ky_id=${payload.hoc_ky_id}&trang_thai=OPEN&per_page=25`,
    {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/json',
      },
      tags: { scenario: 'browse' },
    },
  );

  browseLatency.add(res.timings.duration);

  if (res.status >= 500 || res.status === 0) {
    enrollServerError5xx.add(1);
  }

  const xCache = res.headers['X-Cache'] || res.headers['x-cache'] || '';
  if (xCache === 'HIT') {
    cacheHit.add(1);
  } else if (xCache === 'MISS') {
    cacheMiss.add(1);
  }

  check(res, {
    'browse status 200': (r) => r.status === 200,
  });
}

export function hotEnrollBurst() {
  const idx = (__VU - 1) % payload.tokens.length;
  const token = payload.tokens[idx];

  const res = http.post(
    `${BASE_URL}/api/me/enrollments`,
    JSON.stringify({ lop_hoc_phan_id: payload.lop_hoc_phan_id }),
    {
      headers: {
        Authorization: `Bearer ${token}`,
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      tags: { scenario: 'enroll' },
    },
  );

  enrollLatency.add(res.timings.duration);

  if (res.status === 201) {
    enrollCreated201.add(1);
  } else if (res.status === 409) {
    enrollFull409.add(1);
  } else if (res.status >= 500 || res.status === 0) {
    enrollServerError5xx.add(1);
  } else {
    enrollOther4xx.add(1);
  }

  check(res, {
    'enroll status 201 or 409': (r) => r.status === 201 || r.status === 409,
  });
}
