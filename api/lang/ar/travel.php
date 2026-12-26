<?php

return [
    'notifications' => [
        'booking_confirmed' => 'Booking confirmed :reference',
        'booking_cancelled' => 'Booking cancelled :reference',
        'ticket_issued' => 'Ticket issued :ticket',
        'reminder_title' => 'Trip reminder',
        'reminder_body' => 'Your trip :code departs at :time.',
    ],
    'reports' => [
        'export_job_queued' => 'Export scheduled',
        'export_job_failed' => 'Export failed',
    ],
    'content' => [
        'article_published' => 'Article published',
        'article_flagged' => 'Article flagged for moderation',
        'comment_pending' => 'Comment awaiting moderation',
    ],
    'console' => [
        'expire_adverts_description' => 'ينهي الإعلانات المنشورة بعد انتهاء صلاحيتها ثم يؤرشف المنتهية القديمة (TRAVEL-908/#6111).',
        'expire_adverts_no_tenant' => 'لا يوجد مستأجر — لا شيء لإنهائه.',
        'expire_adverts_tenant_summary' => 'المستأجر :company: :expired منتهية، :archived مؤرشفة.',
        'expire_adverts_total' => 'الإجمالي: :expired إعلانًا منتهيًا، :archived مؤرشفة.',
        'expire_pending_description' => 'ينهي حجوزات TravelAgency المعلقة التي انتهت صلاحيتها (TRAVEL-418/#6070).',
        'expire_pending_none' => 'لا يوجد حجز معلّق منتهي الصلاحية.',
        'expire_pending_summary' => 'عدد الشركات المعنية: :count (:processed معالجة، limit=:limit).',
        'expire_pending_sync' => '[sync] انتهت صلاحية :company مباشرة.',
        'expire_pending_tenant' => 'المستأجر :company: :count حجزًا منتهي الصلاحية.',
        'expire_pending_total' => 'الإجمالي: :count حجزًا منتهي الصلاحية.',
    ],
    'marketplace' => [
        'booking_not_found' => 'حجز السوق غير موجود.',
    ],
    'pricing' => [
        'invalid_fare_set' => 'يجب أن تكون الأسعار موجبة ومدعومة وبعملة واحدة.',
        'invalid_imported_fare_set' => 'يجب أن تكون الأسعار المستوردة موجبة ومدعومة وبعملة واحدة.',
        'imported_fare_set_unqualifiable' => 'الأسعار المستوردة لا تشكل مجموعة أسعار صالحة للتقييم.',
        'published_trip_sync_blocked' => 'يجب إلغاء الرحلة المنشورة قبل مزامنتها.',
        'round_trip_fare_set_invalid' => 'يجب أن تتضمن الرحلتان أسعارًا صالحة بعملة مدعومة.',
        'round_trip_requires_published' => 'يجب نشر الرحلتين قبل حجز رحلة ذهاب وعودة.',
        'sync_does_not_publish' => 'المزامنة لا تنشر الرحلات؛ استخدم مسار النشر.',
    ],
    'hotel' => [
        'departure_after_arrival' => 'يجب أن يكون تاريخ المغادرة بعد تاريخ الوصول.',
        'room_unavailable' => 'الغرفة غير متاحة في :date: لا توجد إتاحة كافية.',
        'below_sold_rooms' => 'لا يمكن النزول تحت عدد الغرف المباعة بالفعل في :date.',
    ],
    'connections' => [
        'invalid_delay' => 'يجب أن يكون تأخير الترانزيت بين 15 و240 دقيقة.',
    ],
    'manager' => [
        'invalid_period' => 'يجب أن يسبق تاريخ البداية تاريخ النهاية.',
    ],
];
