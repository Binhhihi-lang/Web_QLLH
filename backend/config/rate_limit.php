<?php

return [
    'api_per_minute' => (int) env('API_RATE_LIMIT', 120),
    'login_per_minute' => (int) env('LOGIN_RATE_LIMIT', env('APP_ENV', 'production') === 'production' ? 5 : 60),
    'login_ip_per_minute' => (int) env('LOGIN_IP_RATE_LIMIT', env('APP_ENV', 'production') === 'production' ? 100 : 300),
];
