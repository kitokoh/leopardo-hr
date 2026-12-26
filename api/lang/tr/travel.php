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
        'expire_adverts_description' => 'Süresi geçen onaylı ilanları sona erdirir, eski süresi geçenleri arşivler (TRAVEL-908/#6111).',
        'expire_adverts_no_tenant' => 'Kiracı yok — sona erdirilecek bir şey yok.',
        'expire_adverts_tenant_summary' => 'Kiracı :company: :expired süresi geçti, :archived arşivlendi.',
        'expire_adverts_total' => 'Toplam: :expired ilan süresi geçti, :archived arşivlendi.',
        'expire_pending_description' => 'Süresi geçen bekleyen TravelAgency rezervasyonlarını sona erdirir (TRAVEL-418/#6070).',
        'expire_pending_none' => 'Süresi geçmiş bekleyen rezervasyon yok.',
        'expire_pending_summary' => 'İlgili şirket sayısı: :count (:processed işlendi, limit=:limit).',
        'expire_pending_sync' => '[sync] :company satır içinde sona erdirildi.',
        'expire_pending_tenant' => 'Kiracı :company: :count rezervasyon sona erdirildi.',
        'expire_pending_total' => 'Toplam: :count rezervasyon sona erdirildi.',
    ],
    'marketplace' => [
        'booking_not_found' => 'Pazar yeri rezervasyonu bulunamadı.',
    ],
    'pricing' => [
        'invalid_fare_set' => 'Ücretler pozitif, desteklenen ve tek para biriminde olmalıdır.',
        'invalid_imported_fare_set' => 'İçe aktarılan ücretler pozitif, desteklenen ve tek para biriminde olmalıdır.',
        'imported_fare_set_unqualifiable' => 'İçe aktarılan ücretler geçerli bir ücret kümesi oluşturmuyor.',
        'published_trip_sync_blocked' => 'Yayımlanmış bir sefer eşitlenmeden önce iptal edilmelidir.',
        'round_trip_fare_set_invalid' => 'Her iki seferde de desteklenen bir para biriminde geçerli ücretler olmalıdır.',
        'round_trip_requires_published' => 'Gidiş dönüş rezervasyonu için her iki sefer de yayımlanmış olmalıdır.',
        'sync_does_not_publish' => 'Eşitleme seferleri yayımlamaz; yayımlama akışını kullanın.',
    ],
    'hotel' => [
        'departure_after_arrival' => 'Çıkış tarihi giriş tarihinden sonra olmalıdır.',
        'room_unavailable' => ':date tarihinde oda müsait değil: yeterli müsaitlik yok.',
        'below_sold_rooms' => ':date tarihinde satılmış oda sayısının altına inilemez.',
    ],
    'connections' => [
        'invalid_delay' => 'Aktarma süresi 15 ile 240 dakika arasında olmalıdır.',
    ],
    'manager' => [
        'invalid_period' => 'Başlangıç tarihi bitiş tarihinden önce olmalıdır.',
    ],
];
