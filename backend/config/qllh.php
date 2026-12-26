<?php

return [
    // Thời gian cache danh sách lớp học phần mở (giây) cho luồng chịu tải ĐKHP.
    'sections_cache_ttl' => (int) env('SECTIONS_CACHE_TTL', 8),

    // Thời gian cache dữ liệu ít thay đổi (buổi học của lớp, môn thuộc CTĐT).
    'metadata_cache_ttl' => (int) env('METADATA_CACHE_TTL', 60),
];
