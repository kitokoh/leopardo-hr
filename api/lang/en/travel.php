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
        'expire_adverts_description' => 'Expires validated adverts past expires_at, then archives old expired ones (TRAVEL-908/#6111).',
        'expire_adverts_no_tenant' => 'No tenant — nothing to expire.',
        'expire_adverts_tenant_summary' => 'Tenant :company: :expired expired, :archived archived.',
        'expire_adverts_total' => 'Total: :expired advert(s) expired, :archived archived.',
        'expire_pending_description' => 'Expires pending TravelAgency bookings past expires_at (TRAVEL-418/#6070).',
        'expire_pending_none' => 'No expired pending booking.',
        'expire_pending_summary' => ':count company(ies) concerned (:processed processed, limit=:limit).',
        'expire_pending_sync' => '[sync] :company expired inline.',
        'expire_pending_tenant' => 'Tenant :company: :count booking(s) expired.',
        'expire_pending_total' => 'Total: :count booking(s) expired.',
    ],
    'marketplace' => [
        'booking_not_found' => 'Marketplace booking not found.',
    ],
    'pricing' => [
        'invalid_fare_set' => 'Fares must be positive, supported, and use one currency.',
        'invalid_imported_fare_set' => 'Imported fares must be positive, supported, and use one currency.',
        'imported_fare_set_unqualifiable' => 'The imported fares do not form a qualifiable fare set.',
        'published_trip_sync_blocked' => 'A published trip must be cancelled before synchronization.',
        'round_trip_fare_set_invalid' => 'Both trips must have valid fares in a supported currency.',
        'round_trip_requires_published' => 'Both trips must be published before booking a round trip.',
        'sync_does_not_publish' => 'Synchronization does not publish trips; use the publication workflow.',
    ],
    'hotel' => [
        'departure_after_arrival' => 'The departure date must be after the arrival date.',
        'room_unavailable' => 'Room unavailable on :date: not enough availability.',
        'below_sold_rooms' => 'Cannot go below the number of rooms already sold on :date.',
    ],
    'connections' => [
        'invalid_delay' => 'The connection delay must be between 15 and 240 minutes.',
    ],
    'manager' => [
        'invalid_period' => 'The start date must be before the end date.',
    ],
];
