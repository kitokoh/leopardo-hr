<?php

return [
    'notifications' => [
        'booking_confirmed' => 'Réservation confirmée :reference',
        'booking_cancelled' => 'Réservation annulée :reference',
        'ticket_issued' => 'Billet émis :ticket',
        'reminder_title' => 'Rappel de voyage',
        'reminder_body' => 'Votre trajet :code part à :time.',
    ],
    'reports' => [
        'export_job_queued' => 'Export programmé',
        'export_job_failed' => 'Export en échec',
    ],
    'content' => [
        'article_published' => 'Article publié',
        'article_flagged' => 'Article signalé pour modération',
        'comment_pending' => 'Commentaire en attente de modération',
    ],
    'console' => [
        'expire_adverts_description' => 'Expire les annonces validées dont expires_at est dépassé, puis archive les expirées anciennes (TRAVEL-908/#6111).',
        'expire_adverts_no_tenant' => 'Aucun tenant — rien à expirer.',
        'expire_adverts_tenant_summary' => 'Tenant :company : :expired expirée(s), :archived archivée(s).',
        'expire_adverts_total' => 'Total : :expired annonce(s) expirée(s), :archived archivée(s).',
        'expire_pending_description' => 'Expire les réservations TravelAgency pending dont expires_at est dépassé (TRAVEL-418/#6070).',
        'expire_pending_none' => 'Aucune réservation pending expirée.',
        'expire_pending_summary' => ':count compagnie(s) concernée(s) (:processed traitée(s), limit=:limit).',
        'expire_pending_sync' => '[sync] :company expirée en ligne.',
        'expire_pending_tenant' => 'Tenant :company : :count réservation(s) expirée(s).',
        'expire_pending_total' => 'Total : :count réservation(s) expirée(s).',
    ],
    'marketplace' => [
        'booking_not_found' => 'Réservation marketplace introuvable.',
    ],
    'pricing' => [
        'invalid_fare_set' => 'Les tarifs doivent être positifs, connus et exprimés dans une seule devise.',
        'invalid_imported_fare_set' => 'Les tarifs importés doivent être positifs, pris en charge et exprimés dans une seule devise.',
        'imported_fare_set_unqualifiable' => 'Les tarifs importés produisent un ensemble qui ne peut pas être qualifié.',
        'published_trip_sync_blocked' => 'Un trajet publié doit être annulé avant sa synchronisation.',
        'round_trip_fare_set_invalid' => 'Les deux trajets doivent proposer des tarifs valides dans une devise prise en charge.',
        'round_trip_requires_published' => 'Les deux trajets doivent être publiés pour réserver un aller-retour.',
        'sync_does_not_publish' => 'La synchronisation ne publie pas les trajets ; utilisez le workflow de publication.',
    ],
    'hotel' => [
        'departure_after_arrival' => 'La date de départ doit être postérieure à la date d\'arrivée.',
        'room_unavailable' => 'Chambre indisponible le :date : plus assez de disponibilités.',
        'below_sold_rooms' => 'Impossible de descendre sous le nombre de chambres déjà vendues le :date.',
    ],
    'connections' => [
        'invalid_delay' => 'Le délai de correspondance doit être compris entre 15 et 240 minutes.',
    ],
    'manager' => [
        'invalid_period' => 'La date de début doit précéder la date de fin.',
    ],
];
